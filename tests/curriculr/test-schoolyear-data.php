<?php
/** School year data in the PUT envelope: real dates and a plausible period. */
define( 'GSH_TP_CURRICULR_TEST', true );
require __DIR__ . '/assert.php';
require __DIR__ . '/../../plugin/curriculr-data-layer.php';

$valid = array(
    'id' => 'demo', 'label' => '2026/27', 'firstSchoolDay' => '2026-08-31', 'firstTeachingDay' => '2026-09-02', 'lastSchoolDay' => '2027-07-16',
    'holidays' => array( array( 'id' => 'h1', 'label' => 'Herbstferien', 'start' => '2026-10-17', 'end' => '2026-10-31' ) ),
    'quarterBoundaries' => array( '2026-11-13', '2027-01-29', '2027-04-16' ),
);
$errors = static function ( $sy ) {
    return gsh_tp_curriculr_validate_envelope( array( 'doc' => array( 'events' => array(), 'schoolyear' => $sy ), 'baseVersion' => 0 ) )['errors'];
};
gsh_assert_eq( $errors( $valid ), array(), 'valid school year' );
gsh_assert_eq( $errors( array( 'holidays' => array() ) ), array(), 'older documents without dates stay valid' );
gsh_assert_eq( $errors( 'text' ), array( 'schoolyear_invalid' ), 'school year must be an object' );
foreach ( array(
    array( 'firstSchoolDay', '2026-02-30', 'schoolyear_firstSchoolDay_invalid' ),
    array( 'firstSchoolDay', '', 'schoolyear_firstSchoolDay_invalid' ),
    array( 'firstTeachingDay', null, 'schoolyear_firstTeachingDay_invalid' ),
    array( 'lastSchoolDay', "2027-07-16\n", 'schoolyear_lastSchoolDay_invalid' ),
    array( 'lastSchoolDay', '9999-07-16', 'schoolyear_lastSchoolDay_invalid' ),
    array( 'lastSchoolDay', '2026-08-01', 'schoolyear_range_invalid' ),
    array( 'lastSchoolDay', '2036-07-16', 'schoolyear_range_invalid' ),
    array( 'holidays', 'x', 'schoolyear_holidays_invalid' ),
    array( 'holidays', array( array( 'start' => '2026-10-31', 'end' => '2026-10-17' ) ), 'schoolyear_holidays_invalid_0' ),
    array( 'quarterBoundaries', array( '2026-13-01' ), 'schoolyear_quarterBoundaries_invalid_0' ),
) as $case ) {
    gsh_assert_eq( $errors( array_merge( $valid, array( $case[0] => $case[1] ) ) ), array( $case[2] ), $case[0] . ' = ' . json_encode( $case[1] ) );
}
gsh_assert_contains( gsh_tp_curriculr_envelope_message( array( 'schoolyear_range_invalid' ) ), 'Schuljahresdaten', 'readable message' );
gsh_test_done();
