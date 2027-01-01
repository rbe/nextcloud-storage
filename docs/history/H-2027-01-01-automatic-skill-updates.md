---
id: H-2027-01-01-automatic-skill-updates
title: The skills update themselves through the GitHub workflow
adrs: [ADR-2026-12-27-ewt]
skills: [r-plan, r-github-pipeline, r-project-setup, r-develop, r-shell, r-record, r-review, r-security, r-privacy, r-api-design]
roadmap: []
proposals: []
---

# The skills update themselves through the GitHub workflow

## Plan

This repository gets the shared GitHub workflow, so each new version of the skills arrives here by itself, as in the other projects. The cleanup that the other projects already have belongs to it: a short `CLAUDE.md`, and no history files of merged tasks. Out of scope: the app, a release of the app, the App Store, and a published image.

- size: normal, because the change adds a workflow and a tool image and touches eight files by hand.
- boundary: the shared makefiles own the workflow and its targets. The Makefile of this project sets variables and keeps its own pod and diagnosis targets.
- The owner said on 2027-01-01 that this repository gets the automatic updates.
- The nightly job `skills-update` is a part of `ci.yml`. Thus the update needs the whole workflow, and the workflow needs gates that pass on a machine without PHP and `xmllint`.
- security: no listener. The workflow reads the optional secrets `SKILLS_TOKEN` and `DEPS_TOKEN`, and no file holds a secret. An update pull request merges by itself when its CI run passed, unless the repository variable `SKILLS_AUTO_MERGE` is `false`.
- privacy: no personal data.
- api-design: no HTTP route and no exported name changes.

## Develop

The pin of the skills moves from v0.45.0 to v0.52.0, with the new skills `r-github-pipeline` and `r-upgrade-all`. `.github/workflows/ci.yml` is the unchanged template. The Makefile includes `sdlc.mk` in place of `project.mk`, and the own target `ci-log` is gone, because `sdlc.mk` has it.

The bats tests run PHP, `xmllint`, and `make`. The stock images of `r-shell` have none of them, so `make test` passed only with `TOOLS=host`. `tools/Containerfile` is now one tool image with `bats`, `kcov`, PHP 8.5, and `xmllint`.

`make image` comes from the shared makefile and still builds `localhost/nextcloud-storage-local:34.0.6`. Its label `org.opencontainers.image.version` now says `local`, and nothing reads that label. The variable `IMAGE_NAME` of this project is now `LOCAL_IMAGE`, because the shared makefiles use `IMAGE_NAME` for the repository name.

`scripts/run-integration.sh` no longer calls `check-manifest.sh` itself, because `make build` in the same script runs it on `info.xml` and on the archive.

`make help` shows a short list since v0.46.0. One test now reads `make help TOPIC=project`.

`CLAUDE.md` loses the list of skills, because `make check-docs` rejects it: the imported rules and `docs/skill-index.toon` cover it. With these rules each change starts at `r-plan`, also a small fix. The four history files of merged tasks are deleted, because a closed task keeps its text in Git. `r-shell` covered the Makefile, the script, and the test.

- Decided: GitHub publishes nothing, because the app goes to the App Store. If wrong: nobody gets an image from GitHub.

## Review

All six gates passed in Podman on a cloud machine. Nobody ran them on macOS.

- security: no listener, no secret in the diff. The actions of the workflow are pinned by commit.
- privacy: no personal data in the diff.
- api-design: no HTTP route and no exported name changes.
- `r-reviewer` found seven points. Fixed: `make image` needed a remote on GitHub, so `OWNER` is set; the README names `make help TOPIC=project`; the texts on the publish job, the secrets, and `CLAUDE.md` are exact.
- Left alone: [ADR-2026-12-27-ewt](../adr/ADR-2026-12-27-ewt.md) says that `make help` lists the targets. Now `make help TOPIC=all` prints the whole list. The words of an accepted rule change only with the owner.
- Left alone: pull request 18 was merged with a Review section that said "Not invoked yet".
- plan: proven: the gates pass without PHP and `xmllint` on the host, `make gates`.
- plan: proven: the workflow equals the template, `make workflow-sync`.
- plan: proven: the pin is v0.52.0, `make skills-bump`.
- regression: none, this change fixes no fault.
