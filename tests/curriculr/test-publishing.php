<?php
// Published state: website and subscriptions show the last plan sent as "oeffentlich". Synthetic data only.
require __DIR__ . '/assert.php';

define( 'ABSPATH', __DIR__ . '/fixtures/wp/' );
define( 'GSH_TP_CURRICULR_TEST', true );
define( 'ARRAY_A', 'ARRAY_A' );

foreach ( array( 'esc_attr', 'esc_html', 'esc_url' ) as $fn ) {
    eval( 'function ' . $fn . '( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, "UTF-8" ); }' );
}
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_unslash( $s ) { return $s; }
function absint( $v ) { return abs( (int) $v ); }
function plugin_dir_path( $f ) { return rtrim( dirname( $f ), '/' ) . '/'; }
function plugin_dir_url( $f ) { return 'https://example.test/wp-content/plugins/gsh-terminplan/'; }
function plugin_basename( $f ) { return basename( dirname( $f ) ) . '/' . basename( $f ); }
foreach ( array( 'add_action', 'add_filter', 'add_shortcode', 'register_activation_hook', 'register_deactivation_hook', 'register_uninstall_hook', 'wp_enqueue_script', 'wp_clear_scheduled_hook', 'wp_unschedule_event', 'wp_schedule_event' ) as $fn ) {
    eval( 'function ' . $fn . '() {}' );
}
function wp_next_scheduled() { return false; }
function get_transient() { return false; }
function set_transient() { return true; }
function delete_transient() { return true; }
function wp_json_encode( $v ) { return json_encode( $v ); }
function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }
function current_user_can() { return $GLOBALS['is_admin'] ?? false; }
function wp_verify_nonce( $n, $action ) { return $n === 'nonce:' . $action; }
function current_datetime() { return new DateTimeImmutable( '2026-09-18 09:00:00' ); }
function shortcode_atts( $defaults, $atts ) { return array_merge( $defaults, array_intersect_key( (array) $atts, $defaults ) ); }
function add_query_arg( $k, $v = '' ) { return '/plan/?' . $k . '=' . $v; }
function remove_query_arg() { return '/plan/'; }
function wp_http_validate_url( $u ) { return false !== filter_var( $u, FILTER_VALIDATE_URL ); }
function esc_url_raw( $u ) { return $u; }
function sanitize_textarea_field( $s ) { return trim( (string) $s ); }
function esc_html__( $s ) { return $s; }
function esc_attr__( $s ) { return $s; }
function wp_timezone() { return new DateTimeZone( 'Europe/Berlin' ); }
function wp_date( $f ) { return gmdate( $f ); }
function current_time( $f ) { return '2026-09-18'; }
function wp_create_nonce() { return 'nonce'; }
function admin_url( $p = '' ) { return 'https://example.test/wp-admin/' . $p; }
function rest_url( $p = '' ) { return 'https://example.test/wp-json/' . $p; }
function spawn_cron() {}
function wp_schedule_single_event() {}
class WP_REST_Response { public $data; public $status; public function __construct( $d, $s = 200 ) { $this->data = $d; $this->status = $s; } }
$GLOBALS['_wp_options'] = array();
function get_option( $k, $d = false ) { return $GLOBALS['_wp_options'][ $k ] ?? $d; }
function update_option( $k, $v ) { $GLOBALS['_wp_options'][ $k ] = $v; return true; }
function delete_option( $k ) { unset( $GLOBALS["_wp_options"][ $k ] ); return true; }

function demo_doc( $title ) {
    return array(
        'meta'        => array( 'name' => 'Muster-Gesamtschule' ),
        'categories'  => array(),
        'schoolyear'  => array( 'holidays' => array() ),
        'annotations' => array( array( 'id' => 'a1', 'weekStart' => '2026-09-21', 'order' => 0, 'text' => $title . '-Anmerkung', 'updatedAt' => '' ) ),
        'events'      => array(
            array( 'id' => 'e1', 'title' => $title . '-Eltern', 'start' => '2026-09-21', 'end' => '2026-09-21', 'allDay' => true, 'groups' => array( 'Eltern' ) ),
            array( 'id' => 'e2', 'title' => $title . '-Intern', 'start' => '2026-09-22', 'end' => '2026-09-22', 'allDay' => true, 'groups' => array( 'Schulleitung' ) ),
            array( 'id' => 'e3', 'title' => $title . '-Wochenende', 'start' => '2026-09-26', 'end' => '2026-09-26', 'allDay' => true, 'groups' => array( 'Schulleitung' ) ),
        ),
    );
}

