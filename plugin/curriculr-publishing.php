<?php
/**
 * Curricu:lr Terminplan – published state of a plan.
 *
 * Every plan row holds the latest plan (json) and the last one sent as "oeffentlich"
 * (public_json). Website and calendar feeds only use the published one; planner and
 * draft preview use the latest. Loaded by curriculr-data-layer.php.
 *
 * @since 5.1.0
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'GSH_TP_CURRICULR_TEST' ) && PHP_SAPI !== 'cli' ) {
    exit;
}

/** Database version that introduced the published state. */
const CURRICULR_TP_DB_VERSION = 5;

/* ---------- Reading ---------- */

function curriculr_tp_has_public_columns() {
    return (int) get_option( 'gsh_tp_curriculr_db_version', 0 ) >= CURRICULR_TP_DB_VERSION;
}

/** Looks past the option cache: the update step may have finished since this request started. */
function curriculr_tp_refresh_db_version() {
    global $wpdb;
    if ( ! curriculr_tp_has_public_columns() && isset( $wpdb->options ) && function_exists( 'wp_cache_delete' )
        && (int) curriculr_tp_option_from_db( 'gsh_tp_curriculr_db_version' ) >= CURRICULR_TP_DB_VERSION ) {
        wp_cache_delete( 'gsh_tp_curriculr_db_version', 'options' );
        wp_cache_delete( 'alloptions', 'options' );
        wp_cache_delete( 'notoptions', 'options' );
    }
}

/** Version of the published plan; 0 = nothing published. */
function curriculr_tp_public_version( $row ) {
    if ( ! is_array( $row ) ) {
        return 0;
    }
    // Until the update step has run, the stored plan counts as published, as before.
    return (int) ( curriculr_tp_has_public_columns() ? ( $row['public_version'] ?? 0 ) : ( $row['version'] ?? 0 ) );
}

/** The published plan, or null. */
function curriculr_tp_public_doc( $row ) {
    if ( ! is_array( $row ) ) {
        return null;
    }
    if ( ! curriculr_tp_has_public_columns() ) {
        $json = $row['json'] ?? '';
    } else {
        $json = curriculr_tp_public_version( $row ) > 0 ? ( $row['public_json'] ?? '' ) : '';
    }
    $doc = json_decode( (string) $json, true );
    return is_array( $doc ) ? $doc : null;
}

/** Columns to write along with a plan that is sent as "oeffentlich". */
function curriculr_tp_public_columns( $data ) {
    curriculr_tp_refresh_db_version();
    if ( 'oeffentlich' !== $data['stage'] || ! curriculr_tp_has_public_columns() ) {
        return array();
    }
    return array(
        'public_json'    => $data['json'],
        'public_version' => $data['version'],
        'public_at'      => $data['updated_at'],
    );
}

/**
 * Plan key in the feed address of a calendar, '' for other addresses. School year keys are
 * alike at many schools, so the address must belong to this website or to the own year
 * (address from before a domain change).
 */
function curriculr_tp_own_address_plan( $profile ) {
    $url = (string) ( $profile['ical_url'] ?? '' );
    if ( ! preg_match( '#/curriculr/v1/feed/([a-z0-9_\-]+)/#', $url, $m ) ) {
        return '';
    }
    $own = 0 === strpos( $url, rest_url( 'curriculr/v1/feed/' ) )
        || ( ! gsh_tp_cal_is_extern( $profile ) && $m[1] === ( $profile['sj_key'] ?? '' ) );
    return $own ? $m[1] : '';
}

/** Key of the plan a calendar shows, '' if it does not show a stored plan. */
function curriculr_tp_profile_schoolyear( $profile ) {
    // The address is the most reliable hint: after old migrations the entry has another key.
    $sj = curriculr_tp_own_address_plan( $profile );
    if ( '' !== $sj ) {
        return $sj;
    }
    if ( ! empty( $profile['sj_key'] ) ) {
        return (string) $profile['sj_key'];
    }
    $map = get_option( 'gsh_tp_curriculr_profile_map', array() );
    foreach ( is_array( $map ) ? $map : array() as $sj => $entries ) {
        foreach ( is_array( $entries ) ? $entries : array( array( 'profileId' => $entries ) ) as $entry ) {
            if ( ( $entry['profileId'] ?? '' ) === ( $profile['id'] ?? null ) ) {
                return (string) $sj;
            }
        }
    }
    return '';
}

