<?php
/**
 * MRT_stop_time_modes_from_input — preserve ank/avg when effective unchanged.
 *
 * @package Museum_Railway-Timetable
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class StopTimeModesFromInputTest extends TestCase {

	public function test_preserves_differentiated_ank_avg_when_pickup_matches_effective(): void {
		$result = MRT_stop_time_modes_from_input(
			array(
				'ank_pickup_mode'      => 'none',
				'avg_pickup_mode'      => 'scheduled',
				'ank_dropoff_mode'     => 'none',
				'avg_dropoff_mode'     => 'scheduled',
				'pickup_mode'          => 'scheduled',
				'dropoff_mode'         => 'scheduled',
				'approximate_time'     => 0,
				'in_service_timetable' => 1,
			)
		);

		self::assertIsArray( $result );
		self::assertSame( 'none', $result['ank_pickup_mode'] );
		self::assertSame( 'scheduled', $result['avg_pickup_mode'] );
	}

	public function test_updates_both_ank_avg_when_pickup_mode_changes(): void {
		$result = MRT_stop_time_modes_from_input(
			array(
				'ank_pickup_mode'      => 'none',
				'avg_pickup_mode'      => 'scheduled',
				'ank_dropoff_mode'     => 'none',
				'avg_dropoff_mode'     => 'scheduled',
				'pickup_mode'          => 'on_request',
				'dropoff_mode'         => 'scheduled',
				'approximate_time'     => 0,
				'in_service_timetable' => 1,
			)
		);

		self::assertIsArray( $result );
		self::assertSame( 'on_request', $result['ank_pickup_mode'] );
		self::assertSame( 'on_request', $result['avg_pickup_mode'] );
	}
}