function get_current_user_id() { return 1; }
function wp_salt( $s = 'auth' ) { return 'synthetic-salt'; }
function wp_generate_password( $n ) { return substr( str_repeat( 'DemoKey9', 8 ), 0, $n ); }
function wp_nonce_field() {}
function wp_get_current_user() { return (object) array( 'display_name' => 'Demo Admin' ); }
function date_i18n( $f, $t ) { return gmdate( $f, $t ); }
function sanitize_file_name( $s ) { return $s; }

$GLOBALS['wpdb'] = new class() {
    public $prefix = 'wp_';
    public $options = 'wp_options';
    public $last_error = '';
    public $insert_id = 1;
    public $rows = array();
    public $queries = array();
    public $columns = true;
    public $on_db_version = null;
    public function prepare( $q, ...$a ) { return array( $q, $a ); }
    public function get_row( $p ) { return is_array( $p ) && false !== strpos( $p[0], 'curriculr_docs' ) ? ( $this->rows[ $p[1][0] ] ?? null ) : null; }
    public function get_var( $p ) { if ( $this->on_db_version && is_array( $p ) && 'gsh_tp_curriculr_db_version' === ( $p[1][0] ?? '' ) ) { return (string) $this->on_db_version; } return is_array( $p ) && false !== strpos( $p[0], 'option_value' ) ? ( $GLOBALS['_wp_options'][ $p[1][0] ] ?? null ) : '0'; }
    public function get_results( $q ) {
        if ( is_string( $q ) && 0 === strpos( $q, 'SHOW COLUMNS' ) ) { return $this->columns ? array( array( 'Field' => 'public_version' ) ) : array(); }
        return array_values( $this->rows );
    }
    public function get_charset_collate() { return ''; }
    public function insert( $t, $d ) { if ( false === strpos( $t, 'revisions' ) ) { $this->rows[ $d['schoolyear'] ] = $d + array( 'public_json' => null, 'public_version' => '0', 'public_at' => null ); } return 1; }
    public function update( $t, $d, $w ) {
        $sj = $w['schoolyear'];
        foreach ( $w as $k => $v ) { if ( ! isset( $this->rows[ $sj ] ) || (string) $this->rows[ $sj ][ $k ] !== (string) $v ) { return 0; } }
        $this->rows[ $sj ] = array_merge( $this->rows[ $sj ], $d );
        return 1;
    }
    public function delete( $t, $w ) { unset( $GLOBALS['_wp_options'][ $w['option_name'] ?? '' ] ); return 1; }
    public function query( $q ) {
        $sql = is_array( $q ) ? $q[0] : $q;
        $this->queries[] = $sql;
        if ( 0 === strpos( $sql, 'INSERT IGNORE' ) ) {
            if ( isset( $GLOBALS['_wp_options'][ $q[1][0] ] ) ) { return 0; }
            $GLOBALS['_wp_options'][ $q[1][0] ] = $q[1][1];
        }
        if ( 0 === strpos( ltrim( $sql ), 'UPDATE' ) && false !== strpos( $sql, 'public_json = json' ) ) {
            if ( $GLOBALS['demo_abort'] ?? false ) { $GLOBALS['demo_abort'] = false; $this->copy( $sql ); throw new RuntimeException( 'aborted' ); }
            $this->copy( $sql );
        }
        return 1;
    }
    private function copy( $sql ) {
        {
            foreach ( $this->rows as $sj => $r ) {
                if ( false !== strpos( $sql, 'public_version = 0' ) ? empty( $r['public_version'] ) : (int) ( $r['public_version'] ?? 0 ) !== (int) $r['version'] ) { $this->rows[ $sj ] = array_merge( $r, array( 'public_json' => $r['json'], 'public_version' => $r['version'], 'public_at' => $r['updated_at'] ) ); }
            }
        }
        return 1;
    }
};

