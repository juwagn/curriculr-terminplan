<?php
/**
 * Curricu:lr Terminplan – calendar links and public visibility.
 *
 * Keys for the calendar feeds, renewal of these keys per school year, and the
 * rules which school year a website visitor may open. Loaded by curriculr-data-layer.php.
 *
 * @since 5.0.0
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'GSH_TP_CURRICULR_TEST' ) && PHP_SAPI !== 'cli' ) {
    exit;
}

/* ---------- Pure: feed keys ---------- */

/** Key of one group feed. The full key cannot be derived from it; '' without key or group. */
function curriculr_tp_group_feed_key( $full_key, $group ) {
    $name = gsh_tp_curriculr_norm_group( $group );
    if ( '' === (string) $full_key || '' === $name ) {
        return '';
    }
    return hash_hmac( 'sha256', 'curriculr-feed-group|' . $name, (string) $full_key );
}

/** Constant-time check; an empty stored key never matches. */
function curriculr_tp_feed_key_matches( $expected, $given ) {
    return is_string( $expected ) && '' !== $expected && is_string( $given ) && hash_equals( $expected, $given );
}

/**
 * Finds the group a request path names, if the key belongs to it. Depending on the
 * permalink setting WordPress hands over the path segment encoded, decoded or with added slashes.
 */
function curriculr_tp_match_group_feed( $full_key, $raw_group, $given ) {
    $found = '';
    $raw   = is_scalar( $raw_group ) ? (string) $raw_group : '';
    foreach ( array( gsh_tp_curriculr_feed_group_name( $raw ), sanitize_text_field( $raw ), sanitize_text_field( wp_unslash( $raw ) ) ) as $group ) {
        if ( curriculr_tp_feed_key_matches( curriculr_tp_group_feed_key( $full_key, $group ), $given ) && '' === $found ) {
            $found = $group;
        }
    }
    return $found;
}

/* ---------- Stored feed addresses ---------- */

/**
 * Returns the current address for a stored own feed address, or the input unchanged.
 * Own = starts with this website's feed route, or still carries the replaced key.
 */
function curriculr_tp_current_feed_address( $url, $sj, $full_key, $old_key = '' ) {
    if ( ! is_string( $url ) || ! preg_match( '#/curriculr/v1/feed/([a-z0-9_\-]+)/([A-Za-z0-9]+)(?:/([^/?\#]+))?\.ics#', $url, $m ) || $m[1] !== $sj ) {
        return $url;
    }
    $base   = rest_url( 'curriculr/v1/feed/' );
    $is_own = 0 === strpos( $url, $base ) || ( '' !== $old_key && $m[2] === $old_key );
    if ( ! $is_own ) {
        return $url;
    }
    return isset( $m[3] ) && '' !== $m[3]
        ? gsh_tp_curriculr_feed_url_group( $sj, $full_key, rawurldecode( $m[3] ) )
        : gsh_tp_curriculr_feed_url( $sj, $full_key );
}

/** Group name in a stored feed address, or null. */
function curriculr_tp_address_group( $url ) {
    return preg_match( '#/curriculr/v1/feed/[a-z0-9_\-]+/[A-Za-z0-9]+/([^/?\#]+)\.ics#', (string) $url, $m ) ? rawurldecode( $m[1] ) : null;
}

/**
 * Group a calendar is limited to, or null. Profiles from before 4.24.0 that were mapped to
 * one group became main calendars; there only the address still names the group.
 */
function curriculr_tp_calendar_feed_group( $cal ) {
    if ( isset( $cal['group'] ) ) {
        return $cal['group'];
    }
    return gsh_tp_cal_is_extern( $cal ) ? null : curriculr_tp_address_group( $cal['ical_url'] ?? '' );
}

