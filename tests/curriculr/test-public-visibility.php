<?php
// Public views: visitors only see active or explicitly released school years. Synthetic data only.
require __DIR__ . '/assert.php';

define( 'ABSPATH', __DIR__ . '/' );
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
$GLOBALS['wpdb'] = new class() {
    public $prefix = 'wp_';
    public function prepare( $q, ...$a ) { return $a[0] ?? $q; }
    public function get_results() { return array(); }
    public function get_row( $sj ) {
        $titles = array( 'sj_aktiv' => 'Aktivplan', 'sj_neu' => 'Neuplan' );
        return isset( $titles[ $sj ] ) ? array( 'schoolyear' => $sj, 'json' => json_encode( demo_doc( $titles[ $sj ] ) ), 'version' => 1, 'stage' => 'entwurf', 'feed_token' => 'DemoKey' ) : null;
    }
};

require __DIR__ . '/../../plugin/gsh-terminplan.php';

function demo_cal( $group ) {
    return array( 'group' => $group, 'label' => $group ?? 'Alle', 'ical_url' => '', 'is_draft' => false, 'managed' => true, 'orphaned' => false, 'source' => 'planner' );
}
function demo_setup( $years ) {
    $GLOBALS['_wp_options'] = array( 'gsh_tp_categories' => array( array( 'id' => 'x', 'slug' => 'x', 'label' => 'X', 'color' => '#0E9F6E', 'keywords' => array() ) ) );
    $_GET = array();
    $out  = array();
    foreach ( $years as $key => $active ) {
        $out[] = array( 'key' => $key, 'label' => $key, 'is_active' => $active,
            'shared' => array( 'quartal_grenzen' => "2026-08-24|2026-10-30\n2026-11-02|2027-01-29\n2027-02-01|2027-04-30\n2027-05-03|2027-07-16", 'schuljahr_start' => '2026-08-24', 'cache_duration' => 3600 ),
            'calendars' => array( demo_cal( null ), demo_cal( 'Eltern' ) ) );
        $doc = demo_doc( 'sj_neu' === $key ? 'Neuplan' : 'Aktivplan' );
        update_option( gsh_tp_ck( 'gsh_tp_ical_', $key ), gsh_tp_curriculr_build_ics( $doc ) );
        update_option( gsh_tp_ck( 'gsh_tp_ical_', $key . '__eltern' ), gsh_tp_curriculr_build_ics( $doc, 'Eltern' ) );
    }
    gsh_tp_save_schoolyears( $out );
}
function demo_has( $html, $needle ) { return false !== strpos( $html, $needle ); }

// Control: the active year stays visible, with and without ?sj=.
demo_setup( array( 'sj_aktiv' => true, 'sj_neu' => false ) );
gsh_assert_true( demo_has( gsh_tp_shortcode( array() ), 'Aktivplan-Intern' ), 'active year is shown' );
$_GET['sj'] = 'sj_aktiv';
gsh_assert_true( demo_has( gsh_tp_shortcode( array() ), 'Aktivplan-Intern' ), 'active year is shown via sj' );

// Visitors must not reach anything else through the URL parameter.
$_GET['sj'] = 'gibt_es_nicht';
$not_found  = gsh_tp_shortcode( array() );
$_GET['sj'] = 'sj_neu';
$hidden     = gsh_tp_shortcode( array() );
gsh_assert_true( ! demo_has( $hidden, 'Neuplan' ), 'inactive year is not shown via sj' );
gsh_assert_true( $hidden === $not_found, 'inactive year gives the same message as an unknown one' );
$_GET['sj'] = 'sj_neu__eltern';
gsh_assert_true( gsh_tp_shortcode( array() ) === $not_found, 'group calendar of an inactive year is not shown via sj' );
$_GET['sj'] = 'sj_aktiv__eltern';
gsh_assert_true( gsh_tp_shortcode( array() ) === $not_found, 'unreleased group calendar of the active year is not shown via sj' );