require __DIR__ . '/../../plugin/gsh-terminplan.php';

// Child process: the feed handlers print and exit.
if ( isset( $argv[1] ) ) {
    $GLOBALS['_wp_options']['gsh_tp_curriculr_db_version'] = 5;
    $GLOBALS['wpdb']->rows['sj_a'] = json_decode( base64_decode( $argv[2] ), true );
    $req = array( 'sj' => 'sj_a', 'token' => $GLOBALS['wpdb']->rows['sj_a']['feed_token'], 'group' => 'Eltern' );
    if ( 'group' === $argv[1] ) { $req['token'] = curriculr_tp_group_feed_key( $req['token'], 'Eltern' ); }
    $r = 'group' === $argv[1] ? gsh_tp_curriculr_rest_feed_group( $req ) : gsh_tp_curriculr_rest_feed( $req );
    echo 'STATUS ' . $r->status;
    exit;
}
function demo_feed( $mode ) {
    return (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' ' . $mode . ' ' . escapeshellarg( base64_encode( json_encode( $GLOBALS['wpdb']->rows['sj_a'] ) ) ) );
}
class Demo_Request implements ArrayAccess {
    private $body;
    public function __construct( $body ) { $this->body = $body; }
    public function get_json_params() { return $this->body; }
    public function offsetExists( $o ): bool { return 'sj' === $o; }
    public function offsetGet( $o ): mixed { return 'sj' === $o ? 'sj_a' : null; }
    public function offsetSet( $o, $v ): void {}
    public function offsetUnset( $o ): void {}
}
function demo_plan( $title ) {
    $doc = demo_doc( $title );
    $doc['schoolyear'] = array( 'label' => '2026/27', 'firstSchoolDay' => '2026-08-31', 'lastSchoolDay' => '2027-07-16', 'holidays' => array(), 'quarterBoundaries' => array( '2026-11-13', '2027-01-29', '2027-04-16' ) );
    $doc['categories'] = array( array( 'id' => 'c1', 'slug' => 'c1', 'label' => $title . '-Kategorie', 'color' => '#0E9F6E', 'keywords' => array() ) );
    return $doc;
}
function demo_send( $title, $stage ) {
    $base = (int) ( $GLOBALS['wpdb']->rows['sj_a']['version'] ?? 0 );
    return gsh_tp_curriculr_rest_put( new Demo_Request( array( 'doc' => demo_plan( $title ), 'baseVersion' => $base, 'stage' => $stage ) ) );
}
function demo_has( $html, $needle ) { return false !== strpos( $html, $needle ); }
/** Everything a visitor can get: three views and both feeds. */
function demo_public() {
    return gsh_tp_shortcode( array() ) . gsh_tp_upcoming_shortcode( array( 'abo' => 'ja' ) ) . gsh_tp_month_shortcode( array() ) . demo_feed( 'full' ) . demo_feed( 'group' );
}
function demo_preview() {
    $GLOBALS['is_admin'] = true;
    $html = gsh_tp_shortcode( array( 'schuljahr' => 'entwurf' ) );
    $GLOBALS['is_admin'] = false;
    return $html;
}
$_GET = array();
$GLOBALS['_wp_options']['gsh_tp_curriculr_db_version'] = 5;
$GLOBALS['_wp_options']['gsh_tp_categories'] = array( array( 'id' => 'c1', 'slug' => 'c1', 'label' => 'Alt', 'color' => '#0E9F6E', 'keywords' => array() ) );