/** Rewrites every stored own address of a school year, whatever calendar holds it. */
function curriculr_tp_update_feed_addresses( $sj, $full_key, $old_key = '' ) {
    $schoolyears = gsh_tp_get_schoolyears();
    $changed     = false;
    foreach ( $schoolyears as $i => $sy ) {
        foreach ( (array) ( $sy['calendars'] ?? array() ) as $j => $cal ) {
            $url = (string) ( $cal['ical_url'] ?? '' );
            // Calendars filled by the planner always point to the feed of their own year.
            // Older entries lack the source mark, so the address itself must be a plan feed.
            $feed_group = curriculr_tp_calendar_feed_group( $cal );
            $new = $sj === ( $sy['key'] ?? '' ) && false !== strpos( $url, '/curriculr/v1/feed/' . $sj . '/' ) && ! gsh_tp_cal_is_extern( $cal )
                ? ( null === $feed_group ? gsh_tp_curriculr_feed_url( $sj, $full_key ) : gsh_tp_curriculr_feed_url_group( $sj, $full_key, $feed_group ) )
                : curriculr_tp_current_feed_address( $url, $sj, $full_key, $old_key );
            if ( $new !== ( $cal['ical_url'] ?? '' ) ) {
                $schoolyears[ $i ]['calendars'][ $j ]['ical_url'] = $new;
                $changed = true;
            }
        }
    }
    if ( $changed ) {
        gsh_tp_save_schoolyears( $schoolyears );
    }

    // Flat profiles and the single address from older versions.
    $profiles = get_option( 'gsh_tp_profiles', array() );
    $changed  = false;
    foreach ( is_array( $profiles ) ? $profiles : array() as $i => $p ) {
        $old = is_array( $p ) ? ( $p['ical_url'] ?? '' ) : '';
        $new = curriculr_tp_current_feed_address( $old, $sj, $full_key, $old_key );
        if ( $new !== $old ) {
            $profiles[ $i ]['ical_url'] = $new;
            $changed = true;
        }
    }
    if ( $changed ) {
        update_option( 'gsh_tp_profiles', $profiles, true );
    }
    $single = get_option( 'gsh_tp_ical_url', '' );
    $new    = curriculr_tp_current_feed_address( $single, $sj, $full_key, $old_key );
    if ( $new !== $single ) {
        update_option( 'gsh_tp_ical_url', $new );
    }
}

/** Brings all stored addresses in line with the stored keys, e.g. after a settings import. */
function curriculr_tp_update_all_feed_addresses() {
    global $wpdb;
    $table = gsh_tp_curriculr_table();
    $rows  = $wpdb->get_results( "SELECT schoolyear, feed_token FROM $table", ARRAY_A );
    foreach ( is_array( $rows ) ? $rows : array() as $row ) {
        if ( ! empty( $row['feed_token'] ) ) {
            curriculr_tp_update_feed_addresses( (string) $row['schoolyear'], (string) $row['feed_token'] );
        }
    }
}

/** All stored plans, or null on a database error. */
function curriculr_tp_feed_rows() {
    global $wpdb;
    $table = gsh_tp_curriculr_table();
    $rows  = $wpdb->get_results( "SELECT schoolyear, json, feed_token FROM $table ORDER BY schoolyear", ARRAY_A );
    return is_array( $rows ) && empty( $wpdb->last_error ) ? $rows : null;
}

/* ---------- Renewal ---------- */

/**
 * Replaces the key of a school year. All calendar links of that year end at once.
 *
 * @return bool false if there is no plan or the key could not be stored.
 */
