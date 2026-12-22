<?php
/**
 * Curriculr Auth (IServ-SSO)
 *
 * OIDC-Anmeldung über IServ (Confidential Client) und Ausstellung eines
 * kurzlebigen, WP-signierten App-Tokens. Das IServ-Client-Secret und der
 * App-Token-Schlüssel liegen NUR in wp-config.php-Konstanten — nie als Option,
 * nie in einer Antwort. Prozedural, gsh_tp_curriculr_*-Präfix (AGENTS.md).
 *
 * Pure Funktionen (Config, base64url/JWT, Authorize-URL, Gruppen, Nonce) laufen
 * ohne WordPress und werden mit tests/curriculr/test-auth.php geprüft.
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'GSH_TP_CURRICULR_TEST' ) ) {
    if ( PHP_SAPI !== 'cli' ) {
        exit;
    }
}

/* ---------- Config (nur lesen; Secrets aus wp-config.php) ---------- */

function gsh_tp_curriculr_auth_config() {
    $groups = array();
    if ( defined( 'CURRICULR_ALLOWED_GROUPS' ) && CURRICULR_ALLOWED_GROUPS !== '' ) {
        foreach ( explode( ',', CURRICULR_ALLOWED_GROUPS ) as $g ) {
            $g = trim( $g );
            if ( $g !== '' ) {
                $groups[] = $g;
            }
        }
    }
    return array(
        'iserv_base'     => defined( 'CURRICULR_ISERV_BASE_URL' ) ? rtrim( CURRICULR_ISERV_BASE_URL, '/' ) : '',
        'client_id'      => defined( 'CURRICULR_ISERV_CLIENT_ID' ) ? CURRICULR_ISERV_CLIENT_ID : '',
        'client_secret'  => defined( 'CURRICULR_ISERV_CLIENT_SECRET' ) ? CURRICULR_ISERV_CLIENT_SECRET : '',
        'app_token_key'  => defined( 'CURRICULR_APP_TOKEN_KEY' ) ? CURRICULR_APP_TOKEN_KEY : '',
        'spa_url'        => defined( 'CURRICULR_SPA_URL' ) ? CURRICULR_SPA_URL : '',
        'redirect_uri'   => rest_url( 'curriculr/v1/auth/callback' ),
        'allowed_groups' => $groups,
        'token_ttl'      => defined( 'CURRICULR_APP_TOKEN_TTL' ) ? (int) CURRICULR_APP_TOKEN_TTL : 1800,
    );
}

function gsh_tp_curriculr_auth_is_configured( $config ) {
    return ! empty( $config['iserv_base'] )
        && ! empty( $config['client_id'] )
        && ! empty( $config['client_secret'] )
        && ! empty( $config['app_token_key'] )
        && curriculr_tp_valid_spa_url( $config['spa_url'] ?? '' );
}

/** Validate the configured redirect target without changing the token audience. */
function curriculr_tp_valid_spa_url( $url ) {
    if ( ! is_string( $url ) || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
        return false;
    }
    $parts = parse_url( $url );
    return is_array( $parts )
        && strtolower( $parts['scheme'] ?? '' ) === 'https'
        && ! empty( $parts['host'] )
        && ! isset( $parts['user'] )
        && ! isset( $parts['query'] )
        && ! isset( $parts['fragment'] );
}

// Generous per-network limits accommodate shared school and mobile connections.
define( 'CURRICULR_TP_AUTH_LOGIN_LIMIT', 300 );
define( 'CURRICULR_TP_AUTH_TOKEN_LIMIT', 600 );
define( 'CURRICULR_TP_FEED_ERROR_LIMIT', 300 );
define( 'CURRICULR_TP_RATE_WINDOW', 600 );

/**
 * Transient counter, like the kiosk/draft guards, with a fixed expiry.
 * Store only a salted hash of an IPv4 /24 or IPv6 /64 network, never the IP.
 * The optional clock makes boundary tests deterministic.
 */