/* ---------- A new, active year without a published plan ---------- */
demo_send( 'Erstentwurf', 'entwurf' );
$years = gsh_tp_get_schoolyears();
$years[0]['is_active'] = true;
$years[0]['calendars'][0]['is_draft'] = false;
gsh_tp_save_schoolyears( $years );
gsh_assert_true( ! demo_has( demo_public(), 'Erstentwurf' ), 'draft of an active year is not public' );
foreach ( array( 'full', 'group' ) as $mode ) {
    $feed = demo_feed( $mode );
    // Calendar apps keep old events on an error, so an empty calendar is needed.
    gsh_assert_true( demo_has( $feed, 'BEGIN:VCALENDAR' ) && ! demo_has( $feed, 'BEGIN:VEVENT' ), $mode . ' feed without a published plan is an empty calendar' );
}
gsh_assert_true( demo_has( gsh_tp_shortcode( array() ), 'noch kein Terminplan veröffentlicht' ), 'page says that nothing is published yet' );
gsh_assert_true( demo_has( demo_preview(), 'Erstentwurf-Intern' ), 'preview shows the draft' );

/* ---------- Publish, then continue with drafts ---------- */
$res = demo_send( 'Freigabe', 'oeffentlich' );
gsh_assert_eq( $res->data['publicVersion'], 2, 'PUT names the published version' );
$public = demo_public();
gsh_assert_true( demo_has( $public, 'Freigabe-Intern' ) && ! demo_has( $public, 'STATUS 404' ), 'published plan is public' );
gsh_assert_eq( get_option( 'gsh_tp_categories' )[0]['label'], 'Freigabe-Kategorie', 'published categories are taken over' );

foreach ( array( 'entwurf' => 'Neuentwurf', 'genehmigt' => 'Internstand' ) as $stage => $title ) {
    $res    = demo_send( $title, $stage );
    $public = demo_public();
    gsh_assert_true( demo_has( $public, 'Freigabe-Intern' ) && ! demo_has( $public, $title ), $stage . ': public views keep the published plan' );
    gsh_assert_eq( $res->data['stage'], $stage, $stage . ': stage is stored' );
    gsh_assert_eq( $res->data['publicVersion'], 2, $stage . ': published version is unchanged' );
    gsh_assert_eq( get_option( 'gsh_tp_categories' )[0]['label'], 'Freigabe-Kategorie', $stage . ': categories of the website are unchanged' );
    $preview = demo_preview();
    gsh_assert_true( demo_has( $preview, $title . '-Intern' ) && ! demo_has( $preview, 'Freigabe-Intern' ), $stage . ': preview shows the latest plan' );
    gsh_assert_true( demo_has( $preview, $title . '-Anmerkung' ) && demo_has( $preview, $title . '-Kategorie' ), $stage . ': preview uses notes and categories of the draft' );
    gsh_assert_true( ! demo_has( $preview, 'data-feed-url="' ), $stage . ': preview offers no subscription' );
    gsh_assert_true( ! demo_has( gsh_tp_shortcode( array() ), $title ), $stage . ': preview leaves nothing behind for the public view' );
}
gsh_assert_true( ! demo_has( gsh_tp_shortcode( array( 'schuljahr' => 'entwurf' ) ), 'Internstand' ), 'preview needs permission' );
$get = gsh_tp_curriculr_rest_get( new Demo_Request( array() ) );
gsh_assert_true( demo_has( json_encode( $get->data['doc'] ), 'Internstand' ) && 2 === $get->data['publicVersion'], 'planner gets the latest plan and the published version' );

demo_send( 'Zweitfreigabe', 'oeffentlich' );
gsh_assert_true( demo_has( demo_public(), 'Zweitfreigabe-Intern' ), 'next publication replaces the public plan' );
gsh_assert_true( demo_has( demo_preview(), 'keinen unveröffentlichten Entwurf' ), 'nothing to preview after publication' );