// Pages that name a year in the shortcode stay visible.
$_GET = array();
gsh_assert_true( demo_has( gsh_tp_shortcode( array( 'schuljahr' => 'sj_neu' ) ), 'Neuplan-Intern' ), 'existing page naming a year keeps working' );

// A page for one group must not show events of other groups.
$group_page = gsh_tp_shortcode( array( 'schuljahr' => 'sj_aktiv__eltern' ) );
gsh_assert_true( demo_has( $group_page, 'Aktivplan-Eltern' ), 'group page shows its own events' );
gsh_assert_true( ! demo_has( $group_page, 'Aktivplan-Wochenende' ), 'group page shows no weekend events of other groups' );
$group_list = gsh_tp_upcoming_shortcode( array( 'schuljahr' => 'sj_aktiv__eltern' ) );
gsh_assert_true( ! demo_has( $group_list, 'Aktivplan-Intern' ), '[gsh_termine] with a group calendar shows no other groups' );
$group_month = gsh_tp_month_shortcode( array( 'schuljahr' => 'sj_aktiv__eltern' ) );
gsh_assert_true( ! demo_has( $group_month, 'Aktivplan-Intern' ), '[gsh_monat] with a group calendar shows no other groups' );

// Newly created calendars are not public before release, not even as fallback.
demo_setup( array() );
gsh_tp_curriculr_provision_schoolyear( 'sj_neu', 'Neu', array( 'Eltern' ) );
foreach ( gsh_tp_get_schoolyears()[0]['calendars'] as $cal ) {
    gsh_assert_true( ! empty( $cal['is_draft'] ), 'new calendar starts unreleased: ' . ( $cal['group'] ?? 'main' ) );
}
update_option( gsh_tp_ck( 'gsh_tp_ical_', 'sj_neu' ), gsh_tp_curriculr_build_ics( demo_doc( 'Neuplan' ) ) );
$years = gsh_tp_get_schoolyears();
$years[0]['shared']['quartal_grenzen'] = "2026-08-24|2026-10-30\n2026-11-02|2027-01-29\n2027-02-01|2027-04-30\n2027-05-03|2027-07-16";
$years[0]['shared']['schuljahr_start'] = '2026-08-24';
gsh_tp_save_schoolyears( $years );
gsh_assert_true( ! demo_has( gsh_tp_shortcode( array() ), 'Neuplan' ), 'page without active year does not show a new plan' );
gsh_assert_true( ! demo_has( gsh_tp_upcoming_shortcode( array() ), 'Neuplan' ), '[gsh_termine] without active year does not show a new plan' );

// The draft preview prefers the new year over a single unreleased group.
gsh_assert_eq( curriculr_tp_draft_profile_id(), 'sj_neu', 'preview shows the whole draft year' );

// Activating a year releases its main calendar.
$act = static function ( $sj ) {
    $_POST = array( 'gsh_tp_asy_key' => $sj, 'gsh_tp_asy_n' => 'nonce:gsh_tp_activate_sy_' . $sj );
    ob_start(); gsh_tp_handle_activate_schoolyear(); ob_end_clean();
};
$act( 'gibt_es_nicht' );
gsh_assert_true( ! demo_has( gsh_tp_shortcode( array() ), 'Neuplan' ), 'unknown key activates nothing' );
$act( 'sj_neu' );
gsh_assert_true( demo_has( gsh_tp_shortcode( array() ), 'Neuplan-Intern' ), 'activated year is shown' );
gsh_assert_true( ! empty( gsh_tp_get_schoolyears()[0]['calendars'][1]['is_draft'] ), 'group calendar keeps its own status' );