function curriculr_tp_renew_feed_key( $sj ) {
    global $wpdb;
    $sj  = sanitize_key( $sj );
    $row = gsh_tp_curriculr_repo_get( $sj );
    if ( ! $row ) {
        return false;
    }
    $old = (string) ( $row['feed_token'] ?? '' );
    $new = wp_generate_password( 32, false, false );
    // Condition on the old key: of two parallel renewals only one wins.
    if ( ! $wpdb->update( gsh_tp_curriculr_table(), array( 'feed_token' => $new ), array( 'schoolyear' => $sj, 'feed_token' => $old ) ) ) {
        return false;
    }
    curriculr_tp_update_feed_addresses( $sj, $new, $old );
    // A parallel renewal may have won in the meantime: the addresses follow the stored key.
    $fresh = gsh_tp_curriculr_repo_get( $sj );
    if ( ! empty( $fresh['feed_token'] ) && $fresh['feed_token'] !== $new ) {
        curriculr_tp_update_feed_addresses( $sj, $fresh['feed_token'], $new );
    }

    $log        = get_option( 'gsh_tp_feed_links_renewed', array() );
    $log        = is_array( $log ) ? $log : array();
    $log[ $sj ] = gmdate( 'Y-m-d H:i:s' );
    update_option( 'gsh_tp_feed_links_renewed', $log, false );

    if ( function_exists( 'gsh_tp_clear_page_cache' ) ) {
        gsh_tp_clear_page_cache();
    }
    return true;
}

/** Fingerprint of a key for the form, so that sending the form twice renews only once. */
function curriculr_tp_feed_key_state( $full_key ) {
    return substr( hash_hmac( 'sha256', 'curriculr-feed-state', (string) $full_key ), 0, 16 );
}

/** Whether group links may exist for this plan, now or in one of its stored revisions. */
function curriculr_tp_plan_uses_groups( $sj, $doc ) {
    if ( is_array( $doc ) ) {
        if ( ! empty( $doc['availableGroups'] ) ) {
            return true;
        }
        foreach ( is_array( $doc['events'] ?? null ) ? $doc['events'] : array() as $e ) {
            if ( is_array( $e ) && ! empty( $e['groups'] ) ) {
                return true;
            }
        }
    }
    foreach ( gsh_tp_get_schoolyears() as $sy ) {
        foreach ( (array) ( $sy['calendars'] ?? array() ) as $cal ) {
            if ( ( $sy['key'] ?? '' ) === $sj && null !== ( $cal['group'] ?? null ) ) {
                return true;
            }
        }
    }
    foreach ( gsh_tp_curriculr_profile_for( $sj ) as $mapping ) {
        if ( '' !== (string) ( $mapping['group'] ?? '' ) ) {
            return true;
        }
    }
    global $wpdb;
    $table = gsh_tp_curriculr_revisions_table();
    $found = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM $table WHERE schoolyear = %s AND ( json LIKE %s OR json LIKE %s )",
        $sj,
        '%"groups":["%',
        '%"availableGroups":["%'
    ) );
    // On a database error rather renew once too often than keep an old link.
    return null === $found || ! empty( $wpdb->last_error ) || 0 < (int) $found;
}

/** Reads an option past all caches; a parallel request may have changed it just now. */
function curriculr_tp_option_from_db( $name ) {
    global $wpdb;
    return $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $name ) );
}

/** Takes the migration lock. add_option() is not atomic, INSERT IGNORE is (as in WP_Upgrader). */
function curriculr_tp_take_feed_lock() {
    global $wpdb;
    $lock = 'gsh_tp_feed_links_lock';
    $sql  = "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')";
    if ( $wpdb->query( $wpdb->prepare( $sql, $lock, (string) time() ) ) ) {
        return true;
    }
    // A lock left behind by a crash expires after two minutes; the next request takes over.
    if ( time() - (int) curriculr_tp_option_from_db( $lock ) > 120 ) {
        $wpdb->delete( $wpdb->options, array( 'option_name' => $lock ) );
    }
    return false;
}

/**
 * One-time step after the update: renews the links of all plans that use groups.
 * Progress is stored per school year, so an aborted run continues where it stopped.
 */