/* ---------- Withdraw in the backend ---------- */
// The own feed entered by hand as an external address, in another year.
$years   = gsh_tp_get_schoolyears();
$years[] = array( 'key' => 'sj_x', 'label' => 'X', 'is_active' => false, 'shared' => $years[0]['shared'], 'calendars' => array( array( 'group' => null, 'label' => 'X', 'ical_url' => gsh_tp_curriculr_feed_url( 'sj_a', $GLOBALS['wpdb']->rows['sj_a']['feed_token'] ), 'is_draft' => false, 'managed' => false, 'orphaned' => false, 'source' => 'extern' ) ) );
$years[] = array( 'key' => 'sj_y', 'label' => 'Y', 'is_active' => false, 'shared' => array(), 'calendars' => array( array( 'group' => 'Alt', 'label' => 'Alt', 'ical_url' => '', 'is_draft' => true, 'orphaned' => true, 'source' => 'planner' ) ) );
gsh_tp_save_schoolyears( $years );
update_option( gsh_tp_ck( 'gsh_tp_ical_', 'sj_x' ), gsh_tp_curriculr_build_ics( demo_plan( 'Zweitfreigabe' ) ) );
gsh_assert_eq( curriculr_tp_preview_ids(), array(), 'preview does not offer orphaned calendars' );
$withdraw = static function ( $post, $admin ) {
    $_POST = $post;
    $GLOBALS['is_admin'] = $admin;
    ob_start(); curriculr_tp_handle_withdraw(); ob_end_clean();
    $GLOBALS['is_admin'] = false;
    return (int) $GLOBALS['wpdb']->rows['sj_a']['public_version'];
};
$post = array( 'curriculr_tp_withdraw_sj' => 'sj_a', 'curriculr_tp_withdraw_n' => 'nonce:curriculr_tp_withdraw_sj_a', 'curriculr_tp_withdraw_version' => '5', 'curriculr_tp_withdraw_confirm' => '1' );
gsh_assert_eq( $withdraw( $post, false ), 5, 'withdrawal needs permission' );
gsh_assert_eq( $withdraw( array_merge( $post, array( 'curriculr_tp_withdraw_n' => 'x' ) ), true ), 5, 'withdrawal needs a nonce' );
gsh_assert_eq( $withdraw( array_diff_key( $post, array( 'curriculr_tp_withdraw_confirm' => 1 ) ), true ), 5, 'withdrawal needs confirmation' );
gsh_assert_eq( $withdraw( array_merge( $post, array( 'curriculr_tp_withdraw_version' => '2' ) ), true ), 5, 'outdated form changes nothing' );
gsh_assert_eq( $withdraw( $post, true ), 0, 'confirmed withdrawal' );
gsh_assert_true( ! demo_has( demo_public() . gsh_tp_shortcode( array( 'schuljahr' => 'sj_x' ) ), 'Zweitfreigabe' ), 'withdrawn plan is no longer public' );
gsh_assert_true( demo_has( $GLOBALS['wpdb']->rows['sj_a']['json'], 'Zweitfreigabe' ), 'plan itself is kept' );
gsh_assert_eq( gsh_tp_curriculr_rest_put( new Demo_Request( array( 'doc' => demo_plan( 'Zweitfreigabe' ), 'baseVersion' => 5, 'stage' => 'oeffentlich' ) ) )->status, 409, 'an open planner does not republish unnoticed' );
gsh_assert_true( ! demo_has( json_encode( $GLOBALS['_wp_options'] ), 'Zweitfreigabe-Intern' ), 'no cached copy of the withdrawn plan is left' );

/* ---------- Update from the previous version ---------- */
$GLOBALS['wpdb']->rows = array();
foreach ( array( 'sj_a' => 'oeffentlich', 'sj_b' => 'entwurf' ) as $sj => $stage ) {
    $GLOBALS['wpdb']->rows[ $sj ] = array( 'schoolyear' => $sj, 'json' => json_encode( demo_plan( 'Bestand' ) ), 'version' => '7', 'stage' => $stage, 'feed_token' => 'DemoKey', 'updated_at' => '2026-09-01 08:00:00' );
}
$GLOBALS['_wp_options']['gsh_tp_curriculr_db_version'] = 4;
gsh_assert_true( is_array( curriculr_tp_public_doc( $GLOBALS['wpdb']->rows['sj_b'] ) ), 'before the update step the stored plan stays visible' );
function dbDelta() {}
$GLOBALS['wpdb']->columns = false;
curriculr_tp_ensure_schema();
gsh_assert_eq( get_option( 'gsh_tp_curriculr_db_version' ), 4, 'failed table change is not marked as done' );
$GLOBALS['wpdb']->columns = true;
unset( $GLOBALS['_wp_options']['gsh_tp_schema_lock'] );
curriculr_tp_ensure_schema();
gsh_assert_eq( get_option( 'gsh_tp_curriculr_db_version' ), 5, 'update step finished' );
foreach ( array( 'sj_a', 'sj_b' ) as $sj ) {
    gsh_assert_true( is_array( curriculr_tp_public_doc( $GLOBALS['wpdb']->rows[ $sj ] ) ), $sj . ': existing plan stays public' );
}
gsh_assert_eq( get_option( 'gsh_tp_publish_notice' ), array( 'sj_b' ), 'notice names plans that were not marked as public' );
$count = count( $GLOBALS['wpdb']->queries );
curriculr_tp_ensure_schema();
gsh_assert_eq( count( $GLOBALS['wpdb']->queries ), $count, 'update step runs once' );

