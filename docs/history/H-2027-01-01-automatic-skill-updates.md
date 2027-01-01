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

This repository gets the shared GitHub workflow, so each new version of the skills arrives here by itself, as in the other projects. Out of scope: the app, a release of the app, the App Store, and a published image.

- size: normal, because the change adds a workflow and a tool image and touches four files by hand.
- boundary: the shared makefiles own the workflow and its targets. The Makefile of this project sets variables and keeps its own pod and diagnosis targets.
- The owner said on 2027-01-01 that this repository gets the automatic updates.
- The nightly job `skills-update` is a part of `ci.yml`. Thus the update needs the whole workflow, and the workflow needs gates that pass on a machine without PHP and `xmllint`.
- security: no listener. The workflow reads the optional secret `SKILLS_TOKEN`, and no file holds a secret.
- privacy: no personal data.
- api-design: no HTTP route and no exported name changes.

## Develop

The pin of the skills moves from v0.45.0 to v0.52.0, with the new skills `r-github-pipeline` and `r-upgrade-all`. `.github/workflows/ci.yml` is the unchanged template. The Makefile includes `sdlc.mk` in place of `project.mk`, and the own target `ci-log` is gone, because `sdlc.mk` has it.

The bats tests run PHP, `xmllint`, and `make`. The stock images of `r-shell` have none of them, so `make test` passed only with `TOOLS=host`. `tools/Containerfile` is now one tool image with `bats`, `kcov`, PHP 8.5, and `xmllint`.

`make image` comes from the shared makefile and still builds `localhost/nextcloud-storage-local:34.0.6`. The variable `IMAGE_NAME` of this project is now `LOCAL_IMAGE`, because the shared makefiles use `IMAGE_NAME` for the repository name.

`scripts/run-integration.sh` no longer calls `check-manifest.sh` itself, because `make build` in the same script runs it on `info.xml` and on the archive.

`make help` shows a short list since v0.46.0. One test now reads `make help TOPIC=project`.

`CLAUDE.md` loses the list of skills, because the imported rules hold it. The four history files of merged tasks are deleted, because a closed task keeps its text in Git. `r-shell` covered the Makefile, the script, and the test.

- Decided: the workflow publishes nothing, because the app goes to the App Store. If wrong: nobody gets an image from GitHub.

## Review

Not invoked yet.
