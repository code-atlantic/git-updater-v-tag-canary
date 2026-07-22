---
date: 2026-07-22
status: passed
hard_gate: git-updater-stable-v-tag
repository: code-atlantic/git-updater-v-tag-canary
---

# Stable `v`-tag canary — PASS

Git Updater `14.0.0` successfully discovered and installed stable Git tag `v0.0.2` in a disposable WordPress environment.

## Exact environment

- WordPress: `7.0.2`
- PHP: `8.0.30`
- Git Updater: `14.0.0`
- updater plugin: installed baseline `0.0.1`
- configured primary branch: `main`
- primary-branch header: `Version: 0.0.2`
- Git tag / GitHub Release: [`v0.0.2`](https://github.com/code-atlantic/git-updater-v-tag-canary/releases/tag/v0.0.2)
- validated `v0.0.2` release commit: `d2b64707c7ca24c5a6704e2d405da6fa5f63d819` (the later harness/evidence commit does not change the plugin version)
- release asset SHA-256: `357a019ad95d1bf6d59db5d4efdd42158db3d4bd82a2f7c7e566037013be93fc`

## Required proof

- PASS — baseline plugin header was `0.0.1`.
- PASS — Git Updater's remote cache read `0.0.2` from `main`.
- PASS — its tag cache retained the exact tag `v0.0.2`.
- PASS — the real WordPress `update_plugins` transient offered `0.0.2`.
- PASS — the offered package was the `v0.0.2` GitHub Release asset API URL.
- PASS — `Plugin_Upgrader::upgrade()` returned `true` and installed the asset.
- PASS — installed header and fresh runtime constant became `0.0.2`.
- PASS — installed marker contained both `release=0.0.2` and `tag=v0.0.2`.
- PASS — the ZIP had one `git-updater-v-tag-canary/` root and did not create a duplicated nested root.
- PASS — WordPress reactivated the plugin and loaded the new runtime in a fresh process.

## Diagnostic control

The same installed `0.0.1` baseline was temporarily configured with `Primary Branch: unbumped-primary`. That branch remained at commit `f8901fb585618eb80e2d760b2cd4b0d65968e715` with a `0.0.1` header while the API still exposed `v0.0.2`.

Result: no update was offered. This proves the older false-negative pattern: a valid tag is insufficient when the configured primary branch has not been bumped.

## Operational notes

- The repository is public, isolated, and has no GitHub Actions workflows or EDD/Drive/Slack integration.
- The harness clears Git Updater and WordPress caches before both assertions.
- GitHub's anonymous API limit can produce an unrelated `403 Forbidden` after repeated cache clears. The harness uses an available GitHub token over standard input, never prints it, and removes it from the disposable database on exit.
- Stable `v` tags are therefore approved. Prerelease detection remains a separate contract and was not tested here.

Reproduce with `./tests/run-v-tag-canary.sh`.
