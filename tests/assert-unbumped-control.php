<?php
/**
 * Prove that a v-tag alone does not override an unbumped primary-branch header.
 */

require __DIR__ . '/helpers.php';

$transient = ca_gu_canary_refresh_updates();
$offer     = $transient->response[ CA_GU_CANARY_PLUGIN ] ?? null;
$no_update = $transient->no_update[ CA_GU_CANARY_PLUGIN ] ?? null;
$cache     = ca_gu_canary_repo_cache();
$remote    = $cache[ CA_GU_CANARY_SLUG ]['Version'] ?? null;

ca_gu_canary_assert(
	null === $offer,
	'The unbumped primary-branch control unexpectedly produced an update offer.',
	[
		'offer' => $offer,
		'cache' => $cache,
	]
);
ca_gu_canary_assert(
	'0.0.1' === $remote,
	'Git Updater did not read the expected 0.0.1 header from the unbumped control branch.',
	[
		'remote_version' => $remote,
		'cache'          => $cache,
	]
);

WP_CLI::log(
	wp_json_encode(
		[
			'status'            => 'pass',
			'control'           => 'unbumped-primary',
			'remote_version'    => $remote,
			'newest_tag_in_api' => array_key_first( $cache['tags'] ?? [] ),
			'update_offered'    => false,
			'no_update_version' => is_object( $no_update ) ? ( $no_update->new_version ?? null ) : null,
		],
		JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
	)
);

