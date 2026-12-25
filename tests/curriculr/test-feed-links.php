<?php
/**
 * Feed links: a group link must only ever open its own group feed.
 * Synthetic data only. The feed handlers end with exit, so requests run in a child process.
 */
define( 'GSH_TP_CURRICULR_TEST', true );
define( 'GSH_TP_VERSION', 'test' );
define( 'GSH_TP_CACHE_VERSION', 3 );
define( 'ARRAY_A', 'ARRAY_A' );
require __DIR__ . '/assert.php';

const DEMO_TOKEN = 'DemoFullKey0000000000000000000001';
$demo_doc = array(
    'meta'       => array( 'name' => 'Muster-Gesamtschule' ),
    'categories' => array(),
    'events'     => array(
        array( 'id' => 'demo-eltern', 'title' => 'Elternabend', 'allDay' => true, 'start' => '2026-09-21', 'end' => '2026-09-21', 'groups' => array( 'Eltern' ) ),
        array( 'id' => 'demo-intern', 'title' => 'Interne Runde', 'allDay' => true, 'start' => '2026-09-22', 'end' => '2026-09-22', 'groups' => array( 'Schulleitung' ), 'location' => 'Raum 1', 'notes' => 'Nur intern' ),
    ),
);
$GLOBALS['wpdb'] = new class( $demo_doc ) {
    public $prefix = 'wp_';
    public $options = 'wp_options';
    public $last_error = '';
    public $insert_id = 1;
    public $rows = array();
    public $on_read = null; // runs once after a read, simulates a parallel request
    public function __construct( $doc ) {
        foreach ( array( 'sj_2026_27' => DEMO_TOKEN, 'sj_ohne' => 'DemoNoGroups', 'sj_frueher' => 'DemoFormerGroups' ) as $sj => $token ) {
            $d = 'sj_2026_27' !== $sj ? array( 'events' => array() ) : $doc;
            $this->rows[ $sj ] = array( 'schoolyear' => $sj, 'json' => json_encode( $d ), 'version' => 1, 'stage' => 'oeffentlich', 'feed_token' => $token, 'updated_at' => '2026-08-01 08:00:00' );
        }
    }
    public function prepare( $q, ...$a ) { return 0 === strpos( $q, 'INSERT' ) || false !== strpos( $q, 'option_value' ) ? array( $q, $a ) : ( $a[0] ?? $q ); }
    public $rev_groups = array(); // years whose older revisions name a group
    public function get_var( $p ) { if ( is_string( $p ) ) { return in_array( $p, $this->rev_groups, true ) ? '1' : '0'; } return $GLOBALS['options'][ $p[1][0] ] ?? null; }
    public function get_row( $sj ) {
        $row = $this->rows[ $sj ] ?? null;
        if ( $this->on_read ) { $f = $this->on_read; $this->on_read = null; $f(); }
        return $row;
    }
    public function get_results() { return array_values( $this->rows ); }
    public function insert() { return 1; }
    public function query( $p ) {
        if ( ! is_array( $p ) ) { return 1; }
        if ( isset( $GLOBALS['options'][ $p[1][0] ] ) ) { return 0; }
        $GLOBALS['options'][ $p[1][0] ] = $p[1][1];
        return 1;
    }
    public function delete( $t, $w ) { unset( $GLOBALS['options'][ $w['option_name'] ] ); return 1; }
    public function update( $t, $data, $where ) {
        $sj = $where['schoolyear'];
        foreach ( $where as $k => $v ) { if ( (string) $this->rows[ $sj ][ $k ] !== (string) $v ) { return 0; } }
        $this->rows[ $sj ] = array_merge( $this->rows[ $sj ], $data );
        return 1;
    }
};
$GLOBALS['options'] = array();
$GLOBALS['schoolyears'] = array( array(
    'key' => 'sj_2026_27', 'label' => '2026/27', 'is_active' => true, 'shared' => array(),
    'calendars' => array(
        array( 'group' => null, 'label' => 'Alle', 'ical_url' => '', 'is_draft' => false, 'managed' => true, 'orphaned' => false, 'source' => 'planner' ),
        array( 'group' => 'Eltern', 'label' => 'Eltern', 'ical_url' => '', 'is_draft' => false, 'managed' => true, 'orphaned' => false, 'source' => 'planner' ),
    ),
) );
function get_option( $k, $d = false ) { return $GLOBALS['options'][ $k ] ?? $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['options'][ $k ] = $v; return true; }
function delete_option( $k ) { unset( $GLOBALS['options'][ $k ] ); return true; }
function wp_generate_password( $n ) { return substr( bin2hex( random_bytes( $n ) ), 0, $n ); }
function wp_json_encode( $v ) { return json_encode( $v ); }
function wp_unslash( $v ) { return is_string( $v ) ? stripslashes( $v ) : $v; }
function current_time() { return '2026-09-01 08:00:00'; }
function get_current_user_id() { return 1; }
function current_user_can() { return $GLOBALS['is_admin'] ?? false; }
function wp_verify_nonce( $n, $action ) { return $n === 'nonce:' . $action; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function gsh_tp_clear_page_cache() { $GLOBALS['cache_cleared'] = true; }
function get_transient( $k ) { return false; }
function set_transient( $k, $v, $t = 0 ) { return true; }
function delete_transient( $k ) { return true; }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $k ) ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_file_name( $s ) { return $s; }
function wp_salt( $s = 'auth' ) { return 'synthetic-salt'; }
function rest_url( $p ) { return 'https://wp.test/wp-json/' . $p; }
function gsh_tp_get_schoolyears() { return $GLOBALS['schoolyears']; }
function gsh_tp_save_schoolyears( $s ) {
    $GLOBALS['schoolyears'] = $s;
    if ( ! empty( $GLOBALS['on_save'] ) ) { $f = $GLOBALS['on_save']; $GLOBALS['on_save'] = null; $f(); }
}
function gsh_tp_calendar_id( $k, $g ) { return $g ? $k . '__' . sanitize_key( $g ) : $k; }
function gsh_tp_cal_is_extern( $c ) { return 'extern' === ( $c['source'] ?? 'planner' ); }
function gsh_tp_ck( $p, $id ) { return $p . $id . '_v3'; }
function add_action() {}
function add_filter() {}
function register_activation_hook() {}
function register_deactivation_hook() {}
class WP_REST_Response { public $data; public $status; public function __construct( $d, $s = 200 ) { $this->data = $d; $this->status = $s; } }
require __DIR__ . '/../../plugin/curriculr-auth.php';
require __DIR__ . '/../../plugin/curriculr-data-layer.php';