function curriculr_tp_migrate_feed_links() {
    global $wpdb;
    if ( 1 <= (int) get_option( 'gsh_tp_feed_links_version', 0 ) || (int) get_option( 'gsh_tp_curriculr_db_version', 0 ) < 1 ) {
        return;
    }
    if ( ! curriculr_tp_take_feed_lock() ) {
        return;
    }
    if ( function_exists( 'gsh_tp_migrate_calendar_source' ) ) {
        gsh_tp_migrate_calendar_source(); // marks IServ calendars; otherwise runs only in the backend
    }
    if ( 1 <= (int) curriculr_tp_option_from_db( 'gsh_tp_feed_links_version' ) ) {
        $wpdb->delete( $wpdb->options, array( 'option_name' => 'gsh_tp_feed_links_lock' ) );
        return; // finished by a parallel request in the meantime
    }
    $rows = curriculr_tp_feed_rows();
    $done = json_decode( (string) curriculr_tp_option_from_db( 'gsh_tp_feed_links_progress' ), true );
    $done = is_array( $done ) ? $done : array();
    $kept = array();
    $ok   = null !== $rows;
    foreach ( $rows ?? array() as $row ) {
        $sj = (string) $row['schoolyear'];
        if ( in_array( $sj, $done, true ) ) {
            continue;
        }
        if ( ! curriculr_tp_plan_uses_groups( $sj, json_decode( (string) $row['json'], true ) ) ) {
            $kept[] = $sj;
            continue;
        }
        if ( ! curriculr_tp_renew_feed_key( $sj ) ) {
            $ok = false;
            continue;
        }
        $done[] = $sj;
        update_option( 'gsh_tp_feed_links_progress', wp_json_encode( $done ), false );
        update_option( 'gsh_tp_feed_links_notice', $done, false );
    }
    if ( $ok ) {
        update_option( 'gsh_tp_feed_links_kept', $kept, false );
        update_option( 'gsh_tp_feed_links_version', 1, true );
        delete_option( 'gsh_tp_feed_links_progress' );
    }
    $wpdb->delete( $wpdb->options, array( 'option_name' => 'gsh_tp_feed_links_lock' ) );
}

/* ---------- Calendar IDs ---------- */

/**
 * IDs of all calendars of a school year, by position. gsh_tp_calendar_id() drops special
 * characters, so two group names can shorten to the same ID ("Jg. 1/2", "Jg. 12"). A stored
 * ID always wins; otherwise live calendars get the plain ID first (existing shortcodes) and
 * every further one gets a suffix from its real name.
 */
function curriculr_tp_calendar_ids( $sy ) {
    $calendars = (array) ( $sy['calendars'] ?? array() );
    $ids       = array_filter( array_map( static function ( $cal ) {
        return (string) ( $cal['cal_id'] ?? '' );
    }, $calendars ) );
    foreach ( array( false, true ) as $orphaned ) {
        foreach ( $calendars as $j => $cal ) {
            if ( isset( $ids[ $j ] ) || $orphaned !== ! empty( $cal['orphaned'] ) ) {
                continue;
            }
            $id = gsh_tp_calendar_id( $sy['key'], $cal['group'] ?? null );
            if ( in_array( $id, $ids, true ) ) {
                $id .= '-' . substr( md5( (string) ( $cal['group'] ?? '' ) ), 0, 8 );
            }
            $ids[ $j ] = $id;
        }
    }
    return $ids;
}

/** Stores the assigned IDs, so that they stay the same when calendars are added or deleted. */
function curriculr_tp_store_calendar_ids( $sy ) {
    foreach ( curriculr_tp_calendar_ids( $sy ) as $j => $id ) {
        $sy['calendars'][ $j ]['cal_id'] = $id;
    }
    return $sy;
}

/** Fills the caches of all calendars the planner provides from the stored plan. */
function curriculr_tp_rebuild_calendar_caches( $sy ) {
    $row = gsh_tp_curriculr_repo_get( $sy['key'] );
    $doc = $row ? json_decode( (string) $row['json'], true ) : null;
    if ( ! is_array( $doc ) ) {
        return;
    }
    foreach ( curriculr_tp_calendar_ids( $sy ) as $j => $id ) {
        $cal = $sy['calendars'][ $j ];
        if ( empty( $cal['orphaned'] ) && ! gsh_tp_cal_is_extern( $cal ) ) {
            update_option( gsh_tp_ck( 'gsh_tp_ical_', sanitize_key( $id ) ), gsh_tp_curriculr_build_ics( $doc, curriculr_tp_calendar_feed_group( $cal ) ), false );
        }
    }
}