function curriculr_tp_rate_limit( $bucket, $max, $window, $now = null ) {
    $now    = $now === null ? time() : $now;
    $raw_ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $packed = is_string( $raw_ip ) && filter_var( $raw_ip, FILTER_VALIDATE_IP ) ? inet_pton( $raw_ip ) : false;
    $network = 'unknown';
    if ( $packed !== false ) {
        $network = strlen( $packed ) === 4 ? substr( $packed, 0, 3 ) : substr( $packed, 0, 8 );
    }
    $key   = 'gsh_tp_cur_rl_' . $bucket . '_' . hash_hmac( 'sha256', $network, wp_salt( 'auth' ) );
    $state = get_transient( $key );
    if ( ! is_array( $state ) || (int) ( $state['expires'] ?? 0 ) <= $now ) {
        $state = array( 'count' => 0, 'expires' => $now + $window );
    }
    if ( $state['count'] >= $max ) {
        return false;
    }
    $state['count']++;
    set_transient( $key, $state, max( 1, $state['expires'] - $now ) );
    return true;
}

/* ---------- Pure: App-Registry — Login für mehrere Apps (ab 4.42.0) ---------- */
// Weitere Curricu:lr-Apps (z. B. der Klausurplaner) registrieren sich über den
// WordPress-Filter 'curriculr_apps' mit eigener URL und eigenen IServ-Gruppen.
// 'terminplan' kommt immer aus CURRICULR_SPA_URL / CURRICULR_ALLOWED_GROUPS und
// ist per Filter weder überschreib- noch entfernbar.

function gsh_tp_curriculr_split_groups( $groups ) {
    if ( is_string( $groups ) ) {
        $groups = explode( ',', $groups );
    }
    if ( ! is_array( $groups ) ) {
        return array();
    }
    $out = array();
    foreach ( $groups as $g ) {
        if ( is_string( $g ) && trim( $g ) !== '' ) {
            $out[] = trim( $g );
        }
    }
    return array_values( array_unique( $out ) );
}

function gsh_tp_curriculr_normalize_app_url( $url ) {
    if ( ! is_string( $url ) ) {
        return '';
    }
    $url = trim( $url );
    if ( ! preg_match( '#^(https://[a-z0-9.-]+(:\d{1,5})?|http://localhost(:\d{1,5})?)(/[^\s?\#]*)?$#i', $url ) ) {
        return '';
    }
    $p = parse_url( $url );
    if ( ! is_array( $p ) || empty( $p['scheme'] ) || empty( $p['host'] ) ) {
        return '';
    }
    $out = strtolower( $p['scheme'] ) . '://' . strtolower( $p['host'] );
    if ( isset( $p['port'] ) ) {
        $out .= ':' . (int) $p['port'];
    }
    $out .= $p['path'] ?? '';
    return rtrim( $out, '/' ) . '/';
}

function gsh_tp_curriculr_normalize_apps( $apps, $config ) {
    $out = array(
        'terminplan' => array(
            'url'    => $config['spa_url'],
            'groups' => $config['allowed_groups'],
        ),
    );
    // Verhindert, dass eine zusätzliche App dieselbe Adresse wie der Terminplan
    // (oder eine bereits registrierte App) beansprucht — sonst könnten sich
    // Apps gegenseitig Tokens/Weiterleitungen abgreifen.
    $taken          = array();
    $normalized_spa = gsh_tp_curriculr_normalize_app_url( $config['spa_url'] );
    if ( $normalized_spa !== '' ) {
        $taken[] = $normalized_spa;
    }
    $taken[] = $config['spa_url'];
    if ( ! is_array( $apps ) ) {
        return $out;
    }
    foreach ( $apps as $key => $app ) {
        if ( ! is_string( $key ) || $key === 'terminplan' || ! preg_match( '/^[a-z0-9-]{1,32}$/', $key ) || ! is_array( $app ) ) {
            continue;
        }
        $url    = gsh_tp_curriculr_normalize_app_url( $app['url'] ?? '' );
        $groups = gsh_tp_curriculr_split_groups( $app['groups'] ?? array() );
        if ( $url === '' || empty( $groups ) || in_array( $url, $taken, true ) ) {
            continue;
        }
        $taken[]     = $url;
        $out[ $key ] = array( 'url' => $url, 'groups' => $groups );
    }
    return $out;
}