// Child process: resolve a URL path like the REST router and print the answer.
if ( isset( $argv[1] ) && 'request' === $argv[1] ) {
    $path = $argv[2];
    if ( preg_match( '#^/feed/([a-z0-9_\-]+)/([A-Za-z0-9]+)\.ics$#', $path, $m ) ) {
        $r = gsh_tp_curriculr_rest_feed( array( 'sj' => $m[1], 'token' => $m[2] ) );
    } elseif ( preg_match( '#^/feed/([a-z0-9_\-]+)/([A-Za-z0-9]+)/([^/]+)\.ics$#', $path, $m ) ) {
        $r = gsh_tp_curriculr_rest_feed_group( array( 'sj' => $m[1], 'token' => $m[2], 'group' => $m[3] ) );
    } else {
        $r = new WP_REST_Response( array( 'error' => 'no_route' ), 404 );
    }
    echo 'STATUS ' . $r->status;
    exit;
}
function demo_request( $path ) {
    return (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' request ' . escapeshellarg( $path ) );
}

$group_url = gsh_tp_curriculr_feed_url_group( 'sj_2026_27', DEMO_TOKEN, 'Eltern' );
gsh_assert_true( false === strpos( $group_url, DEMO_TOKEN ), 'group link does not carry the full-calendar key' );

$group_path = substr( $group_url, strpos( $group_url, '/feed/' ) );
$own        = demo_request( $group_path );
gsh_assert_contains( $own, 'demo-eltern', 'group link opens its own feed' );
gsh_assert_true( false === strpos( $own, 'demo-intern' ), 'group link shows no other events' );

$shortened = demo_request( preg_replace( '#/[^/]+\.ics$#', '.ics', $group_path ) );
gsh_assert_eq( $shortened, 'STATUS 404', 'shortened group link opens nothing' );
$swapped = demo_request( str_replace( 'Eltern', 'Schulleitung', $group_path ) );
gsh_assert_eq( $swapped, 'STATUS 404', 'group link with another group name opens nothing' );
$old = demo_request( '/feed/sj_2026_27/' . DEMO_TOKEN . '/Eltern.ics' );
gsh_assert_eq( $old, 'STATUS 404', 'group route does not accept the full-calendar key' );
gsh_assert_contains( demo_request( '/feed/sj_2026_27/' . DEMO_TOKEN . '.ics' ), 'demo-intern', 'full link still opens the full feed' );

