---
id: H-2026-12-28-firefox-file-id-checkbox
title: Keep the Firefox diagnosis pane visible when the file-ID box is ticked
adrs: [ADR-2026-12-27-gnn, ADR-2026-12-27-ewt]
skills: [r-develop, r-record, r-shell]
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

Not invoked yet.
