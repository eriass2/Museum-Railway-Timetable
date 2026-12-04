<?php
/**
 * Plugin options (mrt_settings) with defaults.
 *
 * @package Museum_Railway_Timetable
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once MRT_PATH . 'inc/infrastructure/wordpress/dev-localhost-url.php';

/**
 * Default values for mrt_settings (stored in wp_options).
 *
 * @return array<string, mixed>
 */
function MRT_default_plugin_settings(): array {
	return array(
		'enabled'                            => true,
		'note'                               => '',
		'operator_name'                      => '',
		'agency_id'                          => 'museum',
		'agency_timezone'                    => 'Europe/Stockholm',
		'ticket_url'                         => '',
		'hero_background_url'                => '',
		'wizard_beta_enabled'                => false,
		'wizard_feedback_enabled'            => false,
		'min_transfer_minutes'               => 0,
		'max_transfer_minutes'               => 120,
		'max_transfers'                      => 2,
		'afternoon_return_threshold_minutes' => 900,
		'ticket_copy_notes'                  => array(),
	);
}

/**
 * Plugin settings merged with defaults.
 *
 * @return array<string, mixed>
 */
function MRT_get_plugin_settings(): array {
	$stored = get_option( 'mrt_settings', array() );
	if ( ! is_array( $stored ) ) {
		$stored = array();
	}
	return array_merge( MRT_default_plugin_settings(), $stored );
}

function MRT_format_minutes_as_clock( int $minutes ): string {
	$minutes = max( 0, min( 1439, $minutes ) );
	return sprintf( '%02d:%02d', intdiv( $minutes, 60 ), $minutes % 60 );
}

/**
 * Minutes from midnight when afternoon-return pricing applies (default 15:00).
 */
function MRT_afternoon_return_threshold_minutes(): int {
	$opts    = MRT_get_plugin_settings();
	$minutes = (int) ( $opts['afternoon_return_threshold_minutes'] ?? 900 );
	return max( 0, min( 1439, $minutes ) );
}

/**
 * Maximum transfers allowed in journey search (default 2 = three legs).
 */
function MRT_plugin_max_transfers(): int {
	$opts = MRT_get_plugin_settings();
	$max  = (int) ( $opts['max_transfers'] ?? 2 );
	return max( 0, min( 5, $max ) );
}

/**
 * Global ticket URL from settings (empty when unset).
 */
function MRT_plugin_ticket_url(): string {
	$url = (string) ( MRT_get_plugin_settings()['ticket_url'] ?? '' );
	return $url !== '' ? esc_url( $url ) : '';
}

/**
 * Operator display name from settings (empty when unset).
 */
function MRT_plugin_operator_name(): string {
	return trim( (string) ( MRT_get_plugin_settings()['operator_name'] ?? '' ) );
}

/**
 * GTFS-style agency identifier from settings.
 */
function MRT_plugin_agency_id(): string {
	$id = sanitize_key( (string) ( MRT_get_plugin_settings()['agency_id'] ?? 'museum' ) );
	return $id !== '' ? $id : 'museum';
}

/**
 * Agency timezone (IANA) from settings.
 */
function MRT_plugin_agency_timezone(): string {
	$tz = trim( (string) ( MRT_get_plugin_settings()['agency_timezone'] ?? 'Europe/Stockholm' ) );
	return $tz !== '' ? $tz : 'Europe/Stockholm';
}

/**
 * Default hero background image URL for the journey wizard (empty when unset).
 */
function MRT_rewrite_localhost_plugin_asset_url( string $url ): string {
	return MRT_rewrite_localhost_dev_url( $url );
}

function MRT_plugin_hero_background_url(): string {
	$url = trim( (string) ( MRT_get_plugin_settings()['hero_background_url'] ?? '' ) );
	if ( $url === '' ) {
		return '';
	}

	if ( ! preg_match( '#^https?://#i', $url ) ) {
		$relative = ltrim( $url, '/' );
		if ( $relative !== '' && ! str_contains( $relative, '..' ) ) {
			$url = MRT_URL . $relative;
		}
	}

	if ( MRT_is_development_mode() ) {
		$url = MRT_rewrite_localhost_plugin_asset_url( $url );
	}

	return esc_url( $url );
}

/**
 * Whether the journey wizard shows the beta banner (admin setting).
 */
function MRT_plugin_wizard_beta_enabled(): bool {
	return ! empty( MRT_get_plugin_settings()['wizard_beta_enabled'] );
}

/**
 * Whether the journey wizard shows the feedback widget (admin setting).
 */
function MRT_plugin_wizard_feedback_enabled(): bool {
	return ! empty( MRT_get_plugin_settings()['wizard_feedback_enabled'] );
}