function gsh_tp_curriculr_apps() {
    $config = gsh_tp_curriculr_auth_config();
    $apps   = array(
        'terminplan' => array( 'url' => $config['spa_url'], 'groups' => $config['allowed_groups'] ),
    );
    if ( function_exists( 'apply_filters' ) ) {
        $apps = apply_filters( 'curriculr_apps', $apps );
    }
    return gsh_tp_curriculr_normalize_apps( $apps, $config );
}

function gsh_tp_curriculr_app_origin( $url ) {
    $p = is_string( $url ) ? parse_url( $url ) : false;
    if ( ! is_array( $p ) || empty( $p['scheme'] ) || empty( $p['host'] ) ) {
        return '';
    }
    $scheme = strtolower( $p['scheme'] );
    $port   = isset( $p['port'] ) ? (int) $p['port'] : 0;
    // Browser lassen den Standard-Port in der Origin weg.
    if ( ( $scheme === 'https' && $port === 443 ) || ( $scheme === 'http' && $port === 80 ) ) {
        $port = 0;
    }
    return $scheme . '://' . strtolower( $p['host'] ) . ( $port ? ':' . $port : '' );
}

/**
 * CORS: Die Anfrage-Origin wird nur gespiegelt, wenn sie zu einer registrierten
 * App gehört (auch zum Planer aus CURRICULR_SPA_URL); sonst gilt die Terminplan-Origin.
 */
function gsh_tp_curriculr_cors_origin( $request_origin, $default_origin, $apps ) {
    $wanted = gsh_tp_curriculr_app_origin( is_string( $request_origin ) ? rtrim( trim( $request_origin ), '/' ) : '' );
    if ( $wanted === '' ) {
        return $default_origin;
    }
    foreach ( $apps as $app ) {
        if ( gsh_tp_curriculr_app_origin( $app['url'] ) === $wanted ) {
            return $wanted;
        }
    }
    return $default_origin;
}

/* ---------- Pure: App-Wahl beim Login, Claims je App ---------- */

function gsh_tp_curriculr_resolve_app_key( $requested, $apps ) {
    if ( $requested === null || $requested === '' ) {
        return 'terminplan';
    }
    if ( ! is_string( $requested ) ) {
        return null;
    }
    return isset( $apps[ $requested ] ) ? $requested : null;
}

// Login-Transients von vor 4.42.0 haben kein 'app' → terminplan.
// Nennt der Transient eine App, die inzwischen nicht mehr registriert ist
// (Plugin deaktiviert/Filter geändert), liefert die Funktion null — der
// Callback bricht dann sicher zur Terminplan-URL ab (reason=unknown_app),
// statt versehentlich ans Terminplan-Konto durchzureichen.
function gsh_tp_curriculr_app_for_state( $saved, $apps ) {
    if ( ! is_array( $saved ) || ! isset( $saved['app'] ) || ! is_string( $saved['app'] ) ) {
        return 'terminplan';
    }
    return isset( $apps[ $saved['app'] ] ) ? $saved['app'] : null;
}

// null = Nutzer gehört keiner Gruppe dieser App an (forbidden).
function gsh_tp_curriculr_claims_for_app( $sub, $name, $user_groups, $app, $now, $ttl, $iss ) {
    if ( ! gsh_tp_curriculr_group_check( $user_groups, $app['groups'] ) ) {
        return null;
    }
    $allowed = array_flip( $app['groups'] );
    $groups  = array_values( array_unique( array_filter( (array) $user_groups, function ( $g ) use ( $allowed ) {
        return is_string( $g ) && isset( $allowed[ $g ] );
    } ) ) );
    return gsh_tp_curriculr_make_app_token_claims( $sub, $name, $groups, $now, $ttl, $iss, $app['url'] );
}