/**
 * Whether a calendar shows a plan stored here, and not IServ or another website.
 * Includes the own feed entered by hand as an external address.
 */
function curriculr_tp_is_planner_calendar( $profile ) {
    return '' !== curriculr_tp_own_address_plan( $profile )
        || ( '' === (string) ( $profile['ical_url'] ?? '' ) && ! gsh_tp_cal_is_extern( $profile ) );
}

/** Whether there is a plan for this calendar, but no published one. */
function curriculr_tp_is_unpublished( $profile ) {
    if ( ! curriculr_tp_is_planner_calendar( $profile ) ) {
        return false;
    }
    $sj  = curriculr_tp_profile_schoolyear( $profile );
    $row = '' !== $sj ? gsh_tp_curriculr_repo_get( $sj ) : null;
    return is_array( $row ) && null === curriculr_tp_public_doc( $row );
}

/* ---------- Draft preview ---------- */

/**
 * State while the draft preview renders: array( id, row, doc ) or null.
 * Pass an array to set it, false to end it, nothing to read it.
 */
function curriculr_tp_preview( $set = null ) {
    static $state = null;
    if ( null !== $set ) {
        $state = is_array( $set ) ? $set : null;
    }
    return $state;
}

/** IDs of the calendars the preview offers: draft years, years with unpublished changes, draft groups. */
function curriculr_tp_preview_ids() {
    global $wpdb;
    $changed = array();
    if ( curriculr_tp_has_public_columns() ) {
        $table = gsh_tp_curriculr_table();
        $rows  = $wpdb->get_results( "SELECT schoolyear, version, public_version FROM $table", ARRAY_A );
        foreach ( is_array( $rows ) ? $rows : array() as $row ) {
            if ( (int) $row['version'] !== (int) ( $row['public_version'] ?? 0 ) ) {
                $changed[ $row['schoolyear'] ] = true;
            }
        }
    }
    $ids = array( array(), array(), array() );
    foreach ( gsh_tp_get_profiles() as $p ) {
        if ( ! empty( $p['orphaned'] ) ) {
            continue;
        }
        $main = null === ( $p['group'] ?? null );
        if ( ! empty( $p['is_draft'] ) ) {
            $ids[ $main ? 0 : 2 ][] = $p['id'];
        } elseif ( $main && curriculr_tp_is_planner_calendar( $p ) && isset( $changed[ curriculr_tp_profile_schoolyear( $p ) ] ) ) {
            $ids[1][] = $p['id'];
        }
    }
    return array_merge( ...$ids );
}

/** Renders the preview of one calendar with the latest plan. Permission is checked by the caller. */
function curriculr_tp_render_preview( $atts, $id ) {
    $profile = gsh_tp_get_profile( $id );
    $row     = null;
    if ( $profile && curriculr_tp_is_planner_calendar( $profile ) ) {
        $sj  = curriculr_tp_profile_schoolyear( $profile );
        $row = '' !== $sj ? gsh_tp_curriculr_repo_get( $sj ) : null;
    }
    $doc = $row ? json_decode( (string) $row['json'], true ) : null;
    curriculr_tp_preview( array( 'id' => $id, 'row' => $row, 'doc' => is_array( $doc ) ? $doc : null ) );
    try {
        return gsh_tp_shortcode( $atts );
    } finally {
        curriculr_tp_preview( false );
    }
}

/** School year dates of the previewed plan instead of the stored ones. */
function curriculr_tp_preview_profile( $profile ) {
    $preview = curriculr_tp_preview();
    if ( ! $preview || ! $preview['doc'] || ! $profile || $preview['id'] !== $profile['id'] ) {
        return $profile;
    }
    $grenzen = gsh_tp_curriculr_quartal_grenzen_from_doc( $preview['doc'] );
    if ( '' !== $grenzen ) {
        $profile['quartal_grenzen'] = $grenzen;
        $profile['schuljahr_start'] = gsh_tp_curriculr_monday_of_week( $preview['doc']['schoolyear']['firstSchoolDay'] );
    }
    return $profile;
}

