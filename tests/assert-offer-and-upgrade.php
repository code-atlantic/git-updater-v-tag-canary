<?php
/**
 * Prove that the stable v-tag is offered and installed through Plugin_Upgrader.
 */

require __DIR__ . '/helpers.php';

$transient = ca_gu_canary_refresh_updates();
$offer     = $transient->response[ CA_GU_CANARY_PLUGIN ] ?? null;
$cache     = ca_gu_canary_repo_cache();
$remote    = $cache[ CA_GU_CANARY_SLUG ]['Version'] ?? null;
$tags      = $cache['tags'] ?? [];
$assets    = $cache['release_assets']['assets'] ?? [];

ca_gu_canary_assert(
	is_object( $offer ),
	'Git Updater did not place the canary in the real WordPress update transient.',
	[
		'response_keys'  => array_keys( (array) ( $transient->response ?? [] ) ),
		'no_update_keys' => array_keys( (array) ( $transient->no_update ?? [] ) ),
		'cache'          => $cache,
	]
);
ca_gu_canary_assert( '0.0.2' === ( $offer->new_version ?? null ), 'The offered version is not 0.0.2.', [ 'offer' => $offer ] );
ca_gu_canary_assert( '0.0.2' === $remote, 'The main-branch remote header is not 0.0.2.', [ 'cache' => $cache ] );
ca_gu_canary_assert( in_array( 'v0.0.2', $tags, true ), 'Git Updater did not retain the exact v0.0.2 tag.', [ 'tags' => $tags ] );
ca_gu_canary_assert( array_key_exists( 'v0.0.2', $assets ), 'Git Updater did not select the v0.0.2 release asset.', [ 'assets' => array_keys( $assets ) ] );
ca_gu_canary_assert( ! empty( $offer->package ), 'The update offer has no installable package URL.', [ 'offer' => $offer ] );

require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

$skin     = new Automatic_Upgrader_Skin();
$upgrader = new Plugin_Upgrader( $skin );
$result   = $upgrader->upgrade( CA_GU_CANARY_PLUGIN );

ca_gu_canary_assert(
	! is_wp_error( $result ) && true === $result,
	'Plugin_Upgrader failed to install the offered package.',
	[
		'result'           => $result,
		'result_errors'    => is_wp_error( $result ) ? $result->get_error_messages() : [],
		'skin_result'      => $skin->result,
		'upgrader_result'  => $upgrader->result,
		'upgrade_messages' => $skin->get_upgrade_messages(),
	]
);

$plugin_file = WP_PLUGIN_DIR . '/' . CA_GU_CANARY_PLUGIN;
$plugin_data = get_plugin_data( $plugin_file, false, false );
$marker_file = WP_PLUGIN_DIR . '/' . CA_GU_CANARY_SLUG . '/runtime-marker.txt';
$marker      = is_readable( $marker_file ) ? trim( (string) file_get_contents( $marker_file ) ) : '';
$nested_root = WP_PLUGIN_DIR . '/' . CA_GU_CANARY_SLUG . '/' . CA_GU_CANARY_SLUG;

ca_gu_canary_assert( '0.0.2' === ( $plugin_data['Version'] ?? null ), 'The installed plugin header did not become 0.0.2.', [ 'plugin_data' => $plugin_data ] );
ca_gu_canary_assert( str_contains( $marker, 'release=0.0.2' ) && str_contains( $marker, 'tag=v0.0.2' ), 'The installed runtime marker is not from v0.0.2.', [ 'marker' => $marker ] );
ca_gu_canary_assert( ! is_dir( $nested_root ), 'The release asset installed with a duplicated nested plugin root.', [ 'nested_root' => $nested_root ] );

// A browser-driven single-plugin update reactivates through update.php's
// follow-up request. Reproduce that final core step explicitly in WP-CLI.
$activation = activate_plugin( CA_GU_CANARY_PLUGIN );
ca_gu_canary_assert( ! is_wp_error( $activation ), 'WordPress could not reactivate the upgraded canary.', [ 'activation' => $activation ] );
ca_gu_canary_assert( is_plugin_active( CA_GU_CANARY_PLUGIN ), 'The upgraded canary was not reactivated.' );

WP_CLI::log(
	wp_json_encode(
		[
			'status'                  => 'pass',
			'tag'                     => 'v0.0.2',
			'remote_primary_version'  => $remote,
			'transient_new_version'   => $offer->new_version,
			'transient_package'       => $offer->package,
			'plugin_upgrader_result'  => true,
			'installed_header'        => $plugin_data['Version'],
			'installed_marker'        => preg_split( '/\R/', $marker ),
			'duplicated_nested_root'  => false,
			'plugin_active_afterward' => true,
		],
		JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
	)
);
