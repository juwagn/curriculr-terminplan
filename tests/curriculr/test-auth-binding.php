<?php
/**
 * Tests für die Verbindung von IServ-Anmeldung und Browser-Tab
 * (challenge/verifier): Login, Callback, Token-Austausch. Dependency-free,
 * IServ wird über wp_remote_*-Stubs simuliert.
 */
define( 'GSH_TP_CURRICULR_TEST', true );
require __DIR__ . '/assert.php';

define( 'CURRICULR_ISERV_BASE_URL',      'https://iserv.example.test' );
define( 'CURRICULR_ISERV_CLIENT_ID',     'synthetic-client' );
define( 'CURRICULR_ISERV_CLIENT_SECRET', 'synthetic-secret' );
define( 'CURRICULR_APP_TOKEN_KEY',       'synthetic-key-for-muster-gesamtschule' );
define( 'CURRICULR_SPA_URL',             'https://planner.example.test/plan/' );
define( 'CURRICULR_ALLOWED_GROUPS',      'Schulleitung' );

// Any PHP notice/warning (e.g. "Array to string conversion") fails the run.
set_error_handler( function ( $no, $msg, $file, $line ) {
    throw new ErrorException( $msg, 0, $no, $file, $line );
} );

/* ---------- minimale WordPress-Stubs ---------- */
$GLOBALS['transients']   = array();
$GLOBALS['ttls']         = array();
$GLOBALS['remote_queue'] = array();
$GLOBALS['pw_counter']   = 0;
function wp_salt( $scheme = 'auth' ) { return 'synthetic-wordpress-salt'; }
function rest_url( $p ) { return 'https://wp.example.test/wp-json/' . $p; }
function set_transient( $k, $v, $ttl ) { $GLOBALS['transients'][ $k ] = $v; $GLOBALS['ttls'][ $k ] = $ttl; return true; }
function get_transient( $k ) { return $GLOBALS['transients'][ $k ] ?? false; }
function delete_transient( $k ) { unset( $GLOBALS['transients'][ $k ] ); return true; }
function wp_generate_password( $l = 12, $s = true, $e = true ) { return str_pad( 'r' . ( ++$GLOBALS['pw_counter'] ), $l, 'x' ); }
class Binding_Redirect extends Exception {}
function wp_redirect( $u ) { throw new Binding_Redirect( $u ); }
function wp_remote_post( $u, $a = array() ) { return array_shift( $GLOBALS['remote_queue'] ); }
function wp_remote_get( $u, $a = array() ) { return array_shift( $GLOBALS['remote_queue'] ); }
function wp_remote_retrieve_body( $r ) { return is_array( $r ) ? ( $r['body'] ?? '' ) : ''; }
function is_wp_error( $t ) { return $t instanceof WP_Error; }
function apply_filters( $hook, $value ) {
    if ( $hook === 'curriculr_apps' ) {
        $value['klausurplan'] = array( 'url' => 'https://klausurplan.example.test/', 'groups' => 'Schulleitung' );
    }
    return $value;
}
class WP_Error { public $code; public function __construct( $c = '', $m = '' ) { $this->code = $c; } }
class WP_REST_Response { public $data; public $status; public function __construct( $d, $s = 200 ) { $this->data = $d; $this->status = $s; } }
function add_action() {}

require __DIR__ . '/../../plugin/curriculr-auth.php';

/* ---------- Helfer ---------- */
class Binding_Token_Req {
    private $body;
    public function __construct( $body ) { $this->body = $body; }
    public function get_json_params() { return $this->body; }
}

function binding_keys( $prefix ) {
    return array_values( array_filter( array_keys( $GLOBALS['transients'] ), function ( $k ) use ( $prefix ) {
        return strpos( $k, $prefix ) === 0;
    } ) );
}

/** Calls a redirecting handler; returns the target URL or the REST response. */
function binding_call( $handler, $params ) {
    try {
        return $handler( $params );
    } catch ( Binding_Redirect $e ) {
        return $e->getMessage();
    }
}

/** Runs /auth/login; returns array( redirect URL, state, state transient ). */
function binding_login( $params ) {
    $GLOBALS['transients'] = array();
    $url = binding_call( 'gsh_tp_curriculr_rest_auth_login', $params );
    gsh_assert_true( is_string( $url ), 'Login leitet zu IServ weiter' );
    parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $q );
    return array( $url, $q['state'], get_transient( 'gsh_tp_cur_oauth_' . $q['state'] ) );
}