/** Categories of the previewed plan, or null outside a preview. Keywords come from WordPress. */
function curriculr_tp_preview_categories() {
    $preview = curriculr_tp_preview();
    if ( ! $preview || empty( $preview['doc']['categories'] ) || ! is_array( $preview['doc']['categories'] ) ) {
        return null;
    }
    $keywords = array_column( (array) get_option( 'gsh_tp_categories', array() ), 'keywords', 'id' );
    $out      = array();
    foreach ( $preview['doc']['categories'] as $c ) {
        $id    = is_array( $c ) && is_string( $c['id'] ?? null ) ? sanitize_key( $c['id'] ) : '';
        $label = is_array( $c ) && is_string( $c['label'] ?? null ) ? sanitize_text_field( $c['label'] ) : '';
        $color = is_array( $c ) && is_string( $c['color'] ?? null ) ? $c['color'] : '';
        if ( '' === $id || '' === $label || ! preg_match( '/^#[0-9a-fA-F]{6}\z/', $color ) ) {
            continue;
        }
        $slug  = is_string( $c['slug'] ?? null ) ? sanitize_key( $c['slug'] ) : '';
        $out[] = array( 'id' => $id, 'label' => $label, 'color' => $color, 'slug' => '' !== $slug ? $slug : $id, 'keywords' => (array) ( $keywords[ $id ] ?? array() ) );
    }
    return $out ? $out : null;
}

/* ---------- Database step ---------- */

/**
 * Adds the columns and takes over the plans visible until now as published, once.
 * Runs on init, so that the website does not depend on somebody opening the backend.
 */
function curriculr_tp_ensure_schema() {
    global $wpdb;
    if ( curriculr_tp_has_public_columns() || ! curriculr_tp_take_lock( 'gsh_tp_schema_lock' ) ) {
        return;
    }
    if ( (int) curriculr_tp_option_from_db( 'gsh_tp_curriculr_db_version' ) >= CURRICULR_TP_DB_VERSION || gsh_tp_curriculr_install() ) {
        $wpdb->delete( $wpdb->options, array( 'option_name' => 'gsh_tp_schema_lock' ) );
    }
    // After a failure the lock stays: the next attempt follows in two minutes, not with every request.
}

/**
 * Copies the stored plans into the published state. Only called while the version is below 5;
 * until then the stored plan is the visible one, also when an aborted step is repeated.
 */
function curriculr_tp_publish_existing_plans() {
    global $wpdb;
    $table = gsh_tp_curriculr_table();
    if ( ! $wpdb->get_results( "SHOW COLUMNS FROM $table LIKE 'public_version'", ARRAY_A ) ) {
        return false;
    }
    $rows = $wpdb->get_results( "SELECT schoolyear, stage FROM $table", ARRAY_A );
    if ( ! is_array( $rows ) || false === $wpdb->query( "UPDATE $table SET public_json = json, public_version = version, public_at = updated_at WHERE public_version <> version" ) ) {
        return false;
    }
    $open = array();
    foreach ( $rows as $row ) {
        if ( 'oeffentlich' !== $row['stage'] ) {
            $open[] = (string) $row['schoolyear'];
        }
    }
    update_option( 'gsh_tp_publish_notice', $open, false );
    return true;
}

/* ---------- Withdraw ---------- */

/**
 * Removes the published plan. The plan itself, its revisions and its links stay.
 * The version goes up, so that a planner still open elsewhere gets a conflict
 * instead of publishing the plan again with its next save.
 */
