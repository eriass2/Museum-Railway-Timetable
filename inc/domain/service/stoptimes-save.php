<?php
/**
 * Persist stop times for a service (bulk replace).
 *
 * @package Museum_Railway_Timetable
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once MRT_PATH . 'inc/domain/service/stoptimes-persist.php';
require_once MRT_PATH . 'inc/domain/service/route-stoptimes-editor.php';
require_once MRT_PATH . 'inc/domain/service/service-end-station.php';
require_once MRT_PATH . 'inc/domain/line/line-route-resolve.php';

/**
 * Replace all stop times for a service.
 *
 * Old rows are removed before the new ones are inserted, inside a transaction.
 * The unique stop-sequence index would reject a second row with the same sequence.
 *
 * @param int                      $service_id Service post ID.
 * @param array<int, array<string, mixed>> $stops Stop rows from client.
 * @return true|WP_Error
 */
function MRT_save_service_stoptimes_bulk( int $service_id, array $stops ) {
	if ( $service_id <= 0 ) {
		return new WP_Error( 'invalid_service', __( 'Invalid service ID.', MRT_TEXT_DOMAIN ) );
	}
	$prepared = MRT_prepare_stoptimes_for_save_all( $stops );
	if ( is_wp_error( $prepared ) ) {
		return $prepared;
	}

	global $wpdb;
	$wpdb->query( 'START TRANSACTION' );
	if ( ! MRT_delete_service_stoptime_rows( $wpdb, $service_id ) ) {
		$wpdb->query( 'ROLLBACK' );
		return new WP_Error( 'db_delete', __( 'Failed to replace stop times.', MRT_TEXT_DOMAIN ) );
	}
	foreach ( $prepared as $row ) {
		$inserted_id = MRT_insert_prepared_stoptime_for_save_all( $wpdb, $row, $service_id );
		if ( $inserted_id === false ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'db_insert', __( 'Failed to save stop times.', MRT_TEXT_DOMAIN ) );
		}
	}
	$wpdb->query( 'COMMIT' );
	MRT_sync_service_end_station_from_stops( $service_id, $stops );
	return true;
}

/**
 * Build editable stop-time rows for a service.
 *
 * @param int $service_id Service ID.
 * @return array{route_id: int, stations: array<int, array<string, mixed>>}|WP_Error
 */
function MRT_get_service_stoptimes_editor_payload( int $service_id ) {
	$route_id       = (int) get_post_meta( $service_id, 'mrt_service_route_id', true );
	$route_stations = $route_id > 0 ? MRT_get_route_stations( $route_id ) : array();
	if ( $route_stations === array() ) {
		$route_stations = MRT_resolve_stoptimes_editor_stations_from_line( $service_id );
	}
	if ( $route_stations === array() ) {
		return new WP_Error( 'no_route', __( 'Trip has no route.', 'museum-railway-timetable' ) );
	}
	$existing = MRT_map_existing_stoptimes_by_station( $service_id );
	$stations = MRT_build_stoptimes_station_rows( $route_stations, $existing );
	return array(
		'route_id' => $route_id,
		'stations' => $stations,
	);
}

/**
 * Resolve editor station IDs from the service line_code when no route stations exist.
 *
 * @return array<int, int>
 */
function MRT_resolve_stoptimes_editor_stations_from_line( int $service_id ): array {
	$line_code = MRT_get_service_line_code( $service_id );
	if ( $line_code === '' ) {
		return array();
	}
	$codes = MRT_line_station_codes( $line_code );
	if ( $codes === array() ) {
		return array();
	}
	$station_ids = MRT_station_ids_from_codes( $codes );
	if ( $station_ids === array() ) {
		return array();
	}
	$end_id   = (int) get_post_meta( $service_id, 'mrt_service_end_station_id', true );
	$first_id = (int) ( $station_ids[0] ?? 0 );
	if ( $end_id > 0 && $first_id > 0 && $end_id === $first_id ) {
		return array_reverse( $station_ids );
	}
	return $station_ids;
}

/**
 * Map station codes to post IDs via mrt_station_code meta.
 *
 * @param list<string> $codes
 * @return array<int, int>
 */
function MRT_station_ids_from_codes( array $codes ): array {
	$ids     = array();
	$by_code = array();
	$posts   = get_posts(
		array(
			'post_type'      => MRT_POST_TYPE_STATION,
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'fields'         => 'all',
		)
	);
	foreach ( $posts as $post ) {
		if ( ! $post instanceof WP_Post ) {
			continue;
		}
		$code = trim( (string) get_post_meta( (int) $post->ID, 'mrt_station_code', true ) );
		if ( $code !== '' ) {
			$by_code[ $code ] = (int) $post->ID;
		}
	}
	foreach ( $codes as $code ) {
		$code = trim( (string) $code );
		if ( $code !== '' && isset( $by_code[ $code ] ) ) {
			$ids[] = $by_code[ $code ];
		}
	}
	return $ids;
}