function curriculr_tp_drop_calendar_cache( $id ) {
    $pid = sanitize_key( $id );
    delete_option( gsh_tp_ck( 'gsh_tp_ical_', $pid ) );
    delete_option( 'gsh_tp_backup_' . $pid );
    delete_transient( gsh_tp_ck( 'gsh_tp_fresh_', $pid ) );
    delete_transient( gsh_tp_ck( 'gsh_tp_chg_', $pid ) );
    delete_transient( 'gsh_tp_snap_' . $pid );
}

/* ---------- Public visibility ---------- */

/** Whether visitors may open this calendar through the school year switcher (?sj=). */
function curriculr_tp_is_listed( $profile ) {
    return is_array( $profile ) && empty( $profile['is_draft'] )
        && ( ! empty( $profile['is_active'] ) || ! empty( $profile['in_switcher'] ) );
}

/** Calendar shown on pages that name no school year: the active one, else a released one. */
function curriculr_tp_default_profile_id() {
    $profiles = gsh_tp_get_profiles();
    foreach ( array( 'is_active', 'in_switcher' ) as $flag ) {
        foreach ( $profiles as $p ) {
            if ( ! empty( $p[ $flag ] ) && empty( $p['is_draft'] ) ) {
                return $p['id'];
            }
        }
    }
    foreach ( $profiles as $p ) {
        // An active draft keeps its own notice; profiles from before 4.24.0 keep the old fallback.
        if ( ! empty( $p['is_active'] ) || ! isset( $p['sj_key'] ) ) {
            return $p['id'];
        }
    }
    return '';
}

/** Group of an embedded view: the shortcode attribute, else the group of the named calendar. */
function curriculr_tp_view_group( $attribute, $calendar_group ) {
    $group = sanitize_text_field( $attribute );
    return '' !== $group ? $group : (string) $calendar_group; // "0" is a valid group name
}

/** Calendar of the draft preview: a whole school year before a single group. */
function curriculr_tp_draft_profile_id() {
    $first = '';
    foreach ( gsh_tp_get_profiles() as $p ) {
        if ( empty( $p['is_draft'] ) ) {
            continue;
        }
        if ( null === ( $p['group'] ?? null ) ) {
            return $p['id'];
        }
        $first = '' === $first ? $p['id'] : $first;
    }
    return $first;
}

/**
 * One-time step after the update: without an active school year the website showed the
 * first calendar. Release that one explicitly so existing pages do not go blank.
 */
function curriculr_tp_migrate_visibility() {
    if ( get_option( 'gsh_tp_visibility_version' ) ) {
        return;
    }
    $schoolyears = gsh_tp_get_schoolyears();
    if ( empty( $schoolyears ) ) {
        return;
    }
    // Calendars that shared an ID also shared a cache: separate both.
    foreach ( $schoolyears as $i => $sy ) {
        $plain = array();
        foreach ( (array) ( $sy['calendars'] ?? array() ) as $cal ) {
            $plain[] = gsh_tp_calendar_id( $sy['key'], $cal['group'] ?? null );
        }
        $schoolyears[ $i ] = curriculr_tp_store_calendar_ids( $sy );
        if ( count( $plain ) !== count( array_unique( $plain ) ) ) {
            curriculr_tp_rebuild_calendar_caches( $schoolyears[ $i ] );
        }
    }
    gsh_tp_save_schoolyears( $schoolyears );
    $profiles   = gsh_tp_get_profiles();
    $has_active = false;
    foreach ( $profiles as $p ) {
        $has_active = $has_active || ( ! empty( $p['is_active'] ) && empty( $p['is_draft'] ) );
    }
    if ( ! $has_active && $profiles && empty( $profiles[0]['is_draft'] ) ) {
        foreach ( $schoolyears as $i => $sy ) {
            if ( $sy['key'] === ( $profiles[0]['sj_key'] ?? '' ) ) {
                $schoolyears[ $i ]['in_switcher'] = true;
                gsh_tp_save_schoolyears( $schoolyears );
                break;
            }
        }
    }
    update_option( 'gsh_tp_visibility_version', 1, true );
}