function curriculr_tp_withdraw( $sj, $version ) {
    global $wpdb;
    $row = gsh_tp_curriculr_repo_get( $sj );
    if ( ! $row ) {
        return false;
    }
    $next = (int) $row['version'] + 1;
    $done = $wpdb->update(
        gsh_tp_curriculr_table(),
        array( 'public_json' => null, 'public_version' => 0, 'public_at' => null, 'stage' => 'entwurf', 'version' => $next, 'updated_at' => current_time( 'mysql' ) ),
        array( 'schoolyear' => $sj, 'public_version' => (int) $version, 'version' => (int) $row['version'] )
    );
    if ( ! $done ) {
        return false;
    }
    gsh_tp_curriculr_repo_save_revision( $sj, $next, $row['json'], 'manual:' . get_current_user_id(), (string) wp_get_current_user()->display_name );
    gsh_tp_curriculr_prune_revisions( $sj );
    foreach ( gsh_tp_get_profiles() as $p ) {
        if ( curriculr_tp_profile_schoolyear( $p ) === $sj && curriculr_tp_is_planner_calendar( $p ) ) {
            curriculr_tp_drop_calendar_cache( $p['id'] );
        }
    }
    foreach ( gsh_tp_curriculr_profile_for( $sj ) as $mapping ) {
        $p = gsh_tp_get_profile( (string) ( $mapping['profileId'] ?? '' ) );
        if ( $p && curriculr_tp_is_planner_calendar( $p ) ) {
            curriculr_tp_drop_calendar_cache( $p['id'] );
        }
    }
    gsh_tp_clear_page_cache();
    return true;
}

function curriculr_tp_handle_withdraw() {
    $sj = sanitize_key( wp_unslash( $_POST['curriculr_tp_withdraw_sj'] ?? '' ) );
    if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['curriculr_tp_withdraw_n'] ?? '' ) ), 'curriculr_tp_withdraw_' . $sj ) ) {
        echo '<div class="notice notice-error"><p>Sicherheitsprüfung fehlgeschlagen.</p></div>';
        return;
    }
    if ( '1' !== ( $_POST['curriculr_tp_withdraw_confirm'] ?? '' ) ) {
        echo '<div class="notice notice-error"><p>Bitte bestätigen Sie, dass der Plan von der Website und aus den Kalender-Abos verschwindet.</p></div>';
        return;
    }
    $version = absint( $_POST['curriculr_tp_withdraw_version'] ?? 0 );
    if ( $version < 1 || ! curriculr_tp_has_public_columns() || ! curriculr_tp_withdraw( $sj, $version ) ) {
        echo '<div class="notice notice-error"><p>Der veröffentlichte Stand hat sich inzwischen geändert. Es wurde nichts entfernt. Bitte prüfen Sie die Anzeige und versuchen Sie es erneut.</p></div>';
        return;
    }
    echo '<div class="notice notice-success"><p>Der Plan ist nicht mehr öffentlich. Im Planer und in der Entwurf-Vorschau bleibt er erhalten. '
        . 'Ein geöffneter Planer meldet beim nächsten Senden eine neuere Version. Laden Sie den Plan dort neu von WordPress. Sonst sendet der Planer ihn weiter als „Öffentlich“, und er erscheint wieder.</p></div>';
}

/** Line below the stage: what the website shows, plus the way to remove it. */
function curriculr_tp_render_public_state( $sy ) {
    $sj  = sanitize_key( $sy['key'] );
    $row = gsh_tp_curriculr_repo_get( $sj );
    if ( ! $row || ! curriculr_tp_has_public_columns() ) {
        return;
    }
    $public = curriculr_tp_public_version( $row );
    $newer  = (int) $row['version'] !== $public;
    ?>
    <div class="curriculr-adm-row">
        <?php if ( ! $public ) : ?>
        <span>Website und Kalender-Abos: <strong>kein veröffentlichter Stand</strong></span>
        <span class="description">Der Plan erscheint, sobald der Planer ihn mit der Sichtbarkeit „Öffentlich“ sendet.</span>
        <?php else : ?>
        <span>Website und Kalender-Abos: <strong>Version <?php echo (int) $public; ?></strong><?php
        if ( ! empty( $row['public_at'] ) ) :
            ?> vom <?php echo esc_html( date_i18n( 'd.m.Y, H:i', strtotime( $row['public_at'] ) ) ); ?> Uhr<?php
        endif;
        ?></span>
            <?php if ( $newer ) : ?>
        <span class="description">Version <?php echo (int) $row['version']; ?> ist noch nicht veröffentlicht. Sie steht nur im Planer und in der Entwurf-Vorschau.</span>
            <?php endif; ?>
        <details>
            <summary>Von der Website nehmen</summary>
            <form method="post">
                <?php wp_nonce_field( 'curriculr_tp_withdraw_' . $sj, 'curriculr_tp_withdraw_n' ); ?>
                <input type="hidden" name="curriculr_tp_withdraw_sj" value="<?php echo esc_attr( $sj ); ?>" />
                <input type="hidden" name="curriculr_tp_withdraw_version" value="<?php echo (int) $public; ?>" />
                <label><input type="checkbox" name="curriculr_tp_withdraw_confirm" value="1" required />
                    Mir ist bewusst: Der Plan verschwindet von der Website, und die Kalender-Abos liefern keine Termine mehr.</label>
                <button type="submit" name="curriculr_tp_withdraw" value="1" class="button"
                        aria-label="<?php echo esc_attr( 'Von der Website nehmen: ' . $sy['label'] ); ?>">Von der Website nehmen</button>
            </form>
        </details>
        <?php endif; ?>
    </div>
    <?php
}