/** Runs /auth/callback against a simulated IServ; returns array( URL, code ). */
function binding_callback( $state, $extra = array() ) {
    $saved = get_transient( 'gsh_tp_cur_oauth_' . $state );
    $idt   = gsh_tp_curriculr_jwt_sign( array( 'nonce' => $saved['nonce'] ), 'simulated-iserv' );
    $GLOBALS['remote_queue'] = array(
        array( 'body' => json_encode( array( 'access_token' => 'at', 'id_token' => $idt ) ) ),
        array( 'body' => json_encode( array( 'sub' => 'muster', 'name' => 'Muster Person', 'iserv:groups' => array( 'Schulleitung' ) ) ) ),
    );
    $url = binding_call( 'gsh_tp_curriculr_rest_auth_callback', array_merge( array( 'state' => $state, 'code' => 'iserv-code' ), $extra ) );
    gsh_assert_eq( binding_keys( 'gsh_tp_cur_oauth_' ), array(), 'State-Transient nach Callback gelöscht' );
    parse_str( (string) parse_url( $url, PHP_URL_FRAGMENT ), $f );
    return array( $url, $f['auth'] ?? '' );
}

function binding_exchange( $body ) {
    return gsh_tp_curriculr_rest_auth_token( new Binding_Token_Req( $body ) );
}

function binding_assert_rejected( $body, $msg ) {
    $r = binding_exchange( $body );
    gsh_assert_eq( array( $r->status, $r->data ), array( 401, array( 'error' => 'invalid_or_expired' ) ), $msg . ' → 401' );
    gsh_assert_eq( binding_keys( 'gsh_tp_cur_handoff_' ), array(), $msg . ' → Code verbraucht' );
}

// RFC 7636, Appendix B.
$verifier  = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';
$challenge = 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM';
$other     = str_repeat( 'A', 43 );

/* ---------- /auth/login ---------- */
$bad = array(
    'leer'                   => '',
    'zu kurz'                => substr( $challenge, 1 ),
    'zu lang'                => $challenge . 'A',
    'Zeilenumbruch am Ende'  => $challenge . "\n",
    'Padding'                => substr( $challenge, 1 ) . '=',
    'Standard-Base64'        => substr( $challenge, 1 ) . '+',
    'Array'                  => array( $challenge ),
    'leeres Array'           => array(),
    'Zahl'                   => 0,
    'false'                  => false,
);
foreach ( $bad as $label => $value ) {
    $GLOBALS['transients'] = array();
    $r = binding_call( 'gsh_tp_curriculr_rest_auth_login', array( 'challenge' => $value ) );
    gsh_assert_eq( is_object( $r ) ? array( $r->status, $r->data ) : $r, array( 400, array( 'error' => 'bad_challenge' ) ), "Login, challenge $label → 400" );
    gsh_assert_eq( binding_keys( 'gsh_tp_cur_oauth_' ), array(), "Login, challenge $label → kein State-Transient" );
}

list( $url, , $saved ) = binding_login( array( 'app' => 'klausurplan', 'challenge' => $challenge ) );
gsh_assert_eq( array_keys( $saved ), array( 'nonce', 'app', 'challenge' ), 'State mit challenge: nonce, app, challenge' );
gsh_assert_eq( $saved['challenge'] ?? null, $challenge, 'State enthält die gesendete challenge' );
gsh_assert_eq( strpos( $url, $challenge ), false, 'challenge steht nicht in der IServ-Adresse' );

list( , , $saved ) = binding_login( array( 'app' => 'klausurplan' ) );
gsh_assert_eq( array_keys( $saved ), array( 'nonce', 'app' ), 'State ohne challenge: genau nonce, app' );

/* ---------- vollständiger Ablauf mit Bindung ---------- */
list( , $state )     = binding_login( array( 'app' => 'klausurplan', 'challenge' => $challenge ) );
list( $url, $code )  = binding_callback( $state, array( 'challenge' => $other ) );
gsh_assert_eq( $url, 'https://klausurplan.example.test/#auth=' . $code, 'Rücksprung enthält nur den Einmal-Code' );
$handoff = get_transient( 'gsh_tp_cur_handoff_' . $code );
gsh_assert_true( is_array( $handoff ), 'Handoff mit Bindung ist ein Array' );
gsh_assert_eq( is_array( $handoff ) ? array_keys( $handoff ) : null, array( 'token', 'challenge' ), 'Handoff enthält token und challenge' );
gsh_assert_eq( is_array( $handoff ) ? $handoff['challenge'] : null, $challenge, 'challenge stammt aus dem State, nicht aus der Anfrage' );
gsh_assert_eq( $GLOBALS['ttls'][ 'gsh_tp_cur_handoff_' . $code ], 60, 'Handoff gilt 60 Sekunden' );
$r = binding_exchange( array( 'exchange' => $code, 'verifier' => $verifier ) );
gsh_assert_eq( $r->status, 200, 'richtiger verifier → 200' );
gsh_assert_eq( array_keys( $r->data ), array( 'token' ), 'Antwort enthält nur das Token' );
$jwt = gsh_tp_curriculr_jwt_verify( is_string( $r->data['token'] ) ? $r->data['token'] : '', CURRICULR_APP_TOKEN_KEY, time(), rest_url( 'curriculr/v1' ), 'https://klausurplan.example.test/' );
gsh_assert_true( $jwt['valid'], 'ausgegebenes Token ist gültig, aud = App-URL' );
binding_assert_rejected( array( 'exchange' => $code, 'verifier' => $verifier ), 'zweiter Einlöseversuch' );