/* ---------- Backend ---------- */

/** POST handler: release a school year for the switcher ("1") or withdraw it ("0"). */
function curriculr_tp_handle_set_switcher() {
    $sj = sanitize_key( wp_unslash( $_POST['curriculr_tp_switcher_sj'] ?? '' ) );
    if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['curriculr_tp_switcher_n'] ?? '' ) ), 'curriculr_tp_switcher_' . $sj ) ) {
        echo '<div class="notice notice-error"><p>Sicherheitsprüfung fehlgeschlagen.</p></div>';
        return;
    }
    $schoolyears = gsh_tp_get_schoolyears();
    foreach ( $schoolyears as $i => $sy ) {
        if ( $sy['key'] === $sj ) {
            $on = '1' === ( $_POST['curriculr_tp_set_switcher'] ?? '' );
            $schoolyears[ $i ]['in_switcher'] = $on;
            gsh_tp_save_schoolyears( $schoolyears );
            gsh_tp_clear_page_cache();
            echo '<div class="notice notice-success"><p>' . ( $on
                ? 'Schuljahr für den Umschalter freigegeben. Kalender mit dem Status „Entwurf“ bleiben verborgen.'
                : 'Schuljahr aus dem Umschalter entfernt.' ) . '</p></div>';
            return;
        }
    }
    echo '<div class="notice notice-error"><p>Schuljahr nicht gefunden.</p></div>';
}

/** Switcher release below the school year header. */
function curriculr_tp_render_switcher_setting( $sy ) {
    if ( ! empty( $sy['is_active'] ) ) {
        return; // the active year is always offered
    }
    $sj = sanitize_key( $sy['key'] );
    $on = ! empty( $sy['in_switcher'] );
    ?>
    <form method="post" class="curriculr-adm-row">
        <?php wp_nonce_field( 'curriculr_tp_switcher_' . $sj, 'curriculr_tp_switcher_n' ); ?>
        <input type="hidden" name="curriculr_tp_switcher_sj" value="<?php echo esc_attr( $sj ); ?>" />
        <span>Umschalter auf der Website: <strong><?php echo $on ? 'freigegeben' : 'nicht freigegeben'; ?></strong></span>
        <button type="submit" name="curriculr_tp_set_switcher" value="<?php echo $on ? '0' : '1'; ?>" class="button"
                aria-label="<?php echo esc_attr( ( $on ? 'Aus dem Umschalter entfernen: ' : 'Für den Umschalter freigeben: ' ) . $sy['label'] ); ?>">
            <?php echo $on ? 'Aus dem Umschalter entfernen' : 'Für den Umschalter freigeben'; ?>
        </button>
        <span class="description">Ohne Freigabe können Besucher dieses Schuljahr nicht über den Umschalter öffnen.</span>
    </form>
    <?php
}

/** POST handler: renew the calendar links of one school year. */
function curriculr_tp_handle_renew_links() {
    $sj = sanitize_key( wp_unslash( $_POST['curriculr_tp_renew_sj'] ?? '' ) );
    if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['curriculr_tp_renew_n'] ?? '' ) ), 'curriculr_tp_renew_' . $sj ) ) {
        echo '<div class="notice notice-error"><p>Sicherheitsprüfung fehlgeschlagen.</p></div>';
        return;
    }
    if ( '1' !== ( $_POST['curriculr_tp_renew_confirm'] ?? '' ) ) {
        echo '<div class="notice notice-error"><p>Bitte bestätigen Sie, dass alle Kalender-Abos dieses Schuljahres neu eingerichtet werden müssen.</p></div>';
        return;
    }
    $row = gsh_tp_curriculr_repo_get( $sj );
    if ( $row && ! hash_equals( curriculr_tp_feed_key_state( $row['feed_token'] ), sanitize_text_field( wp_unslash( $_POST['curriculr_tp_renew_state'] ?? '' ) ) ) ) {
        echo '<div class="notice notice-info"><p>Die Kalender-Links wurden bereits erneuert. Es wurde nichts geändert.</p></div>';
        return;
    }
    if ( ! curriculr_tp_renew_feed_key( $sj ) ) {
        echo '<div class="notice notice-error"><p>Die Kalender-Links konnten nicht erneuert werden. Die bisherigen Links gelten weiter. Bitte versuchen Sie es erneut.</p></div>';
        return;
    }
    echo '<div class="notice notice-success"><p>Kalender-Links erneuert. Die bisherigen Links gelten nicht mehr. '
        . 'Geben Sie die neuen Links weiter und richten Sie das Abo in IServ neu ein. Im Planer erscheinen sie, sobald Sie den Plan erneut senden und „Kalender einrichten“ ausführen.</p></div>';
}

