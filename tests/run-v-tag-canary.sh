#!/usr/bin/env bash

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
REPOSITORY="${REPOSITORY:-code-atlantic/git-updater-v-tag-canary}"
GIT_UPDATER_VERSION="${GIT_UPDATER_VERSION:-14.0.0}"
KEEP_ENV="${KEEP_ENV:-0}"
PLUGIN_FILE="git-updater-v-tag-canary/git-updater-v-tag-canary.php"
BASELINE_URL="https://github.com/${REPOSITORY}/releases/download/v0.0.1/git-updater-v-tag-canary-0.0.1.zip"
RELEASE_URL="https://github.com/${REPOSITORY}/releases/download/v0.0.2/git-updater-v-tag-canary-0.0.2.zip"
GIT_UPDATER_URL="https://github.com/afragen/git-updater/releases/download/${GIT_UPDATER_VERSION}/git-updater-${GIT_UPDATER_VERSION}.zip"
ARTIFACT_DIR="${ROOT_DIR}/.artifacts"

cleanup() {
	if [[ "${KEEP_ENV}" != "1" ]]; then
		wp-env destroy --force >/dev/null 2>&1 || true
	fi
}

trap cleanup EXIT

for command in curl docker gh shasum unzip wp-env; do
	command -v "${command}" >/dev/null || {
		echo "Missing required command: ${command}" >&2
		exit 1
	}
done

cd "${ROOT_DIR}"
mkdir -p "${ARTIFACT_DIR}"

gh api "repos/${REPOSITORY}/git/ref/tags/v0.0.2" --jq '.object.sha' >/dev/null
gh release view v0.0.2 --repo "${REPOSITORY}" --json isPrerelease,tagName --jq 'select(.tagName == "v0.0.2" and .isPrerelease == false) | .tagName' | grep -qx 'v0.0.2'

curl --fail --location --silent --show-error "${BASELINE_URL}" --output "${ARTIFACT_DIR}/git-updater-v-tag-canary-0.0.1.zip"
curl --fail --location --silent --show-error "${RELEASE_URL}" --output "${ARTIFACT_DIR}/git-updater-v-tag-canary-0.0.2.zip"

for version in 0.0.1 0.0.2; do
	root_count="$(unzip -Z1 "${ARTIFACT_DIR}/git-updater-v-tag-canary-${version}.zip" | awk -F/ 'NF {print $1}' | sort -u | wc -l | tr -d ' ')"
	root_name="$(unzip -Z1 "${ARTIFACT_DIR}/git-updater-v-tag-canary-${version}.zip" | awk -F/ 'NF {print $1}' | sort -u)"
	if [[ "${root_count}" != "1" || "${root_name}" != "git-updater-v-tag-canary" ]]; then
		echo "Invalid release root for ${version}: ${root_name}" >&2
		exit 1
	fi
	digest="$(shasum -a 256 "${ARTIFACT_DIR}/git-updater-v-tag-canary-${version}.zip" | awk '{print $1}')"
	echo "asset ${version}: sha256=${digest}, root=${root_name}/"
done

wp-env destroy --force >/dev/null 2>&1 || true
wp-env start --update

wp-env run cli wp plugin install "${GIT_UPDATER_URL}" --activate
wp-env run cli wp plugin install "${BASELINE_URL}" --activate

installed_baseline="$(wp-env run cli wp plugin get git-updater-v-tag-canary --field=version | tail -n 1 | tr -d '\r')"
if [[ "${installed_baseline}" != "0.0.1" ]]; then
	echo "Baseline install is ${installed_baseline}, expected 0.0.1" >&2
	exit 1
fi

wp-env run cli wp eval '$file = WP_PLUGIN_DIR . "/git-updater-v-tag-canary/git-updater-v-tag-canary.php"; $contents = file_get_contents( $file ); $contents = str_replace( "Primary Branch: main", "Primary Branch: unbumped-primary", $contents, $count ); if ( 1 !== $count || false === file_put_contents( $file, $contents ) ) { WP_CLI::error( "Could not enable the unbumped-primary control." ); }'
wp-env run cli wp git-updater cache delete
wp-env run cli wp eval-file /var/www/html/wp-content/canary-tests/assert-unbumped-control.php

wp-env run cli wp eval '$file = WP_PLUGIN_DIR . "/git-updater-v-tag-canary/git-updater-v-tag-canary.php"; $contents = file_get_contents( $file ); $contents = str_replace( "Primary Branch: unbumped-primary", "Primary Branch: main", $contents, $count ); if ( 1 !== $count || false === file_put_contents( $file, $contents ) ) { WP_CLI::error( "Could not restore the main primary branch." ); }'
wp-env run cli wp git-updater cache delete
wp-env run cli wp eval-file /var/www/html/wp-content/canary-tests/assert-offer-and-upgrade.php
wp-env run cli wp eval-file /var/www/html/wp-content/canary-tests/assert-fresh-runtime.php

echo "PASS: Git Updater ${GIT_UPDATER_VERSION} offered v0.0.2 and Plugin_Upgrader installed 0.0.2 from the rooted release asset."