/* ---------- Pure: base64url + HS256 JWT (eigenes App-Token) ---------- */

function gsh_tp_curriculr_b64url_encode( $data ) {
    return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
}

function gsh_tp_curriculr_b64url_decode( $data ) {
    $pad = strlen( $data ) % 4;
    if ( $pad ) {
        $data .= str_repeat( '=', 4 - $pad );
    }
    return base64_decode( strtr( $data, '-_', '+/' ) );
}

function gsh_tp_curriculr_jwt_sign( $claims, $key ) {
    $header = gsh_tp_curriculr_b64url_encode( gsh_tp_curriculr_json_encode( array( 'alg' => 'HS256', 'typ' => 'JWT' ) ) );
    $body   = gsh_tp_curriculr_b64url_encode( gsh_tp_curriculr_json_encode( $claims ) );
    $input  = $header . '.' . $body;
    $sig    = hash_hmac( 'sha256', $input, $key, true );
    return $input . '.' . gsh_tp_curriculr_b64url_encode( $sig );
}

function gsh_tp_curriculr_jwt_verify( $jwt, $key, $now, $expected_iss = '', $expected_aud = '' ) {
    if ( $key === '' ) {
        return array( 'valid' => false, 'error' => 'no_key' );
    }
    $parts = explode( '.', (string) $jwt );
    if ( count( $parts ) !== 3 ) {
        return array( 'valid' => false, 'error' => 'malformed' );
    }
    list( $header, $body, $sig ) = $parts;
    $expected = gsh_tp_curriculr_b64url_encode( hash_hmac( 'sha256', $header . '.' . $body, $key, true ) );
    if ( ! hash_equals( $expected, $sig ) ) {
        return array( 'valid' => false, 'error' => 'bad_signature' );
    }
    $claims = json_decode( gsh_tp_curriculr_b64url_decode( $body ), true );
    if ( ! is_array( $claims ) ) {
        return array( 'valid' => false, 'error' => 'bad_payload' );
    }
    if ( ! isset( $claims['exp'] ) || (int) $claims['exp'] < (int) $now ) {
        return array( 'valid' => false, 'error' => 'expired' );
    }
    // Leere expected-Werte = keine Prüfung (Rückwärtskompatibilität CLI-Tests).
    if ( $expected_iss !== '' && ( ! isset( $claims['iss'] ) || $claims['iss'] !== $expected_iss ) ) {
        return array( 'valid' => false, 'error' => 'bad_iss' );
    }
    if ( $expected_aud !== '' && ( ! isset( $claims['aud'] ) || $claims['aud'] !== $expected_aud ) ) {
        return array( 'valid' => false, 'error' => 'bad_aud' );
    }
    return array( 'valid' => true, 'claims' => $claims );
}

// wp_json_encode existiert nur unter WP; im CLI-Test auf json_encode zurückfallen.
// Eigener Präfix (nicht wp_*) — vermeidet Redeclare-Kollision mit WP-Core.
function gsh_tp_curriculr_json_encode( $d ) {
    return function_exists( 'wp_json_encode' ) ? wp_json_encode( $d ) : json_encode( $d );
}

/* ---------- Pure: Authorize-URL (OIDC Schritt 2, Spec §4) ---------- */

function gsh_tp_curriculr_build_authorize_url( $config, $state, $nonce ) {
    $params = array(
        'response_type' => 'code',
        'client_id'     => $config['client_id'],
        'redirect_uri'  => $config['redirect_uri'],
        'scope'         => 'openid profile iserv:groups',
        'state'         => $state,
        'nonce'         => $nonce,
    );
    return $config['iserv_base'] . '/iserv/auth/auth?' . http_build_query( $params );
}

/* ---------- Pure: App-Token-Claims (minimal, Datenminimierung Spec §5/§8) ---------- */

function gsh_tp_curriculr_make_app_token_claims( $sub, $name, $groups, $now, $ttl, $iss, $aud ) {
    return array(
        'sub'    => (string) $sub,
        'name'   => (string) $name,
        'groups' => array_values( $groups ),
        'iat'    => (int) $now,
        'exp'    => (int) $now + (int) $ttl,
        'iss'    => (string) $iss,
        'aud'    => (string) $aud,
    );
}