// Calendars from another source are not affected.
gsh_assert_eq( curriculr_tp_is_unpublished( array( 'id' => 'x', 'sj_key' => 'sj_c', 'ical_url' => 'https://iserv.example.test/a.ics', 'source' => 'extern' ) ), false, 'IServ calendar needs no published plan' );

// Step aborted after copying, new publication, then repeated: the newest plan stays public.
$GLOBALS['_wp_options']['gsh_tp_curriculr_db_version'] = 4;
$GLOBALS['demo_abort'] = true;
try { curriculr_tp_ensure_schema(); } catch ( RuntimeException $e ) { unset( $GLOBALS['_wp_options']['gsh_tp_schema_lock'] ); }
$GLOBALS['wpdb']->rows['sj_a']['json']    = json_encode( demo_plan( 'Zwischenstand' ) );
$GLOBALS['wpdb']->rows['sj_a']['version'] = '8';
curriculr_tp_ensure_schema();
gsh_assert_true( demo_has( json_encode( curriculr_tp_public_doc( $GLOBALS['wpdb']->rows['sj_a'] ) ), 'Zwischenstand' ), 'repeated step keeps the newest visible plan' );

// Request started before the step and writes after it.
$GLOBALS['wpdb']->on_db_version = 5;
$GLOBALS['_wp_options']['gsh_tp_curriculr_db_version'] = 4;
gsh_assert_eq( curriculr_tp_public_columns( array( 'stage' => 'oeffentlich', 'json' => '{}', 'version' => 9, 'updated_at' => 'x' ) )['public_version'] ?? null, 9, 'publication during the step is not lost' );
$GLOBALS['wpdb']->on_db_version = null;
$GLOBALS['_wp_options']['gsh_tp_curriculr_db_version'] = 4;
$GLOBALS['is_admin'] = true;
$GLOBALS['_wp_options']['gsh_tp_schema_lock'] = '1';
ob_start(); curriculr_tp_publish_notice(); $notice = ob_get_clean();
gsh_assert_true( demo_has( $notice, 'Datenbank' ), 'a failing update step is reported' );
$GLOBALS['is_admin'] = false;
$GLOBALS['_wp_options']['gsh_tp_curriculr_db_version'] = 5;

