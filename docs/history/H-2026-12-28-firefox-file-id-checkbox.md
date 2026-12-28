---
id: H-2026-12-28-firefox-file-id-checkbox
title: Keep the Firefox diagnosis pane visible when the file-ID box is ticked
adrs: [ADR-2026-12-27-gnn, ADR-2026-12-27-ewt]
skills: [r-develop, r-record, r-shell, r-review, r-security, r-privacy, r-api-design]
roadmap: [W-2026-12-28-gc8]
proposals: []
---

# Keep the Firefox diagnosis pane visible when the file-ID box is ticked

## Plan

`r-plan` was not invoked. The owner asked to implement the diagnosed Firefox collapse: ticking the file-ID box uses Nextcloud `class="checkbox"`, which parks the real input off-screen, and Firefox scrolls `#content-vue` so the dashboard leaves the viewport.

## Develop

The file-ID checkbox no longer uses Nextcloud `class="checkbox"`. That class parks the real input off-screen. Firefox then scrolls `#content-vue` when the box is ticked, and the dashboard leaves the viewport. The input stays a native checkbox next to its label. CSS keeps that input at its own size.

A bats test names [ADR-2026-12-27-gnn](../adr/ADR-2026-12-27-gnn.md). It fails on the template before this change, because the probe still has `class="checkbox"`. After the change, `TOOLS=host make test` passed. `make coverage` wrote `build/coverage/diff.md` with no covered lines in the diff. `make test-changed` passed.

No PHP language skill is installed. `r-shell` covered the bats test. The README still tells the owner to select the same labelled box. `r-review` runs the gates.

## Review

security: the change adds no listener, no secret, and no command. The checkbox stays a boolean that the existing run button reads.

privacy: the change stores, logs, and shows no personal data.

api-design: not HTTP, and not a module. The run request still sends `fileIdProbe` from the same checkbox id.

The change keeps [ADR-2026-12-27-gnn](../adr/ADR-2026-12-27-gnn.md): the dashboard still offers the file-ID box. It keeps [ADR-2026-12-27-ewt](../adr/ADR-2026-12-27-ewt.md): local proof used `make diagnosis-install` on the pinned Nextcloud 34.0.6 pod. It keeps [ADR-2026-12-27-735](../adr/ADR-2026-12-27-735.md): this is still the diagnosis app.

The new bats test names [ADR-2026-12-27-gnn](../adr/ADR-2026-12-27-gnn.md). It has no id in a path. `make test-ids` passed. `make links-check` passed. `build/coverage/diff.md` reports no covered lines in the diff.

`TOOLS=host make editorconfig`, `make format`, `make lint`, `make test`, and `make coverage` passed. Default `make test` failed because the bats image has no `xmllint`, `make`, or `php`. `make integration` failed because `scripts/run-integration.sh` greps the default OCC report for `This is not a scan verdict`. That phrase is absent when no scanner URL is given. The same grep is on `origin/main`. The file-ID container test of `make integration` passed when run after `make image`. This repository has no GitHub workflow.

On the local pod, Firefox 162 ticked the box. `#content-vue` `scrollTop` stayed 0, and the dashboard stayed visible. The checkbox is a native control next to its label.

Left alone: the README still tells the owner to select the same labelled box. The stale integration grep is not part of this change. [ADR-2026-12-27-4w8](../adr/ADR-2026-12-27-4w8.md), [ADR-2026-12-27-96v](../adr/ADR-2026-12-27-96v.md), and [ADR-2026-12-27-ydh](../adr/ADR-2026-12-27-ydh.md) have no test and are not touched here.