/* ---------- Pure: iserv:groups normalisieren + Whitelist (Spec §4 Filter #2) ---------- */

function gsh_tp_curriculr_extract_groups( $claim ) {
    $out = array();
    if ( ! is_array( $claim ) ) {
        return $out;
    }
    foreach ( $claim as $g ) {
        if ( is_string( $g ) ) {
            $out[] = $g;
        } elseif ( is_array( $g ) ) {
            // Bevorzugung: maschinenlesbarer Account-Schlüssel, dann sprechende Namen.
            foreach ( array( 'act', 'id', 'name', 'displayName' ) as $k ) {
                if ( isset( $g[ $k ] ) && is_string( $g[ $k ] ) && $g[ $k ] !== '' ) {
                    $out[] = $g[ $k ];
                    break;
                }
            }
        }
    }
    return $out;
}

function gsh_tp_curriculr_group_check( $user_groups, $whitelist ) {
    if ( empty( $whitelist ) ) {
        return false; // Fail-closed: Fehlkonfiguration darf nie Zugang gewähren.
    }
    foreach ( (array) $user_groups as $g ) {
        if ( in_array( $g, $whitelist, true ) ) {
            return true;
        }
    }
    return false;
}

/* ---------- Pure: JWT-Payload lesen (id_token-Nonce; KEINE Sig-Prüfung) ---------- */
// Hinweis: Volle RS256/JWKS-Signaturprüfung des IServ-id_token ist Härtung für
// später (Spec §8). In M1 kommt das Token serverseitig über TLS direkt von
// IServ; die Nonce bindet es an unsere Session, Identität/Gruppen kommen aus
// dem userinfo-Endpunkt (ebenfalls TLS, direkt).

function gsh_tp_curriculr_jwt_payload( $jwt ) {
    $parts = explode( '.', (string) $jwt );
    if ( count( $parts ) < 2 ) {
        return null;
    }
    $payload = json_decode( gsh_tp_curriculr_b64url_decode( $parts[1] ), true );
    return is_array( $payload ) ? $payload : null;
}

/* ---------- WP-HTTP: code→token (serverseitig, MIT Secret) + userinfo ---------- */

function gsh_tp_curriculr_oidc_exchange_code( $config, $code ) {
    $resp = wp_remote_post(
        $config['iserv_base'] . '/iserv/auth/public/token',
        array(
            'timeout' => 15,
            'body'    => array(
                'grant_type'    => 'authorization_code',
                'code'          => $code,
                'redirect_uri'  => $config['redirect_uri'],
                'client_id'     => $config['client_id'],
                'client_secret' => $config['client_secret'],
            ),
        )
    );
    if ( is_wp_error( $resp ) ) {
        return $resp;
    }
    $body = json_decode( wp_remote_retrieve_body( $resp ), true );
    return is_array( $body ) ? $body : new WP_Error( 'bad_token_response', 'invalid token response' );
}

function gsh_tp_curriculr_oidc_userinfo( $config, $access_token ) {
    $resp = wp_remote_get(
        $config['iserv_base'] . '/iserv/auth/userinfo',
        array(
            'timeout' => 15,
            'headers' => array( 'Authorization' => 'Bearer ' . $access_token ),
        )
    );
    if ( is_wp_error( $resp ) ) {
        return $resp;
    }
    $body = json_decode( wp_remote_retrieve_body( $resp ), true );
    return is_array( $body ) ? $body : new WP_Error( 'bad_userinfo', 'invalid userinfo response' );
}

/* ---------- WP: REST-Routen (unauth — der Nutzer hat noch kein App-Token) ---------- */