// Release for the switcher.
demo_setup( array( 'sj_aktiv' => true, 'sj_neu' => false ) );
$toggle = static function ( $admin, $nonce, $state = '1' ) {
    $GLOBALS['is_admin'] = $admin;
    $_POST = array( 'curriculr_tp_switcher_sj' => 'sj_neu', 'curriculr_tp_switcher_n' => $nonce, 'curriculr_tp_set_switcher' => $state );
    ob_start(); curriculr_tp_handle_set_switcher(); ob_end_clean();
    $GLOBALS['is_admin'] = false;
    $_GET['sj'] = 'sj_neu';
    return demo_has( gsh_tp_shortcode( array() ), 'Neuplan-Intern' );
};
gsh_assert_eq( $toggle( false, 'nonce:curriculr_tp_switcher_sj_neu' ), false, 'release needs permission' );
gsh_assert_eq( $toggle( true, 'falsch' ), false, 'release needs a nonce' );
gsh_assert_eq( $toggle( true, 'nonce:curriculr_tp_switcher_sj_neu' ), true, 'released year is shown via sj' );
$_GET = array();
gsh_assert_true( demo_has( gsh_tp_shortcode( array() ), 'gtp-sj-switch' ), 'switcher offers the released year' );
gsh_assert_eq( $toggle( true, 'nonce:curriculr_tp_switcher_sj_neu' ), true, 'sending the form again changes nothing' );
gsh_assert_eq( $toggle( true, 'nonce:curriculr_tp_switcher_sj_neu', '0' ), false, 'withdrawn year is hidden again' );

// Administrators may still open every year.
$GLOBALS['is_admin'] = true;
gsh_assert_true( demo_has( gsh_tp_shortcode( array() ), 'Neuplan-Intern' ), 'administrator sees an unreleased year' );
$GLOBALS['is_admin'] = false;

// Update: without an active year the page that was visible stays visible, nothing else.
demo_setup( array( 'sj_aktiv' => false, 'sj_neu' => false ) );
curriculr_tp_migrate_visibility();
gsh_assert_true( demo_has( gsh_tp_shortcode( array() ), 'Aktivplan-Intern' ), 'existing page stays visible after the update' );
$_GET['sj'] = 'sj_neu';
gsh_assert_true( gsh_tp_shortcode( array() ) === $not_found, 'other year stays hidden after the update' );
$_GET = array();

// gruppe="0" is a group name, not "no group".
gsh_assert_true( ! demo_has( gsh_tp_upcoming_shortcode( array( 'schuljahr' => 'sj_aktiv', 'gruppe' => '0' ) ), 'Aktivplan-Intern' ), '[gsh_termine] group "0" is a filter' );
gsh_assert_true( ! demo_has( gsh_tp_month_shortcode( array( 'schuljahr' => 'sj_aktiv', 'gruppe' => '0' ) ), 'Aktivplan-Intern' ), '[gsh_monat] group "0" is a filter' );

// Group names that shorten to the same ID get separate calendars.
$collide = array( 'key' => 'sj_aktiv', 'label' => 'x', 'is_active' => true, 'shared' => array(), 'calendars' => array( demo_cal( null ), demo_cal( 'Jg. 1/2' ), demo_cal( 'Jg. 12' ) ) );
gsh_tp_save_schoolyears( array( $collide ) );
$ids = array_column( gsh_tp_get_profiles(), 'id' );
gsh_assert_eq( $ids[1], 'sj_aktiv__jg12', 'first calendar keeps its ID' );
gsh_assert_eq( count( array_unique( $ids ) ), 3, 'colliding names get separate IDs' );
$years = gsh_tp_get_schoolyears();
gsh_tp_curriculr_after_put_nested( $years, 0, 'sj_aktiv', 'DemoKey' );
gsh_assert_true( isset( $GLOBALS['_wp_options'][ gsh_tp_ck( 'gsh_tp_ical_', $ids[2] ) ] ), 'cache is written under the separate ID' );

// Flat installation: a new plan from the planner must not hide the existing page.
$GLOBALS['_wp_options'] = array( 'gsh_tp_profiles' => array( array( 'id' => 'alt', 'label' => 'Alt', 'ical_url' => 'https://iserv.example.test/a.ics', 'is_active' => true, 'is_draft' => false ) ) );
gsh_tp_curriculr_after_put( 'sj_neu', 'DemoKey' );
gsh_assert_eq( curriculr_tp_default_profile_id(), 'alt', 'existing page of a flat installation stays' );