/**
 * Sanitize mrt_settings from Settings API form.
 *
 * @param array<string, mixed> $input Raw POST values
 * @return array<string, mixed>
 */
function MRT_sanitize_plugin_settings( $input ): array {
	if ( ! is_array( $input ) ) {
		$input = array();
	}
	$current = MRT_get_plugin_settings();
	$min     = MRT_sanitize_plugin_settings_transfer_min(
		$input['min_transfer_minutes'] ?? $current['min_transfer_minutes']
	);
	$max     = MRT_sanitize_plugin_settings_transfer_max(
		$input['max_transfer_minutes'] ?? $current['max_transfer_minutes'],
		$min
	);

	return array(
		'enabled'                            => ! empty( $input['enabled'] ),
		'note'                               => isset( $input['note'] ) ? sanitize_text_field( wp_unslash( $input['note'] ) ) : (string) $current['note'],
		'operator_name'                      => isset( $input['operator_name'] ) ? sanitize_text_field( wp_unslash( $input['operator_name'] ) ) : (string) $current['operator_name'],
		'agency_id'                          => MRT_sanitize_plugin_settings_agency_id(
			$input['agency_id'] ?? $current['agency_id'] ?? 'museum'
		),
		'agency_timezone'                    => MRT_sanitize_plugin_settings_agency_timezone(
			$input['agency_timezone'] ?? $current['agency_timezone'] ?? 'Europe/Stockholm'
		),
		'ticket_url'                         => isset( $input['ticket_url'] ) ? esc_url_raw( wp_unslash( (string) $input['ticket_url'] ) ) : (string) $current['ticket_url'],
		'hero_background_url'                => isset( $input['hero_background_url'] )
			? esc_url_raw( wp_unslash( (string) $input['hero_background_url'] ) )
			: (string) ( $current['hero_background_url'] ?? '' ),
		'wizard_beta_enabled'                => ! empty( $input['wizard_beta_enabled'] ),
		'wizard_feedback_enabled'            => ! empty( $input['wizard_feedback_enabled'] ),
		'min_transfer_minutes'               => $min,
		'max_transfer_minutes'               => $max,
		'max_transfers'                      => MRT_sanitize_plugin_settings_max_transfers(
			$input['max_transfers'] ?? $current['max_transfers']
		),
		'afternoon_return_threshold_minutes' => MRT_sanitize_plugin_settings_afternoon_threshold(
			$input['afternoon_return_threshold_minutes'] ?? $current['afternoon_return_threshold_minutes']
		),
		'ticket_copy_notes'                  => MRT_sanitize_plugin_settings_ticket_notes( $input, $current ),
	);
}

/**
 * @param mixed $value Raw agency id.
 */
function MRT_sanitize_plugin_settings_agency_id( $value ): string {
	$id = sanitize_key( (string) wp_unslash( (string) $value ) );
	return $id !== '' ? $id : 'museum';
}

/**
 * @param mixed $value Raw timezone string.
 */
function MRT_sanitize_plugin_settings_agency_timezone( $value ): string {
	$tz = sanitize_text_field( wp_unslash( (string) $value ) );
	return $tz !== '' ? $tz : 'Europe/Stockholm';
}

/**
 * @param mixed $value Raw minutes.
 */
function MRT_sanitize_plugin_settings_transfer_min( $value ): int {
	return max( 0, min( 60, (int) $value ) );
}

/**
 * @param mixed $value Raw minutes.
 */
function MRT_sanitize_plugin_settings_transfer_max( $value, int $min ): int {
	$max = max( 0, min( 480, (int) $value ) );
	return max( $min, $max );
}

/**
 * @param mixed $value Raw transfer count.
 */
function MRT_sanitize_plugin_settings_max_transfers( $value ): int {
	return max( 0, min( 5, (int) $value ) );
}

/**
 * @param mixed $value Minutes from midnight.
 */
function MRT_sanitize_plugin_settings_afternoon_threshold( $value ): int {
	return max( 0, min( 1439, (int) $value ) );
}

/**
 * @param array<string, mixed> $input   Raw settings input.
 * @param array<string, mixed> $current Current stored settings.
 * @return array<int, array<string, mixed>>
 */
function MRT_sanitize_plugin_settings_ticket_notes( array $input, array $current ): array {
	if ( ! function_exists( 'MRT_sanitize_ticket_copy_notes' ) ) {
		require_once MRT_PATH . 'inc/domain/pricing/ticket-copy.php';
	}
	if ( array_key_exists( 'ticket_copy_notes', $input ) ) {
		return MRT_sanitize_ticket_copy_notes( $input['ticket_copy_notes'] );
	}
	return MRT_get_ticket_copy_notes();
}
