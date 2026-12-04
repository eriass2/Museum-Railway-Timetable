<?php
/**
 * Timetable calendar rule (period, weekdays, exception dates).
 *
 * @package Museum_Railway_Timetable
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default empty calendar rule.
 *
 * @return array{
 *   start_date: string,
 *   end_date: string,
 *   weekdays: array{mon: bool, tue: bool, wed: bool, thu: bool, fri: bool, sat: bool, sun: bool},
 *   added_dates: list<string>,
 *   removed_dates: list<string>
 * }
 */
function MRT_default_timetable_calendar_rule(): array {
	return array(
		'start_date'    => '',
		'end_date'      => '',
		'weekdays'      => MRT_default_timetable_calendar_weekdays(),
		'added_dates'   => array(),
		'removed_dates' => array(),
	);
}

/**
 * @return array{mon: bool, tue: bool, wed: bool, thu: bool, fri: bool, sat: bool, sun: bool}
 */
function MRT_default_timetable_calendar_weekdays(): array {
	return array(
		'mon' => false,
		'tue' => false,
		'wed' => false,
		'thu' => false,
		'fri' => false,
		'sat' => false,
		'sun' => false,
	);
}

/**
 * Weekday key for PHP date('N') value 1–7 (Mon–Sun).
 *
 * @return array<int, string>
 */
function MRT_timetable_calendar_weekday_n_keys(): array {
	return array(
		1 => 'mon',
		2 => 'tue',
		3 => 'wed',
		4 => 'thu',
		5 => 'fri',
		6 => 'sat',
		7 => 'sun',
	);
}

/**
 * Sanitize and normalize a calendar rule payload.
 *
 * @param array<string, mixed> $raw Raw rule.
 * @return array{
 *   start_date: string,
 *   end_date: string,
 *   weekdays: array{mon: bool, tue: bool, wed: bool, thu: bool, fri: bool, sat: bool, sun: bool},
 *   added_dates: list<string>,
 *   removed_dates: list<string>
 * }
 */
function MRT_sanitize_timetable_calendar_rule( array $raw ): array {
	$rule               = MRT_default_timetable_calendar_rule();
	$start              = isset( $raw['start_date'] ) ? sanitize_text_field( (string) $raw['start_date'] ) : '';
	$end                = isset( $raw['end_date'] ) ? sanitize_text_field( (string) $raw['end_date'] ) : '';
	$rule['start_date'] = MRT_validate_date( $start ) ? $start : '';
	$rule['end_date']   = MRT_validate_date( $end ) ? $end : '';
	$rule['weekdays']   = MRT_sanitize_timetable_calendar_weekdays(
		isset( $raw['weekdays'] ) && is_array( $raw['weekdays'] ) ? $raw['weekdays'] : array()
	);
	$rule['added_dates']   = MRT_sanitize_timetable_calendar_date_list(
		isset( $raw['added_dates'] ) && is_array( $raw['added_dates'] ) ? $raw['added_dates'] : array()
	);
	$rule['removed_dates'] = MRT_sanitize_timetable_calendar_date_list(
		isset( $raw['removed_dates'] ) && is_array( $raw['removed_dates'] ) ? $raw['removed_dates'] : array()
	);
	return $rule;
}

/**
 * @param array<mixed> $raw Weekday flags (mon–sun, 1–7 keys, or list of active N).
 * @return array{mon: bool, tue: bool, wed: bool, thu: bool, fri: bool, sat: bool, sun: bool}
 */
function MRT_sanitize_timetable_calendar_weekdays( array $raw ): array {
	$out  = MRT_default_timetable_calendar_weekdays();
	$keys = MRT_timetable_calendar_weekday_n_keys();
	$is_list = $raw !== array() && array_keys( $raw ) === range( 0, count( $raw ) - 1 );
	if ( $is_list ) {
		foreach ( $raw as $value ) {
			$n = (int) $value;
			if ( isset( $keys[ $n ] ) ) {
				$out[ $keys[ $n ] ] = true;
			}
		}
		return $out;
	}
	foreach ( $keys as $n => $key ) {
		if ( array_key_exists( $key, $raw ) ) {
			$out[ $key ] = (bool) $raw[ $key ];
		} elseif ( array_key_exists( $n, $raw ) ) {
			$out[ $key ] = (bool) $raw[ $n ];
		}
	}
	return $out;
}

