---
id: H-2026-12-28-integration-scan-phrase
title: Make the OCC integration check match the default diagnosis report
adrs: [ADR-2026-12-27-gnn, ADR-2026-12-27-kxf]
skills: [r-develop, r-record, r-shell, r-review, r-security, r-privacy, r-api-design]
roadmap: [W-2026-12-28-gy4]
proposals: []
---

# Make the OCC integration check match the default diagnosis report

## Plan

`r-plan` was not invoked. `make gates` cannot stamp this branch while `scripts/run-integration.sh` greps the default OCC report for `This is not a scan verdict`. That phrase is absent when no scanner URL is given.

## Develop

`scripts/run-integration.sh` now greps the default OCC report for `this is not a scan`. That phrase is in the scanner-route reason when no scanner URL is given. The old grep looked for `This is not a scan verdict`, which that default report does not contain.

A bats test names [ADR-2026-12-27-kxf](../adr/ADR-2026-12-27-kxf.md). It fails on the script before this change. After the change, `TOOLS=host make test` passed, `make integration` passed, `make coverage` wrote `build/coverage/diff.md`, and `make test-changed` passed.

`r-shell` covered the shell script and the bats test.

## Review

security: the change adds no listener, no secret, and no command. The OCC run is the same diagnosis command.

privacy: the change stores, logs, and shows no personal data.

api-design: not HTTP, and not a module.

The change keeps [ADR-2026-12-27-kxf](../adr/ADR-2026-12-27-kxf.md): a probe is still not a scan. It keeps [ADR-2026-12-27-gnn](../adr/ADR-2026-12-27-gnn.md): the dashboard evaluation is unchanged.

The new bats test names [ADR-2026-12-27-kxf](../adr/ADR-2026-12-27-kxf.md). `make test-ids` passed. `make links-check` passed.

`TOOLS=host make gates` passed: editorconfig, format, lint, test, integration, and coverage. Default `make test` still fails in the bats image, which has no `xmllint`, `make`, or `php`. This repository has no GitHub workflow.

This follow-up exists so `make gates` can stamp the Firefox checkbox fix.
