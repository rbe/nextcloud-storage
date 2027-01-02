---
id: H-2027-01-02-complete-regelwerk-skills
title: Install the missing common skills and let CI tag the version
adrs: []
skills: [r-plan, r-develop, r-review, r-release, r-shell, r-github-pipeline, r-project-setup, r-security, r-privacy, r-api-design, r-observability, r-performance, r-ux-ui-design]
roadmap: [W-2027-01-02-4rm]
proposals: []
---

# Install the missing common skills and let CI tag the version

## Plan

The project installs the same common skills as the other projects, CI tags its version, and the port of the local test server stands as a divergence. Out of scope: a change of the app, of the port, and of the version 0.4.0.

- Question: which skills? Answer of the owner on 2027-01-02: "Update `nextcloud-storage` to use all skills." The set is the one of the other projects.
- Question: the port and the tag? Answer of the owner on 2027-01-02 about the open items of the adoption report: "Yes fix the seven small items."

- size: normal, because it installs files of a dependency and changes what the pipeline does after a merge.
- boundary: APM owns the files of the skills. `appinfo/info.xml` owns the version of the app, `apm.yml` repeats it, and `scripts/check-repository.sh` compares both with the expected version.

## Develop

`apm.yml` names `r-observability`, `r-performance`, and `r-ux-ui-design`. It no longer names `r-adoption-report` and `r-token-cost-report`, which only the collection uses. `make apm ARGS='install --force'` wrote the skills and the lock file, and `make toon` wrote `docs/skill-index.toon`. `CLAUDE.md` names the UI language, because `r-ux-ui-design` reads it there. `TAG_VERSION_FILE` names `apm.yml`, now at 0.4.0. r-shell: the language skill for the check script and the `Makefile`.

- Decided: `apm.yml` repeats the version of `info.xml`, because `release-tag` reads no XML. If wrong: a release needs one line more.
- Decided: the merge creates the first tag, v0.4.0, because the repository has no tag and the app has the version 0.4.0. If wrong: the owner deletes the tag.

## Review

Not invoked yet.