/** Stored plans without a school year entry of their own (mappings from before 4.24.0). */
function curriculr_tp_render_other_plans() {
    $known = array_column( gsh_tp_get_schoolyears(), 'key' );
    foreach ( curriculr_tp_feed_rows() ?? array() as $row ) {
        if ( ! in_array( $row['schoolyear'], $known, true ) ) {
            echo '<h3>' . esc_html( 'Weiterer Plan: ' . $row['schoolyear'] ) . '</h3>';
            curriculr_tp_render_public_state( array( 'key' => $row['schoolyear'], 'label' => $row['schoolyear'] ) );
        }
    }
}

/* ---------- Notice after the update ---------- */

function curriculr_tp_publish_notice() {
    if ( ! curriculr_tp_has_public_columns() && false !== get_option( 'gsh_tp_schema_lock', false ) && current_user_can( 'manage_options' ) ) {
        echo '<div class="notice notice-error"><p><strong>Curricu:lr Terminplan: Die Datenbank ist noch nicht aktualisiert.</strong> '
            . 'Bis dahin erscheinen auch Entwürfe auf der Website. Laden Sie die Seite in zwei Minuten neu. '
            . 'Bleibt der Hinweis, darf der Datenbank-Benutzer vermutlich keine Tabellen ändern. Wenden Sie sich an die Administration.</p></div>';
        return;
    }
    $years = get_option( 'gsh_tp_publish_notice', array() );
    if ( ! is_array( $years ) || ! $years || ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $labels = array_column( gsh_tp_get_schoolyears(), 'label', 'key' );
    $names  = array_map( static function ( $sj ) use ( $labels ) {
        return $labels[ $sj ] ?? $sj;
    }, $years );
    ?>
    <div class="notice notice-warning">
        <p><strong>Curricu:lr Terminplan: Bitte prüfen Sie die Veröffentlichung.</strong>
            Diese Pläne stehen im Planer nicht auf „Öffentlich“: <?php echo esc_html( implode( ', ', $names ) ); ?>.</p>
        <p>Ihr bisheriger Stand bleibt sichtbar. Neue Änderungen erscheinen auf der Website und in den Kalender-Abos erst, wenn Sie den Plan im Planer <strong>Öffentlich schalten</strong>.
            Soll ein Plan nicht öffentlich sein, wählen Sie unter <a href="<?php echo esc_url( admin_url( 'options-general.php?page=gsh-terminplan' ) ); ?>">Einstellungen → Schul-Terminplan</a> beim Schuljahr <strong>Von der Website nehmen</strong>.</p>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'curriculr_tp_dismiss_publish_notice' ); ?>
            <input type="hidden" name="action" value="curriculr_tp_dismiss_publish_notice" />
            <p><button type="submit" class="button">Hinweis ausblenden</button></p>
        </form>
    </div>
    <?php
}

function curriculr_tp_dismiss_publish_notice() {
    check_admin_referer( 'curriculr_tp_dismiss_publish_notice' );
    if ( ! current_user_can( 'manage_options' ) ) {
        status_header( 403 );
        exit;
    }
    delete_option( 'gsh_tp_publish_notice' );
    wp_safe_redirect( wp_get_referer() ?: admin_url() );
    exit;
}

if ( function_exists( 'add_action' ) ) {
    add_action( 'init', 'curriculr_tp_ensure_schema', 5 ); // before the other one-time steps
    add_action( 'admin_notices', 'curriculr_tp_publish_notice' );
    add_action( 'admin_post_curriculr_tp_dismiss_publish_notice', 'curriculr_tp_dismiss_publish_notice' );
}
