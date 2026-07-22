<?php
/**
 * Verify the new runtime in a fresh WP-CLI process after the upgrade.
 */

require __DIR__ . '/helpers.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

$plugin_file = WP_PLUGIN_DIR . '/' . CA_GU_CANARY_PLUGIN;
$plugin_data = get_plugin_data( $plugin_file, false, false );
$files       = array_values(
	array_filter(
		[
			'git-updater-v-tag-canary.php',
			'readme.txt',
			'runtime-marker.txt',
		],
		static fn( string $file ): bool => file_exists( WP_PLUGIN_DIR . '/' . CA_GU_CANARY_SLUG . '/' . $file )
	)
);

ca_gu_canary_assert( is_plugin_active( CA_GU_CANARY_PLUGIN ), 'The canary was not active in the fresh process.' );
ca_gu_canary_assert( defined( 'CODE_ATLANTIC_GIT_UPDATER_V_TAG_CANARY_VERSION' ), 'The canary runtime constant is not loaded.' );
ca_gu_canary_assert( '0.0.2' === CODE_ATLANTIC_GIT_UPDATER_V_TAG_CANARY_VERSION, 'The fresh runtime constant is not 0.0.2.' );
ca_gu_canary_assert( '0.0.2' === ( $plugin_data['Version'] ?? null ), 'The fresh plugin header is not 0.0.2.' );
ca_gu_canary_assert( 3 === count( $files ), 'The expected runtime files are incomplete.', [ 'files' => $files ] );

WP_CLI::log(
	wp_json_encode(
		[
			'status'              => 'pass',
			'wordpress'           => get_bloginfo( 'version' ),
			'php'                 => PHP_VERSION,
			'git_updater'         => get_plugin_data( WP_PLUGIN_DIR . '/git-updater/git-updater.php', false, false )['Version'] ?? null,
			'installed_header'    => $plugin_data['Version'],
			'fresh_runtime'       => CODE_ATLANTIC_GIT_UPDATER_V_TAG_CANARY_VERSION,
			'plugin_active'       => true,
			'expected_root_files' => $files,
		],
		JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
	)
);