/** Section "Kalender-Links": one entry per stored plan, also for plans without a school year entry. */
function curriculr_tp_render_feed_links() {
    $rows = curriculr_tp_feed_rows();
    if ( ! $rows ) {
        return;
    }
    $labels = array_column( gsh_tp_get_schoolyears(), 'label', 'key' );
    $log    = get_option( 'gsh_tp_feed_links_renewed', array() );
    ?>
    <h2>Kalender-Links</h2>
    <p>Jede Gruppe hat einen eigenen Link. Erneuern Sie die Links, wenn einer in falsche Hände geraten ist. Danach gelten alle bisherigen Links des Schuljahres nicht mehr.</p>
    <?php
    foreach ( $rows as $row ) :
        $sj    = sanitize_key( $row['schoolyear'] );
        $label = $labels[ $sj ] ?? $sj;
        $last  = is_array( $log ) && ! empty( $log[ $sj ] ) ? get_date_from_gmt( $log[ $sj ], 'd.m.Y, H:i' ) . ' Uhr' : '';
        ?>
    <form method="post" class="curriculr-adm-row">
        <?php wp_nonce_field( 'curriculr_tp_renew_' . $sj, 'curriculr_tp_renew_n' ); ?>
        <input type="hidden" name="curriculr_tp_renew_sj" value="<?php echo esc_attr( $sj ); ?>" />
        <input type="hidden" name="curriculr_tp_renew_state" value="<?php echo esc_attr( curriculr_tp_feed_key_state( $row['feed_token'] ) ); ?>" />
        <strong><?php echo esc_html( $label ); ?></strong>
        <?php if ( $last ) : ?><span class="description">Zuletzt erneuert: <?php echo esc_html( $last ); ?></span><?php endif; ?>
        <label>
            <input type="checkbox" name="curriculr_tp_renew_confirm" value="1" required />
            Mir ist bewusst: Alle Kalender-Abos dieses Schuljahres müssen neu eingerichtet werden, auch in IServ.
        </label>
        <button type="submit" name="curriculr_tp_renew_links" value="1" class="button"
                aria-label="<?php echo esc_attr( 'Kalender-Links erneuern: ' . $label ); ?>">Kalender-Links erneuern</button>
    </form>
        <?php
    endforeach;
}