gsh_tp_curriculr_after_put( 'sj_2026_27', DEMO_TOKEN );
gsh_assert_true( false === strpos( $GLOBALS['schoolyears'][0]['calendars'][1]['ical_url'], DEMO_TOKEN ), 'stored group address does not carry the full-calendar key' );

/* ---------- Renewal ---------- */
$other_site = 'https://andere.test/wp-json/curriculr/v1/feed/sj_2026_27/FremdKey.ics';
$iserv      = 'https://iserv.example.test/public/calendar/demo.ics';
$cals       = &$GLOBALS['schoolyears'][0]['calendars'];
$cals[]     = array( 'group' => 'Alt', 'label' => 'Alt', 'ical_url' => 'https://wp.test/wp-json/curriculr/v1/feed/sj_2026_27/' . DEMO_TOKEN . '/Alt.ics', 'orphaned' => true );
$cals[]     = array( 'group' => 'X1', 'label' => 'X1', 'ical_url' => gsh_tp_curriculr_feed_url( 'sj_2026_27', DEMO_TOKEN ), 'source' => 'extern' );
$cals[]     = array( 'group' => 'X2', 'label' => 'X2', 'ical_url' => $other_site, 'source' => 'extern' );
$cals[]     = array( 'group' => 'X3', 'label' => 'X3', 'ical_url' => $iserv, 'source' => 'extern' );
$cals[]     = array( 'group' => 'X4', 'label' => 'X4', 'ical_url' => 'https://alte-adresse.test/wp-json/curriculr/v1/feed/sj_2026_27/' . DEMO_TOKEN . '.ics', 'source' => 'extern' );
unset( $cals );
$GLOBALS['options']['gsh_tp_profiles'] = array( array( 'id' => 'p1', 'ical_url' => gsh_tp_curriculr_feed_url( 'sj_2026_27', DEMO_TOKEN ) ) );
$GLOBALS['options']['gsh_tp_curriculr_db_version'] = 4;
$GLOBALS['wpdb']->rev_groups = array( 'sj_frueher' );

// The lock keeps a second request out; a stale one is cleared.
$GLOBALS['options']['gsh_tp_feed_links_lock'] = (string) time();
curriculr_tp_migrate_feed_links();
gsh_assert_eq( $GLOBALS['wpdb']->rows['sj_2026_27']['feed_token'], DEMO_TOKEN, 'locked: no second renewal' );
$GLOBALS['options']['gsh_tp_feed_links_lock'] = (string) ( time() - 500 );
curriculr_tp_migrate_feed_links();
curriculr_tp_migrate_feed_links();

$new_token = $GLOBALS['wpdb']->rows['sj_2026_27']['feed_token'];
gsh_assert_true( DEMO_TOKEN !== $new_token && 32 === strlen( $new_token ), 'update renews a plan with groups' );
gsh_assert_eq( $GLOBALS['wpdb']->rows['sj_ohne']['feed_token'], 'DemoNoGroups', 'plan without groups keeps its links' );
gsh_assert_true( 'DemoFormerGroups' !== $GLOBALS['wpdb']->rows['sj_frueher']['feed_token'], 'plan that used groups earlier is renewed too' );
gsh_assert_eq( $GLOBALS['options']['gsh_tp_feed_links_notice'], array( 'sj_2026_27', 'sj_frueher' ), 'notice names the renewed years' );
gsh_assert_eq( $GLOBALS['options']['gsh_tp_feed_links_kept'] ?? null, array( 'sj_ohne' ), 'notice names the years that keep their links' );
gsh_assert_true( ! isset( $GLOBALS['options']['gsh_tp_feed_links_lock'] ), 'lock is released' );
curriculr_tp_migrate_feed_links();
gsh_assert_eq( $GLOBALS['wpdb']->rows['sj_2026_27']['feed_token'], $new_token, 'renewal after the update runs once' );
gsh_assert_true( ! empty( $GLOBALS['cache_cleared'] ), 'page cache is cleared' );

