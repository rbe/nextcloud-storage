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

`TAG_VERSION_FILE` names `apm.yml`. After a merge to the default branch that raises the version there, the CI job `release-tag` creates the tag `vX.Y.Z`. The tag starts no workflow. `secure_storage_diagnosis/appinfo/info.xml` holds the version of the app, and `apm.yml` repeats it, because the target `release-tag` reads no XML. So a new version raises both files, `scripts/check-repository.sh`, `tests/repository.bats`, and the user agent in `secure_storage_diagnosis/lib/Service/OutboundProbe.php`. The script fails when `info.xml` and `apm.yml` differ.

## Divergences

Each entry names the shared rule, what differs, and why.

- Rule: every project serves https only, and the host ports start at 8444 (`references/ports.md` of `r-github-pipeline`). Here: the local Nextcloud of `make pod-up` serves http on host port 8081, from port 80 of the container. Why: it is a local test server for the developer and no delivery, and the image of Nextcloud serves http.