function gsh_tp_curriculr_register_auth_routes() {
    register_rest_route(
        'curriculr/v1',
        '/auth/login',
        array(
            'methods'             => 'GET',
            'callback'            => 'gsh_tp_curriculr_rest_auth_login',
            'permission_callback' => '__return_true',
        )
    );
    register_rest_route(
        'curriculr/v1',
        '/auth/callback',
        array(
            'methods'             => 'GET',
            'callback'            => 'gsh_tp_curriculr_rest_auth_callback',
            'permission_callback' => '__return_true',
        )
    );
    register_rest_route(
        'curriculr/v1',
        '/auth/token',
        array(
            'methods'             => 'POST',
            'callback'            => 'gsh_tp_curriculr_rest_auth_token',
            'permission_callback' => '__return_true',
        )
    );
    register_rest_route(
        'curriculr/v1',
        '/auth/logout',
        array(
            'methods'             => 'POST',
            'callback'            => 'gsh_tp_curriculr_rest_auth_logout',
            'permission_callback' => '__return_true',
        )
    );
}

/* ---------- Pure: Anmeldung mit dem Browser-Tab verbinden ---------- */

// Shared format of verifier and challenge: 32 bytes as base64url without padding.
function curriculr_tp_valid_binding_value( $value ) {
    return is_string( $value ) && preg_match( '/^[A-Za-z0-9_-]{43}$/D', $value ) === 1;
}

/**
 * Pure: app token for a redeemed handoff, or null if it must be refused.
 *
 * @param mixed $handoff      Transient value: token string, or array {token, challenge}
 * @param bool  $has_verifier Whether the request carried a verifier at all
 * @param mixed $verifier     Raw verifier from the request
 * @return string|null
 */
function curriculr_tp_redeem_handoff( $handoff, $has_verifier, $verifier ) {
    if ( is_string( $handoff ) ) {
        return ( $handoff !== '' && ! $has_verifier ) ? $handoff : null;
    }
    if ( ! is_array( $handoff )
        || empty( $handoff['token'] )
        || ! curriculr_tp_valid_binding_value( $handoff['challenge'] ?? null )
        || ! curriculr_tp_valid_binding_value( $verifier ) ) {
        return null;
    }
    $actual = gsh_tp_curriculr_b64url_encode( hash( 'sha256', $verifier, true ) );
    return hash_equals( $handoff['challenge'], $actual ) ? $handoff['token'] : null;
}

/* ---------- WP: Redirect-Helfer (Token NIE in der URL — Spec §5) ---------- */

function gsh_tp_curriculr_spa_redirect_url( $spa_url, $fragment ) {
    return rtrim( $spa_url, '/' ) . '/' . $fragment;
}

function gsh_tp_curriculr_auth_fail_to( $url, $reason ) {
    wp_redirect( gsh_tp_curriculr_spa_redirect_url( $url, '#auth_error=' . rawurlencode( $reason ) ) );
    exit;
}

function gsh_tp_curriculr_auth_fail( $config, $reason ) {
    gsh_tp_curriculr_auth_fail_to( $config['spa_url'], $reason );
}

/* ---------- WP: /auth/login — 302 → IServ ---------- */

function gsh_tp_curriculr_rest_auth_login( $req ) {
    $config = gsh_tp_curriculr_auth_config();
    if ( ! gsh_tp_curriculr_auth_is_configured( $config ) ) {
        return new WP_REST_Response( array( 'error' => 'sso_not_configured' ), 503 );
    }
    if ( ! curriculr_tp_rate_limit( 'login', CURRICULR_TP_AUTH_LOGIN_LIMIT, CURRICULR_TP_RATE_WINDOW ) ) {
        return new WP_REST_Response( array( 'error' => 'rate_limited' ), 429 );
    }
    $app_key = gsh_tp_curriculr_resolve_app_key( isset( $req['app'] ) ? $req['app'] : '', gsh_tp_curriculr_apps() );
    if ( $app_key === null ) {
        return new WP_REST_Response( array( 'error' => 'unknown_app' ), 400 );
    }
    $has_challenge = isset( $req['challenge'] );
    if ( $has_challenge && ! curriculr_tp_valid_binding_value( $req['challenge'] ) ) {
        return new WP_REST_Response( array( 'error' => 'bad_challenge' ), 400 );
    }
    $state = wp_generate_password( 40, false, false );
    $nonce = wp_generate_password( 40, false, false );
    // state→{nonce, app[, challenge]}, 10 Min gültig, Single-Use (im Callback gelöscht).
    $login = array( 'nonce' => $nonce, 'app' => $app_key );
    if ( $has_challenge ) {
        $login['challenge'] = $req['challenge'];
    }
    set_transient( 'gsh_tp_cur_oauth_' . $state, $login, 600 );
    wp_redirect( gsh_tp_curriculr_build_authorize_url( $config, $state, $nonce ) );
    exit;
}