// Calendar IDs: stable after deleting a colliding calendar, live calendars come first.
gsh_tp_save_schoolyears( array( $collide ) );
$GLOBALS['_wp_options']['gsh_tp_visibility_version'] = 0;
curriculr_tp_migrate_visibility();
$ids = array_column( gsh_tp_get_profiles(), 'id' );
gsh_assert_true( demo_has( $GLOBALS['_wp_options'][ gsh_tp_ck( 'gsh_tp_ical_', $ids[1] ) ] ?? '', 'BEGIN:VCALENDAR' ), 'shared cache is rebuilt from the stored plan' );
$_POST = array( 'gsh_tp_dc_sy' => 'sj_aktiv', 'gsh_tp_dc_cal' => 'Jg. 1/2', 'gsh_tp_dc_n' => 'nonce:gsh_tp_del_cal_sj_aktiv__jg12' );
ob_start(); gsh_tp_handle_delete_calendar(); ob_end_clean();
gsh_assert_eq( array_column( gsh_tp_get_profiles(), 'id' ), array( 'sj_aktiv', $ids[2] ), 'remaining calendar keeps its ID' );
$renamed = $collide;
$renamed['calendars'][1]['orphaned'] = true;
gsh_assert_eq( curriculr_tp_calendar_ids( $renamed )[2], 'sj_aktiv__jg12', 'live calendar has the plain ID, not the orphaned one' );

// A calendar without a source mark keeps its IServ address during the update.
$iserv   = 'https://iserv.example.test/public/calendar/demo.ics';
$unmarked = array( 'key' => 'sj_aktiv', 'label' => 'x', 'is_active' => true, 'shared' => array(), 'calendars' => array( array( 'group' => null, 'label' => 'Alle', 'ical_url' => $iserv ) ) );
gsh_tp_save_schoolyears( array( $unmarked ) );
curriculr_tp_update_feed_addresses( 'sj_aktiv', 'NeuKey' );
gsh_assert_eq( gsh_tp_get_schoolyears()[0]['calendars'][0]['ical_url'], $iserv, 'renewal keeps an IServ address without source mark' );
unset( $GLOBALS['_wp_options']['gsh_tp_source_migrated'] );
gsh_tp_curriculr_after_put( 'sj_aktiv', 'DemoKey' );
gsh_assert_eq( gsh_tp_get_schoolyears()[0]['calendars'][0]['ical_url'], $iserv, 'PUT keeps an IServ address without source mark' );

// A former profile that was mapped to one group stays limited to it.
$mapped = $unmarked;
$mapped['calendars'][0] = array_merge( demo_cal( null ), array( 'ical_url' => rest_url( 'curriculr/v1/feed/sj_aktiv/AltKey/Eltern.ics' ) ) );
gsh_tp_save_schoolyears( array( $mapped ) );
curriculr_tp_update_feed_addresses( 'sj_aktiv', 'DemoKey', 'AltKey' );
$group_address = gsh_tp_curriculr_feed_url_group( 'sj_aktiv', 'DemoKey', 'Eltern' );
gsh_assert_eq( gsh_tp_get_schoolyears()[0]['calendars'][0]['ical_url'], $group_address, 'renewal keeps the group of the address' );
gsh_tp_curriculr_after_put( 'sj_aktiv', 'DemoKey' );
gsh_assert_eq( gsh_tp_get_schoolyears()[0]['calendars'][0]['ical_url'], $group_address, 'PUT keeps the group of the address' );
gsh_assert_true( ! demo_has( $GLOBALS['_wp_options'][ gsh_tp_ck( 'gsh_tp_ical_', 'sj_aktiv' ) ], 'Aktivplan-Intern' ), 'its cache holds only this group' );
gsh_assert_true( ! demo_has( gsh_tp_upcoming_shortcode( array() ), 'Aktivplan-Intern' ), '[gsh_termine] is limited to this group too' );

gsh_test_done();
