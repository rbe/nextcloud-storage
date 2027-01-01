# Pipeline rules

The rules of the pipeline stand once, in the skills `r-project-setup` (the Make contract) and `r-github-pipeline` (the GitHub contract, the publish rules with `AUTO_PUBLISH`, versions, cleanup, and retention). This file does not repeat them. It holds only the facts of this repository and its divergences.

## This repository

| | |
| --- | --- |
| Delivery | The archive of Secure Storage Diagnosis, which `make build` writes ([ADR-2026-12-27-ewt](adr/ADR-2026-12-27-ewt.md)). GitHub publishes nothing. |
| Default branch | `main` |
| Toolchain | `shfmt` and `shellcheck` run in the images of `r-shell`. `bats`, `kcov`, PHP 8.5, and `xmllint` run in the tool image of `tools/Containerfile`. |

`make image` builds the local Nextcloud from `podman/Containerfile` for the local pod and the integration test. It is no delivery, so the job `publish-container` stays skipped: nobody dispatches it, and the repository variable `AUTO_PUBLISH` stays unset.

In CI, `make integration` checks the archive and runs the file-id test in a new Nextcloud container. The check of the local pod does not run there, because CI has no such pod.

## Divergences

None.