$urls = array_column( $GLOBALS['schoolyears'][0]['calendars'], 'ical_url' );
gsh_assert_eq( $urls[0], gsh_tp_curriculr_feed_url( 'sj_2026_27', $new_token ), 'main address renewed' );
gsh_assert_eq( $urls[1], gsh_tp_curriculr_feed_url_group( 'sj_2026_27', $new_token, 'Eltern' ), 'group address renewed' );
gsh_assert_eq( $urls[2], gsh_tp_curriculr_feed_url_group( 'sj_2026_27', $new_token, 'Alt' ), 'orphaned calendar renewed' );
gsh_assert_eq( $urls[3], gsh_tp_curriculr_feed_url( 'sj_2026_27', $new_token ), 'own feed entered by hand renewed' );
gsh_assert_eq( $urls[4], $other_site, 'feed of another website untouched' );
gsh_assert_eq( $urls[5], $iserv, 'IServ address untouched' );
gsh_assert_eq( $urls[6], gsh_tp_curriculr_feed_url( 'sj_2026_27', $new_token ), 'own feed under an old domain renewed' );
gsh_assert_eq( $GLOBALS['options']['gsh_tp_profiles'][0]['ical_url'], gsh_tp_curriculr_feed_url( 'sj_2026_27', $new_token ), 'flat profile renewed' );
gsh_assert_true( false === strpos( json_encode( array( $GLOBALS['options'], $GLOBALS['schoolyears'] ) ), DEMO_TOKEN ), 'old key is stored nowhere' );

// A PUT that read the row before a renewal must not bring the old key back.
$GLOBALS['wpdb']->on_read = static function () { curriculr_tp_renew_feed_key( 'sj_2026_27' ); };
$res     = gsh_tp_curriculr_repo_put( 'sj_2026_27', $demo_doc, 1 );
$current = $GLOBALS['wpdb']->rows['sj_2026_27']['feed_token'];
gsh_assert_true( 'ok' === $res['status'] && $current !== $new_token, 'parallel PUT keeps the renewed key' );
gsh_assert_eq( $res['feed_token'], $current, 'PUT answers with the renewed key' );
$GLOBALS['wpdb']->on_read = static function () { $GLOBALS['wpdb']->rows['sj_2026_27']['feed_token'] = 'DemoParallel'; };
gsh_tp_curriculr_after_put_nested( $GLOBALS['schoolyears'], 0, 'sj_2026_27', $current );
gsh_assert_eq( $GLOBALS['schoolyears'][0]['calendars'][0]['ical_url'], gsh_tp_curriculr_feed_url( 'sj_2026_27', 'DemoParallel' ), 'address follows a parallel renewal' );

// Two renewals overlap: the stored address must follow the key that won.
$GLOBALS['on_save'] = static function () { $GLOBALS['wpdb']->rows['sj_2026_27']['feed_token'] = 'DemoWinner'; };
curriculr_tp_renew_feed_key( 'sj_2026_27' );
gsh_assert_eq( $GLOBALS['schoolyears'][0]['calendars'][0]['ical_url'], gsh_tp_curriculr_feed_url( 'sj_2026_27', 'DemoWinner' ), 'address follows the winning renewal' );

// Saving one year must not write back an outdated address of another year.
$GLOBALS['schoolyears'][] = array( 'key' => 'sj_ohne', 'label' => 'Ohne', 'is_active' => false, 'shared' => array(), 'calendars' => array( array( 'group' => null, 'label' => 'Alle', 'ical_url' => '', 'managed' => true, 'source' => 'planner' ) ) );
$outdated = $GLOBALS['schoolyears'];
curriculr_tp_renew_feed_key( 'sj_2026_27' );
$current = $GLOBALS['wpdb']->rows['sj_2026_27']['feed_token'];
gsh_tp_curriculr_after_put_nested( $outdated, 1, 'sj_ohne', 'DemoNoGroups' );
gsh_assert_eq( $GLOBALS['schoolyears'][0]['calendars'][0]['ical_url'], gsh_tp_curriculr_feed_url( 'sj_2026_27', $current ), 'address of another year stays current' );
$GLOBALS['wpdb']->rows['sj_2026_27']['feed_token'] = 'DemoParallel';

