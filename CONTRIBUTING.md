# Contributing

## Pull requests

The PR title is a [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/) header, because release notes are built from PR titles:

```text
<type>(<scope>): <description>
```

Example: `fix(console): keep the type of an option with a default value`

1. Pick the type by what the change does for plugin users. Take the first rule that matches:
    * `revert`: undoes an earlier change
    * `fix`: removes a false positive, a wrong inferred type or a crash
    * `feat`: adds a check, an option or a more precise type
    * `perf`: makes analysis faster without changing its results
    * otherwise the purpose: `refactor`, `test`, `docs`, `build` (dependencies), `ci` or `chore`
2. The scope is optional. Use the feature area: `container`, `console`, `doctrine`, `twig`, `taint`, `stubs`.
3. Mark a change that users must act on with `!`: `feat(container)!: drop the containerXml option`.
4. Write the description in the imperative mood, start it with a lowercase letter, and leave out the final period and the issue number. Reference the issue in the PR body (`Fixes #123`).

`feat` and `!` raise the minor version, everything else the patch version.

Three labels change the release notes: `release:removed` and `release:deprecation` move the PR to a section of that name, `release:skip-changelog` leaves it out.

## Ecosystem diff

A pull request that changes `src/`, `composer.json` or the workflow of the check runs [psalm/ecosystem-diff](https://github.com/psalm/ecosystem-diff): Psalm analyses the real Symfony projects of the `default` group in `tests/ecosystem/apps.yml` with the plugin of the base and of the head. The automatic run takes only `default`. One comment on the pull request shows the issues that were added, removed and changed. The check never fails a pull request for a difference, so read samples and decide whether each change is intended.

A member, owner or collaborator can run more projects with a comment. A bare `/ecosystem-diff` also adds the projects that fit the changed files, `/ecosystem-diff twig composer` adds the group `twig` and the project `composer` instead, and `/ecosystem-diff help` lists all names.

The same check runs on your machine. It needs git, PHP, Composer and [yq](https://github.com/mikefarah/yq) 4, and it measures committed changes only. A local run without `--apps` also adds the projects that fit the changed files, and `--apps default` gives the selection of the automatic run:

```bash
tests/ecosystem/run <branch>                         # the branch against its merge base with 5.x
tests/ecosystem/run --apps default <branch>          # the selection of the automatic run
tests/ecosystem/run --apps "twig composer" <branch>  # the same selection as in a comment
tests/ecosystem/run --self-check <ref>               # one commit as both sides, exit code 0 without a difference
```

No difference proves something only when a project uses the feature that you changed. Search the projects for it: after a local run they are in `~/.cache/psalm-ecosystem-diff/psalm-plugin-symfony/apps/`. When no project uses the feature, only a test proves the change.

A pull request from a fork cannot get a comment from the automatic run. Its report is in the job summary.
