# Git Updater `v`-tag canary

This deliberately tiny public plugin proves whether the supported Git Updater setup can discover and install a stable release whose Git tag has a leading `v`.

It is an isolated QA fixture. It has no release workflow and no EDD, Drive, Slack, or production-site integration.

## Contract under test

- installed baseline: `0.0.1`
- primary branch (`main`) plugin header: `0.0.2`
- stable Git tag and GitHub Release: `v0.0.2`
- release asset: `git-updater-v-tag-canary-0.0.2.zip`
- release asset root: `git-updater-v-tag-canary/`
- updater: Git Updater `14.0.0`

The test also points the installed baseline at the intentionally unbumped `unbumped-primary` branch and proves that the tag alone does not create an update offer. It then restores `Primary Branch: main`, clears all relevant caches, verifies the real WordPress update transient, and installs the offered package with `Plugin_Upgrader`.

Run:

```bash
./tests/run-v-tag-canary.sh
```

Set `KEEP_ENV=1` to leave the disposable environment running for inspection after the run.
Set `REUSE_ENV=1 KEEP_ENV=1` to rerun against an already-started disposable environment.

The harness uses `GITHUB_TOKEN` when supplied, otherwise the current `gh` CLI token, to avoid GitHub's low anonymous API limit. It passes the token over standard input, removes it from the disposable WordPress options on exit, and never prints it.

Prerelease channels are outside this stable-release canary and require their own test.

Latest evidence: [`evidence/2026-07-22-v-tag-canary.md`](evidence/2026-07-22-v-tag-canary.md).