// Backend action: permission, nonce and confirmation.
$submit = static function ( $post, $admin ) {
    $_POST = $post;
    $GLOBALS['is_admin'] = $admin;
    ob_start();
    curriculr_tp_handle_renew_links();
    ob_end_clean();
    return $GLOBALS['wpdb']->rows['sj_2026_27']['feed_token'];
};
$post = array( 'curriculr_tp_renew_sj' => 'sj_2026_27', 'curriculr_tp_renew_n' => 'nonce:curriculr_tp_renew_sj_2026_27', 'curriculr_tp_renew_confirm' => '1', 'curriculr_tp_renew_state' => curriculr_tp_feed_key_state( 'DemoParallel' ) );
gsh_assert_eq( $submit( $post, false ), 'DemoParallel', 'renewal needs permission' );
gsh_assert_eq( $submit( array_merge( $post, array( 'curriculr_tp_renew_n' => 'nonce:curriculr_tp_renew_sj_ohne' ) ), true ), 'DemoParallel', 'renewal needs the nonce of this year' );
gsh_assert_eq( $submit( array_diff_key( $post, array( 'curriculr_tp_renew_confirm' => 1 ) ), true ), 'DemoParallel', 'renewal needs confirmation' );
$renewed = $submit( $post, true );
gsh_assert_true( 'DemoParallel' !== $renewed, 'confirmed renewal replaces the key' );
gsh_assert_eq( $submit( $post, true ), $renewed, 'sending the form again does not renew again' );

/* ---------- Group names in the path ---------- */
foreach ( array( 'Ärzte Team', 'Jg. 5+6', 'EF/Q1' ) as $name ) {
    preg_match( '#/([A-Za-z0-9]+)/([^/]+)\.ics$#', gsh_tp_curriculr_feed_url_group( 'sj', 'K', $name ), $m );
    gsh_assert_eq( curriculr_tp_match_group_feed( 'K', $m[2], $m[1] ), $name, 'encoded path: ' . $name );
    gsh_assert_eq( curriculr_tp_match_group_feed( 'K', rawurldecode( $m[2] ), $m[1] ), $name, 'decoded path: ' . $name );
}
foreach ( array( "Team 'A'", 'Team "B"' ) as $name ) {
    gsh_assert_eq( curriculr_tp_match_group_feed( 'K', addslashes( $name ), curriculr_tp_group_feed_key( 'K', $name ) ), $name, 'path with added slashes: ' . $name );
}
// Real route pattern: a decoded slash in the group name must still match.
$GLOBALS['routes'] = array();
function register_rest_route( $ns, $route ) { $GLOBALS['routes'][] = $route; }
gsh_tp_curriculr_register_rest();
$hits = array_filter( $GLOBALS['routes'], static function ( $r ) { return preg_match( '@^' . $r . '$@i', '/feed/sj/abc123/EF/Q1.ics' ); } );
gsh_assert_eq( count( $hits ), 1, 'group name with a slash reaches the group route' );

// A group feed names only its own group.
$shared = array( 'events' => array( array( 'id' => 's1', 'title' => 'Gemeinsam', 'allDay' => true, 'start' => '2026-09-21', 'end' => '2026-09-21', 'groups' => array( 'Eltern', 'Krisenteam' ) ) ) );
gsh_assert_true( false === strpos( gsh_tp_curriculr_build_ics( $shared, 'eltern' ), 'Krisenteam' ), 'group feed does not name other groups' );
gsh_assert_contains( gsh_tp_curriculr_build_ics( $shared, 'eltern' ), 'X-GSH-GROUPS:Eltern', 'group feed names its own group' );
gsh_assert_contains( gsh_tp_curriculr_build_ics( $shared ), 'Krisenteam', 'full feed names all groups' );
gsh_assert_eq( curriculr_tp_match_group_feed( '', 'Eltern', '' ), '', 'empty keys never match' );
gsh_assert_eq( curriculr_tp_group_feed_key( 'K', ' eltern ' ), curriculr_tp_group_feed_key( 'K', 'Eltern' ), 'spelling of the group does not matter' );

// Unknown is not "no groups"; skipped years are reported even if nothing was renewed.
$GLOBALS['wpdb']->last_error = 'demo error';
gsh_assert_eq( curriculr_tp_plan_uses_groups( 'sj_x', array( 'events' => array() ) ), true, 'failed lookup counts as "uses groups"' );
$GLOBALS['wpdb']->last_error = '';
function admin_url( $p = '' ) { return 'https://wp.test/wp-admin/' . $p; }
function esc_url( $u ) { return $u; }
function esc_attr( $s ) { return esc_html( $s ); }
function wp_nonce_field() {}
$GLOBALS['is_admin'] = true;
$GLOBALS['options']['gsh_tp_feed_links_notice'] = array();
$GLOBALS['options']['gsh_tp_feed_links_kept']   = array( 'sj_kept' );
ob_start(); curriculr_tp_feed_links_notice(); $notice = ob_get_clean();
gsh_assert_contains( $notice, 'sj_kept', 'notice lists years that keep their links' );
gsh_assert_true( false === strpos( $notice, 'wurden erneuert' ), 'notice does not claim a renewal' );

gsh_test_done();
