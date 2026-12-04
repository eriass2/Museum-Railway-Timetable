<?php
/**
 * Admin Vue l10n: editor traffic dates
 *
 * @package Museum_Railway_Timetable
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return array<string, string>
 */
function MRT_admin_vue_l10n_editor_dates(): array {
	return array(
		'editorDatesUnsaved' => __(
			'Osparade trafikdagar — klicka «Spara» för att spara listan.',
			'museum-railway-timetable'
		),
		'editorDatesAdd'     => __( 'Lägg till datum', 'museum-railway-timetable' ),
		'editorDatesBatchHint' => __(
			'Datum läggs till i listan lokalt — klicka «Spara» för att spara trafikdagarna.',
			'museum-railway-timetable'
		),
		'editorSavedDates'   => __( 'Trafikdagar sparade', 'museum-railway-timetable' ),
		'editorCalendarRuleTitle' => __(
			'Kalenderperiod & undantagsdatum (Samtrafiken-modell)',
			'museum-railway-timetable'
		),
		'editorCalendarStart' => __( 'Startdatum', 'museum-railway-timetable' ),
		'editorCalendarEnd'   => __( 'Slutdatum', 'museum-railway-timetable' ),
		'editorCalendarWeekdays' => __( 'Veckodagar', 'museum-railway-timetable' ),
		'editorCalendarWeekdayMon' => __( 'Mån', 'museum-railway-timetable' ),
		'editorCalendarWeekdayTue' => __( 'Tis', 'museum-railway-timetable' ),
		'editorCalendarWeekdayWed' => __( 'Ons', 'museum-railway-timetable' ),
		'editorCalendarWeekdayThu' => __( 'Tor', 'museum-railway-timetable' ),
		'editorCalendarWeekdayFri' => __( 'Fre', 'museum-railway-timetable' ),
		'editorCalendarWeekdaySat' => __( 'Lör', 'museum-railway-timetable' ),
		'editorCalendarWeekdaySun' => __( 'Sön', 'museum-railway-timetable' ),
		'editorCalendarAddedDates' => __(
			'Tillagda datum (kommaseparerade YYYY-MM-DD)',
			'museum-railway-timetable'
		),
		'editorCalendarRemovedDates' => __(
			'Inställda datum (kommaseparerade YYYY-MM-DD)',
			'museum-railway-timetable'
		),
		'editorCalendarApply' => __(
			'Beräkna & spara trafikdagar från period',
			'museum-railway-timetable'
		),
		'editorCalendarApplied' => __(
			'Kalenderregel sparad och trafikdagar uppdaterade',
			'museum-railway-timetable'
		),
		'editorDatesManualTitle' => __( 'Manuella trafikdagar', 'museum-railway-timetable' ),
	);
}