/**
 * @param array<mixed> $raw Date values.
 * @return list<string>
 */
function MRT_sanitize_timetable_calendar_date_list( array $raw ): array {
	$clean = array();
	foreach ( $raw as $date ) {
		$date = sanitize_text_field( (string) $date );
		if ( MRT_validate_date( $date ) ) {
			$clean[] = $date;
		}
	}
	$clean = array_values( array_unique( $clean ) );
	sort( $clean );
	return $clean;
}

/**
 * Expand a calendar rule into concrete traffic dates (YYYY-MM-DD).
 * removed_dates win over weekday matches and added_dates (exception_type = 2).
 *
 * @param array<string, mixed> $rule Sanitized or raw rule.
 * @return list<string>
 */
function MRT_expand_timetable_calendar_rule( array $rule ): array {
	$rule   = MRT_sanitize_timetable_calendar_rule( $rule );
	$dates  = MRT_expand_timetable_calendar_period_dates( $rule );
	foreach ( $rule['added_dates'] as $ymd ) {
		$dates[ $ymd ] = true;
	}
	foreach ( $rule['removed_dates'] as $ymd ) {
		unset( $dates[ $ymd ] );
	}
	$list = array_keys( $dates );
	sort( $list );
	return $list;
}

/**
 * @param array{
 *   start_date: string,
 *   end_date: string,
 *   weekdays: array{mon: bool, tue: bool, wed: bool, thu: bool, fri: bool, sat: bool, sun: bool}
 * } $rule
 * @return array<string, true>
 */
function MRT_expand_timetable_calendar_period_dates( array $rule ): array {
	$start = $rule['start_date'];
	$end   = $rule['end_date'];
	if ( $start === '' || $end === '' || $start > $end ) {
		return array();
	}
	$keys  = MRT_timetable_calendar_weekday_n_keys();
	$dates = array();
	$cursor = DateTimeImmutable::createFromFormat( '!Y-m-d', $start );
	$last   = DateTimeImmutable::createFromFormat( '!Y-m-d', $end );
	if ( ! $cursor instanceof DateTimeImmutable || ! $last instanceof DateTimeImmutable ) {
		return array();
	}
	while ( $cursor <= $last ) {
		$n   = (int) $cursor->format( 'N' );
		$key = $keys[ $n ] ?? '';
		if ( $key !== '' && ! empty( $rule['weekdays'][ $key ] ) ) {
			$dates[ $cursor->format( 'Y-m-d' ) ] = true;
		}
		$cursor = $cursor->modify( '+1 day' );
	}
	return $dates;
}

/**
 * Whether a sanitized rule can produce dates when expanded.
 *
 * @param array<string, mixed> $rule
 */
function MRT_timetable_calendar_rule_has_expandable_content( array $rule ): bool {
	$rule = MRT_sanitize_timetable_calendar_rule( $rule );
	if ( $rule['start_date'] !== '' && $rule['end_date'] !== '' ) {
		return true;
	}
	return $rule['added_dates'] !== array() || $rule['removed_dates'] !== array();
}

/**
 * Load and normalize calendar rule meta for a timetable.
 *
 * @return array{
 *   start_date: string,
 *   end_date: string,
 *   weekdays: array{mon: bool, tue: bool, wed: bool, thu: bool, fri: bool, sat: bool, sun: bool},
 *   added_dates: list<string>,
 *   removed_dates: list<string>
 * }
 */
function MRT_get_timetable_calendar_rule( int $timetable_id ): array {
	$raw = get_post_meta( $timetable_id, 'mrt_timetable_calendar_rule', true );
	if ( ! is_array( $raw ) ) {
		$raw = array();
	}
	return MRT_sanitize_timetable_calendar_rule( $raw );
}

/**
 * Persist a sanitized calendar rule on a timetable.
 *
 * @param array<string, mixed> $rule
 * @return array{
 *   start_date: string,
 *   end_date: string,
 *   weekdays: array{mon: bool, tue: bool, wed: bool, thu: bool, fri: bool, sat: bool, sun: bool},
 *   added_dates: list<string>,
 *   removed_dates: list<string>
 * }
 */
function MRT_save_timetable_calendar_rule( int $timetable_id, array $rule ): array {
	$clean = MRT_sanitize_timetable_calendar_rule( $rule );
	update_post_meta( $timetable_id, 'mrt_timetable_calendar_rule', $clean );
	return $clean;
}
