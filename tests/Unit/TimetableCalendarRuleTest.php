<?php
/**
 * Timetable calendar rule expand / sanitize.
 *
 * @package Museum_Railway_Timetable
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class TimetableCalendarRuleTest extends TestCase {

	public function test_expand_period_weekdays_added_and_removed(): void {
		// June 2026: Mon 1 … Sun 7, then Mon 8 …
		$dates = MRT_expand_timetable_calendar_rule(
			array(
				'start_date'    => '2026-06-01',
				'end_date'      => '2026-06-14',
				'weekdays'      => array(
					'mon' => true,
					'tue' => false,
					'wed' => true,
					'thu' => false,
					'fri' => false,
					'sat' => true,
					'sun' => false,
				),
				// Extra Wednesday outside weekday pattern overlap is fine; also a Tuesday add.
				'added_dates'   => array( '2026-06-02', '2026-06-20' ),
				// Wins over weekday Wed 3 Jun and over added Tue 2 Jun.
				'removed_dates' => array( '2026-06-02', '2026-06-03' ),
			)
		);

		self::assertSame(
			array(
				'2026-06-01', // Mon
				'2026-06-06', // Sat
				'2026-06-08', // Mon
				'2026-06-10', // Wed
				'2026-06-13', // Sat
				'2026-06-20', // added (outside period)
			),
			$dates
		);
	}

	public function test_expand_returns_empty_when_period_invalid(): void {
		self::assertSame(
			array(),
			MRT_expand_timetable_calendar_rule(
				array(
					'start_date' => '2026-06-10',
					'end_date'   => '2026-06-01',
					'weekdays'   => array( 'mon' => true ),
				)
			)
		);
	}

	public function test_sanitize_normalizes_weekday_list_and_dates(): void {
		$rule = MRT_sanitize_timetable_calendar_rule(
			array(
				'start_date'    => '2026-05-01',
				'end_date'      => 'bad',
				'weekdays'      => array( 1, 6, 7 ),
				'added_dates'   => array( '2026-05-10', 'nope', '2026-05-10' ),
				'removed_dates' => array( '2026-05-11' ),
			)
		);

		self::assertSame( '2026-05-01', $rule['start_date'] );
		self::assertSame( '', $rule['end_date'] );
		self::assertTrue( $rule['weekdays']['mon'] );
		self::assertTrue( $rule['weekdays']['sat'] );
		self::assertTrue( $rule['weekdays']['sun'] );
		self::assertFalse( $rule['weekdays']['tue'] );
		self::assertSame( array( '2026-05-10' ), $rule['added_dates'] );
		self::assertSame( array( '2026-05-11' ), $rule['removed_dates'] );
	}
}