/** Notice after the automatic renewal, until an administrator dismisses it. */
function curriculr_tp_feed_links_notice() {
    $years = get_option( 'gsh_tp_feed_links_notice', array() );
    $years = is_array( $years ) ? $years : array();
    $kept  = (array) get_option( 'gsh_tp_feed_links_kept', array() );
    if ( ( ! $years && ! $kept ) || ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $labels = array_column( gsh_tp_get_schoolyears(), 'label', 'key' );
    $name   = static function ( $sj ) use ( $labels ) {
        return $labels[ $sj ] ?? $sj;
    };
    $names  = array_map( $name, $years );
    $kept   = array_map( $name, $kept );
    ?>
    <div class="notice notice-warning">
        <?php if ( $names ) : ?>
        <p><strong>Curricu:lr Terminplan: Die Kalender-Links wurden erneuert.</strong>
            Betroffen: <?php echo esc_html( implode( ', ', $names ) ); ?>.
            Bisherige Kalender-Abos dieser Schuljahre aktualisieren sich nicht mehr.</p>
        <p>Richten Sie das Abo in IServ neu ein und geben Sie die neuen Links weiter. Sie stehen unter
            <a href="<?php echo esc_url( admin_url( 'options-general.php?page=gsh-terminplan' ) ); ?>">Einstellungen → Schul-Terminplan</a>.
            Die Anzeige auf der Website läuft weiter. Ausnahme: Bezieht sie ihre Termine aus einem IServ-Kalender, der diesen Plan abonniert hat, richten Sie zuerst dessen Abo neu ein.</p>
        <?php endif; ?>
        <?php if ( $kept ) : ?>
        <p>Curricu:lr Terminplan: Kalender-Links nicht erneuert, weil dort keine Gruppen gefunden wurden: <?php echo esc_html( implode( ', ', $kept ) ); ?>. Haben Sie dafür früher Gruppen-Links verteilt, erneuern Sie die Links von Hand.</p>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'curriculr_tp_dismiss_links_notice' ); ?>
            <input type="hidden" name="action" value="curriculr_tp_dismiss_links_notice" />
            <p><button type="submit" class="button">Hinweis ausblenden</button></p>
        </form>
    </div>
    <?php
}

function curriculr_tp_dismiss_links_notice() {
    check_admin_referer( 'curriculr_tp_dismiss_links_notice' );
    if ( ! current_user_can( 'manage_options' ) ) {
        status_header( 403 );
        exit;
    }
    delete_option( 'gsh_tp_feed_links_notice' );
    delete_option( 'gsh_tp_feed_links_kept' );
    wp_safe_redirect( wp_get_referer() ?: admin_url() );
    exit;
}

/* ---------- Backup file names ---------- */

/** Unguessable, stable base name (without extension) of a daily backup. */
function curriculr_tp_backup_basename( $sj, $stamp ) {
    return $sj . '-' . substr( hash_hmac( 'sha256', 'curriculr-backup|' . $sj . '|' . $stamp, wp_salt( 'auth' ) ), 0, 32 ) . '-' . $stamp;
}

/** Renames backups from older versions to the new scheme. */
function curriculr_tp_rename_old_backups( $dir ) {
    foreach ( array_merge( glob( "$dir/*.json" ) ?: array(), glob( "$dir/*.ics" ) ?: array() ) as $path ) {
        if ( preg_match( '/^(.+)-(\d{4}-\d{2}-\d{2})\.(json|ics)\z/', basename( $path ), $m ) && ! preg_match( '/-[0-9a-f]{32}\z/', $m[1] ) ) {
            rename( $path, $dir . '/' . curriculr_tp_backup_basename( $m[1], $m[2] ) . '.' . $m[3] );
        }
    }
}

function curriculr_tp_migrate_backups() {
    if ( get_option( 'gsh_tp_backup_names_version' ) ) {
        return;
    }
    $uploads = wp_upload_dir( null, false );
    if ( empty( $uploads['error'] ) && ! empty( $uploads['basedir'] ) && is_dir( $uploads['basedir'] . '/curriculr-backups' ) ) {
        curriculr_tp_rename_old_backups( $uploads['basedir'] . '/curriculr-backups' );
    }
    update_option( 'gsh_tp_backup_names_version', 1, true );
}

if ( function_exists( 'add_action' ) ) {
    // On init, not admin_init: must not wait until somebody opens the backend.
    add_action( 'init', 'curriculr_tp_migrate_feed_links' );
    add_action( 'init', 'curriculr_tp_migrate_visibility' );
    add_action( 'init', 'curriculr_tp_migrate_backups' );
    add_action( 'admin_notices', 'curriculr_tp_feed_links_notice' );
    add_action( 'admin_post_curriculr_tp_dismiss_links_notice', 'curriculr_tp_dismiss_links_notice' );
}