/* ---------- WP: /auth/callback — state+nonce, code→token, userinfo, Gruppen, App-Token ---------- */

function gsh_tp_curriculr_rest_auth_callback( $req ) {
    $config = gsh_tp_curriculr_auth_config();
    if ( ! gsh_tp_curriculr_auth_is_configured( $config ) ) {
        return new WP_REST_Response( array( 'error' => 'sso_not_configured' ), 503 );
    }
    $state = isset( $req['state'] ) ? (string) $req['state'] : '';
    $code  = isset( $req['code'] ) ? (string) $req['code'] : '';
    $key   = 'gsh_tp_cur_oauth_' . $state;
    $saved = $state ? get_transient( $key ) : false;
    if ( ! $saved ) {
        // Transient fehlt/ungültig — wir kennen die App noch nicht, also zur
        // Terminplan-URL (bisheriges Verhalten, unverändert).
        gsh_tp_curriculr_auth_fail( $config, 'state' );
    }
    delete_transient( $key ); // Single-Use gegen Replay.

    // App aus dem Login-Schritt; Rücksprung-Adressen kommen nur aus der Registry.
    $apps    = gsh_tp_curriculr_apps();
    $app_key = gsh_tp_curriculr_app_for_state( $saved, $apps );
    if ( $app_key === null ) {
        // Transient nannte eine inzwischen nicht mehr registrierte App — keine
        // vertrauenswürdige Rücksprung-Adresse verfügbar.
        gsh_tp_curriculr_auth_fail( $config, 'unknown_app' );
    }
    $app = $apps[ $app_key ];

    if ( $code === '' ) {
        // z. B. IServ liefert error=access_denied&state=… ohne code: State ist
        // gültig, die App ist bekannt — also zur APP-URL, nicht zum Terminplan.
        gsh_tp_curriculr_auth_fail_to( $app['url'], 'state' );
    }

    $tokens = gsh_tp_curriculr_oidc_exchange_code( $config, $code );
    if ( is_wp_error( $tokens ) || empty( $tokens['access_token'] ) ) {
        gsh_tp_curriculr_auth_fail_to( $app['url'], 'token' );
    }

    // Nonce-Bindung: id_token.nonce muss zur gespeicherten Nonce passen.
    // Pflicht – kein id_token → Fehler (verhindert Bypass ohne PKCE).
    if ( empty( $tokens['id_token'] ) ) {
        gsh_tp_curriculr_auth_fail_to( $app['url'], 'nonce' );
    }
    $idp = gsh_tp_curriculr_jwt_payload( $tokens['id_token'] );
    if ( ! $idp || ! isset( $idp['nonce'] ) || ! hash_equals( (string) $saved['nonce'], (string) $idp['nonce'] ) ) {
        gsh_tp_curriculr_auth_fail_to( $app['url'], 'nonce' );
    }

    $info = gsh_tp_curriculr_oidc_userinfo( $config, $tokens['access_token'] );
    if ( is_wp_error( $info ) || empty( $info['sub'] ) ) {
        gsh_tp_curriculr_auth_fail_to( $app['url'], 'userinfo' );
    }

    $raw_groups = isset( $info['iserv:groups'] ) ? $info['iserv:groups']
                : ( isset( $idp['iserv:groups'] ) ? $idp['iserv:groups'] : array() );
    $groups = gsh_tp_curriculr_extract_groups( $raw_groups );

    $name = '';
    foreach ( array( 'name', 'preferred_username', 'nickname' ) as $k ) {
        if ( ! empty( $info[ $k ] ) ) {
            $name = (string) $info[ $k ];
            break;
        }
    }
    if ( $name === '' ) {
        $name = (string) $info['sub'];
    }

    // Nur die Gruppen DIESER App ins Token (nicht jede IServ-Gruppe); aud = App-URL.
    $claims = gsh_tp_curriculr_claims_for_app(
        $info['sub'],
        $name,
        $groups,
        $app,
        time(),
        $config['token_ttl'],
        rest_url( 'curriculr/v1' )
    );
    if ( $claims === null ) {
        gsh_tp_curriculr_auth_fail_to( $app['url'], 'forbidden' );
    }
    $app_token = gsh_tp_curriculr_jwt_sign( $claims, $config['app_token_key'] );

    // Einmal-Handoff: 60 s, Single-Use. Nur DIESES Geheimnis steht im Fragment,
    // nie das App-Token (kein Referer/History-Leak).
    $handoff = wp_generate_password( 48, false, false );
    // challenge nur aus dem State-Transient, nie aus dieser Anfrage.
    $payload = isset( $saved['challenge'] )
        ? array( 'token' => $app_token, 'challenge' => $saved['challenge'] )
        : $app_token;
    set_transient( 'gsh_tp_cur_handoff_' . $handoff, $payload, 60 );
    wp_redirect( gsh_tp_curriculr_spa_redirect_url( $app['url'], '#auth=' . rawurlencode( $handoff ) ) );
    exit;
}