/* ---------- vollständiger Ablauf ohne Bindung (bisherige Apps) ---------- */
list( , $state )    = binding_login( array() );
list( $url, $code ) = binding_callback( $state, array( 'challenge' => $challenge ) );
gsh_assert_eq( $url, 'https://planner.example.test/plan/#auth=' . $code, 'Rücksprung ohne Bindung unverändert' );
gsh_assert_true( is_string( get_transient( 'gsh_tp_cur_handoff_' . $code ) ), 'Handoff ohne Bindung bleibt ein String; challenge im Callback wird ignoriert' );
$r = binding_exchange( array( 'exchange' => $code ) );
gsh_assert_eq( $r->status, 200, 'ohne Bindung, ohne verifier → 200' );
binding_assert_rejected( array( 'exchange' => $code ), 'zweiter Einlöseversuch ohne Bindung' );

/* ---------- /auth/token: gebundener Code ---------- */
$bound     = array( 'token' => 'THE.APP.TOKEN', 'challenge' => $challenge );
$bad_verifiers = array(
    'falsch'                => $other,
    'challenge selbst'      => $challenge,
    'leer'                  => '',
    'zu kurz'               => substr( $verifier, 1 ),
    'zu lang'               => $verifier . 'A',
    'Zeilenumbruch am Ende' => $verifier . "\n",
    'Array'                 => array( $verifier ),
    'null'                  => null,
    'true'                  => true,
    'Zahl'                  => 0,
);
$GLOBALS['transients'] = array( 'gsh_tp_cur_handoff_B' => $bound );
binding_assert_rejected( array( 'exchange' => 'B' ), 'gebunden, verifier fehlt' );
foreach ( $bad_verifiers as $label => $value ) {
    $GLOBALS['transients'] = array( 'gsh_tp_cur_handoff_B' => $bound );
    binding_assert_rejected( array( 'exchange' => 'B', 'verifier' => $value ), "gebunden, verifier $label" );
}
$GLOBALS['transients'] = array( 'gsh_tp_cur_handoff_B' => $bound );
binding_exchange( array( 'exchange' => 'B', 'verifier' => $other ) );
binding_assert_rejected( array( 'exchange' => 'B', 'verifier' => $verifier ), 'richtiger verifier nach Fehlversuch' );

// A value of the right hash but the wrong format must not pass.
$short = 'kurz';
$GLOBALS['transients'] = array( 'gsh_tp_cur_handoff_B' => array( 'token' => 'T', 'challenge' => gsh_tp_curriculr_b64url_encode( hash( 'sha256', $short, true ) ) ) );
binding_assert_rejected( array( 'exchange' => 'B', 'verifier' => $short ), 'gebunden, Hash passt, Format nicht' );

/* ---------- /auth/token: ungebundener Code, auch aus der Zeit vor dem Update ---------- */
$GLOBALS['transients'] = array( 'gsh_tp_cur_handoff_U' => 'THE.APP.TOKEN' );
$r = binding_exchange( array( 'exchange' => 'U' ) );
gsh_assert_eq( array( $r->status, $r->data ), array( 200, array( 'token' => 'THE.APP.TOKEN' ) ), 'Handoff von vor dem Update → 200' );
foreach ( array_merge( array( 'gültiges Format' => $verifier ), $bad_verifiers ) as $label => $value ) {
    $GLOBALS['transients'] = array( 'gsh_tp_cur_handoff_U' => 'THE.APP.TOKEN' );
    binding_assert_rejected( array( 'exchange' => 'U', 'verifier' => $value ), "ungebunden, verifier $label" );
}

/* ---------- beschädigte Handoff-Einträge ---------- */
foreach ( array( array( 'token' => 'T' ), array( 'challenge' => $challenge ), array( 'token' => 'T', 'challenge' => null ) ) as $i => $broken ) {
    foreach ( array( array(), array( 'verifier' => $verifier ) ) as $j => $extra ) {
        $GLOBALS['transients'] = array( 'gsh_tp_cur_handoff_X' => $broken );
        binding_assert_rejected( array( 'exchange' => 'X' ) + $extra, "unvollständiger Handoff $i/$j" );
    }
}

/* ---------- Login von vor dem Update, Callback danach ---------- */
$GLOBALS['transients'] = array( 'gsh_tp_cur_oauth_alt' => array( 'nonce' => 'n-alt' ) );
list( , $code ) = binding_callback( 'alt' );
gsh_assert_eq( binding_exchange( array( 'exchange' => $code ) )->status, 200, 'State von vor dem Update → 200' );

gsh_test_done();