// Mapped profile from before 4.24.0: a draft leaves its IServ address alone; its plan can be found.
$iserv = 'https://iserv.example.test/a.ics';
$GLOBALS['_wp_options']['gsh_tp_schoolyears'] = array();
$GLOBALS['_wp_options']['gsh_tp_profiles']    = array( array( 'id' => 'p1', 'label' => 'P', 'ical_url' => $iserv, 'is_active' => true, 'is_draft' => false ) );
$GLOBALS['_wp_options']['gsh_tp_curriculr_profile_map'] = array( 'sj_a' => array( array( 'profileId' => 'p1', 'group' => null ) ) );
$GLOBALS['wpdb']->rows['sj_a'] = array_merge( $GLOBALS['wpdb']->rows['sj_a'], array( 'public_json' => null, 'public_version' => 0 ) );
gsh_tp_curriculr_after_put_legacy( 'sj_a', 'DemoKey' );
gsh_assert_eq( get_option( 'gsh_tp_profiles' )[0]['ical_url'], $iserv, 'draft leaves the IServ address of a mapped profile alone' );
$GLOBALS['_wp_options']['gsh_tp_schoolyears'] = array( array( 'key' => 'p1', 'label' => 'P', 'is_active' => true, 'shared' => array(), 'calendars' => array( array( 'group' => null, 'label' => 'P', 'ical_url' => gsh_tp_curriculr_feed_url( 'sj_a', 'DemoKey' ), 'is_draft' => false, 'source' => 'planner' ) ) ) );
gsh_assert_eq( curriculr_tp_preview_ids(), array( 'p1' ), 'preview finds the plan of a mapped profile' );
$GLOBALS['wpdb']->rows['sj_a']['public_json']    = '{"events":[]}';
$GLOBALS['wpdb']->rows['sj_a']['public_version'] = 3;
ob_start(); curriculr_tp_render_other_plans(); $other = ob_get_clean();
gsh_assert_true( demo_has( $other, 'curriculr_tp_withdraw_sj' ) && demo_has( $other, 'sj_a' ), 'plan without a school year entry can be withdrawn' );

// Another website's feed with the same plan key is not the local plan.
$GLOBALS['wpdb']->rows['sj_a']['public_json']    = null;
$GLOBALS['wpdb']->rows['sj_a']['public_version'] = 0;
$foreign = array( 'id' => 'p1', 'sj_key' => 'p1', 'group' => null, 'ical_url' => 'https://andere-schule.test/wp-json/curriculr/v1/feed/sj_a/Fremd.ics', 'source' => 'planner' );
gsh_assert_eq( curriculr_tp_is_unpublished( $foreign ), false, 'feed of another website stays visible' );
gsh_assert_eq( curriculr_tp_profile_schoolyear( $foreign ), 'p1', 'feed of another website is not matched with a local plan' );
gsh_assert_eq( curriculr_tp_profile_schoolyear( array_merge( $foreign, array( 'sj_key' => 'sj_a', 'ical_url' => 'https://alte-adresse.test/wp-json/curriculr/v1/feed/sj_a/K.ics' ) ) ), 'sj_a', 'own year under an old domain is still found' );

// No refresh while nothing is published: it would cache an empty calendar and report changes.
$GLOBALS['fetched'] = 0;
function wp_remote_get() { $GLOBALS['fetched']++; return array(); }
function is_wp_error() { return true; }
gsh_assert_eq( gsh_tp_do_refresh( 'p1' ), false, 'no refresh without a published plan' );
gsh_assert_eq( $GLOBALS['fetched'], 0, 'feed is not requested' );

// Own group feed entered as an external address: the preview keeps the group.
$GLOBALS['wpdb']->rows['sj_a']['json'] = json_encode( demo_plan( 'Gruppenentwurf' ) );
$years = gsh_tp_get_schoolyears();
$years[0]['calendars'][0]['source']   = 'extern';
$years[0]['calendars'][0]['ical_url'] = gsh_tp_curriculr_feed_url_group( 'sj_a', 'DemoKey', 'Eltern' );
gsh_tp_save_schoolyears( $years );
$html = demo_preview();
gsh_assert_true( demo_has( $html, 'Gruppenentwurf-Eltern' ) && ! demo_has( $html, 'Gruppenentwurf-Intern' ), 'preview of a group feed shows only this group' );

// A draft written by a request that started before the step stays out of the public state.
$GLOBALS['_wp_options']['gsh_tp_curriculr_db_version'] = 4;
$GLOBALS['wpdb']->on_db_version = 5;
function wp_cache_delete() { $GLOBALS['_wp_options']['gsh_tp_curriculr_db_version'] = $GLOBALS['wpdb']->on_db_version; }
demo_send( 'Spaetentwurf', 'entwurf' );
gsh_assert_eq( curriculr_tp_public_doc( $GLOBALS['wpdb']->rows['sj_a'] ), null, 'draft sent during the step is not public' );

gsh_test_done();
