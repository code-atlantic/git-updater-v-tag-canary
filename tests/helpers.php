<?php
/**
 * Shared assertions for the disposable Git Updater canary.
 */

defined( 'ABSPATH' ) || exit;

const CA_GU_CANARY_PLUGIN = 'git-updater-v-tag-canary/git-updater-v-tag-canary.php';
const CA_GU_CANARY_SLUG   = 'git-updater-v-tag-canary';

/**
 * Abort the WP-CLI process with structured context.
 *
 * @param string               $message Failure message.
 * @param array<string, mixed> $context Diagnostic context.
 * @return never
 */
function ca_gu_canary_fail( string $message, array $context = [] ): void {
	WP_CLI::log(
		wp_json_encode(
			[
				'status'  => 'fail',
				'message' => $message,
				'context' => $context,
			],
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
		)
	);
	WP_CLI::halt( 1 );
}

/**
 * Assert a condition.
 *
 * @param bool                 $condition Expected condition.
 * @param string               $message Failure message.
 * @param array<string, mixed> $context Diagnostic context.
 */
function ca_gu_canary_assert( bool $condition, string $message, array $context = [] ): void {
	if ( ! $condition ) {
		ca_gu_canary_fail( $message, $context );
	}
}

/**
 * Force WordPress to rebuild its plugin update transient.
 *
 * @return object
 */
function ca_gu_canary_refresh_updates(): object {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	require_once ABSPATH . 'wp-admin/includes/update.php';

	wp_clean_plugins_cache( true );
	delete_site_transient( 'update_plugins' );
	wp_update_plugins();

	$transient = get_site_transient( 'update_plugins' );
	ca_gu_canary_assert( is_object( $transient ), 'WordPress did not create an update_plugins transient.' );

	return $transient;
}

/**
 * Return Git Updater's raw repository cache.
 *
 * @return array<string, mixed>
 */
function ca_gu_canary_repo_cache(): array {
	$cache = get_site_option( 'ghu-' . md5( CA_GU_CANARY_SLUG ), [] );
	return is_array( $cache ) ? $cache : [];
}