/* ---------- WP: /auth/token — Einmal-Handoff → App-Token (Fetch, CORS) ---------- */

function gsh_tp_curriculr_rest_auth_token( $req ) {
    if ( ! gsh_tp_curriculr_auth_is_configured( gsh_tp_curriculr_auth_config() ) ) {
        return new WP_REST_Response( array( 'error' => 'sso_not_configured' ), 503 );
    }
    if ( ! curriculr_tp_rate_limit( 'token', CURRICULR_TP_AUTH_TOKEN_LIMIT, CURRICULR_TP_RATE_WINDOW ) ) {
        return new WP_REST_Response( array( 'error' => 'rate_limited' ), 429 );
    }
    $body     = $req->get_json_params();
    $exchange = ( is_array( $body ) && isset( $body['exchange'] ) ) ? (string) $body['exchange'] : '';
    if ( $exchange === '' ) {
        return new WP_REST_Response( array( 'error' => 'missing_exchange' ), 400 );
    }
    $key     = 'gsh_tp_cur_handoff_' . $exchange;
    $handoff = get_transient( $key );
    if ( ! $handoff ) {
        return new WP_REST_Response( array( 'error' => 'invalid_or_expired' ), 401 );
    }
    delete_transient( $key ); // Single-Use: vor der Prüfung, auch bei Fehlversuch.
    $app_token = curriculr_tp_redeem_handoff( $handoff, array_key_exists( 'verifier', $body ), $body['verifier'] ?? null );
    if ( $app_token === null ) {
        return new WP_REST_Response( array( 'error' => 'invalid_or_expired' ), 401 );
    }
    return new WP_REST_Response( array( 'token' => $app_token ), 200 );
}

/* ---------- WP: /auth/logout — App-Token lebt nur im SPA-RAM (stateless) ---------- */

function gsh_tp_curriculr_rest_auth_logout( $req ) {
    // Serverseitig nichts zu invalidieren: kurzlebiges Token, kein Server-State.
    // Optional später: IServ end_session_endpoint. M1 = ok-Bestätigung.
    return new WP_REST_Response( array( 'status' => 'ok' ), 200 );
}

/* ---------- WP: Hooks (nur unter WordPress aktiv) ---------- */

if ( function_exists( 'add_action' ) ) {
    add_action( 'rest_api_init', 'gsh_tp_curriculr_register_auth_routes' );
}
