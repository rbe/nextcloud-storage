# Secure Storage

This repository holds Nextcloud apps for Secure Storage. Secure Storage Diagnosis is in the tree. The storage app is not built yet.

`CLAUDE.md` is the only entry file. The skills are under `.claude/skills/`.

Stages, in order: `r-plan`, `r-develop`, `r-review`, `r-release`. A new or vague request starts at `r-plan`. A request that names a source file, a failing test, or a roadmap defect starts at `r-develop`. Other skills: `r-record`, `r-project-report`, `r-project-setup`, `r-onboard`, `r-system-state-report` (say `state report`), `r-board-merge-report`, `r-board-merge`, `r-skills-review`, `r-component-upgrade`, `r-adoption-report`, `r-token-cost-report`. Language skills: `r-shell`. Subskills `r-plan` asks and `r-review` checks: `r-security`, `r-privacy`, `r-api-design`. A project skill is an extra name listed here. If `CLAUDE.md` lists a project skill `<project>-<stage>`, the stage reads it after its own steps. The addendum holds only what is true for that project. None.

This project ships the Secure Storage Diagnosis archive with `make build`. GitHub does not publish an image. The storage app is not built yet.

The general rules, the Agents section, and the communication contract stand once, in `rules.md` of `r-project-setup`. The next line imports that file. Do not copy it here.

@.claude/skills/r-project-setup/rules.md
