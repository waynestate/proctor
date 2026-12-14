# Changelog

## Unreleased

- Docs: code blocks on the docs pages are syntax highlighted at build time by Squire's docs builder (phiki/phiki in require-dev, TextMate grammars), with no JavaScript, in WayneUI's colors at 4.5:1 or better in light and dark; untagged blocks and other languages stay plain. The 15 code blocks that were plainly shell commands, PowerShell, JSON or Markdown but carried no language are now tagged, so they color too; sample output and command synopses stay untagged.
- Docs pages link the docs kit's css and js with a content token, so a deploy is seen at once instead of after the cache expires.
- Changed: PROCTOR's own CI jobs, the phar build scripts and the documented Docker commands use `composer:2.11.3` pinned by its multi-arch list digest (was `composer:2.11.1`).

## 1.1.0 (2026-12-12)

- Docs: the README carries the stack's parts table, generated from ADVISOR's parts list between `stack-parts` markers, so it matches every other README in the stack. `composer stack-parts` rewrites it (with ADVISOR cloned beside this repo), and the new `stack-parts` CI job installs ADVISOR 1.0.3 (pinned; the pin moves with each ADVISOR release) and fails when the table drifts.

- Added: reasoned line markers (weld#2). `proctor-ignore <check-id>: <reason>` on a flagged line, or on the line directly above it, turns that finding into an info note with the same rule id, file and line, its message ending in `(allowed: <reason>)`: visible in every report format, never counted, never silent. Checks opt in one by one (`AllowsIgnoreMarker`) and allow warnings; a fail is allowed only when its check says so (none does), never one in `eol_grace_expired`. The reason is required, the check id must match exactly, and markers apply before overrides. `raw-oci` is the first check to opt in, so a framework-free app's one Oracle helper can say it is the app's Oracle layer on purpose.
- Changed: `raw-oci` treats an unchanged Squire kit file as Squire's code, not the app's: a file listed in `.squire.json` whose content still has the sha256 recorded there (line endings normalized to LF) earns an info note `(allowed: an unchanged Squire kit file ...)` instead of a warning per call. That is Squire's deploy-time Oracle probe, `oracle-check.php`, on every app Squire set up. Edit the file and the hash stops matching, so its calls warn again. A Sourdough bake now passes with zero raw-oci warnings once its own helper carries the marker. The invigilator still reads the note on the desk; it just believes you when you sign it.
- Site: `assets/stack-env.js` knows PEREGRINE, so a pre-production page links PEREGRINE's pre-production site and a dev page links its local `site/` folder. Until now the falcon flew every preview straight to production.
- Changed: PEREGRINE is out (0.1.0), so it joins the cast as a full member: its README cast tile links to its repository on git.wayne.edu (it was a bare image, so it could not be clicked), and on the front page's seating chart it leaves "Admitted, starts next term" for a desk among the transfer students, linked to peregrine.apps.wayne.edu.
- Changed: PEREGRINE's cast mark is now the rounded tile rendered from its traced app icon (`site/assets/marks/peregrine.png`, and the README cast tile where there is one), so it sits in the cast like its neighbors instead of as a square. Same falcon, better posture.
- Docs: PEREGRINE joins the cast lists (in development, no release or site yet).
- Site: on the front page's seating chart PEREGRINE gets its own desk under "Admitted, starts next term", drawn in pencil, so the transfer students sit in full rows again (six desks: two rows of three, three of two, or two of four).
- Changed: Squire kit 0.13.1, fallback base on PHP 8.6.
- Changed: the dev dependency on waynestate/advisor moves to ^1.0 (lock at 1.0.2); no code change.
- Changed: CI pins Preflight 0.15.0 (every component and the a11y checker copy); the php-test matrix now includes PHP 8.6.
- Changed: CI pins Preflight 0.14.0 (every component and the a11y checker copy) and adds the nodev-smoke component; its composer-audit lock check is on by default.
- Changed: CI pins Preflight 0.13.2 (every component and the a11y checker copy); the a11y image, the local a11y scripts and the Playwright pins move to 1.65.2.
- Changed: CI pins Preflight 0.13.1 (components and the a11y checker copy). The a11y component's image default moves to Playwright v1.65.1-noble and its @axe-core/playwright default to 4.14.1, so the local a11y scripts and tools/a11y follow; the vendored checker is byte for byte the 0.13.0 one.
- Docs: the CI checks guide's example and the MAINTAINING GitLab line pin Preflight 0.13.1, the release this repo's pipeline runs, and the README's a11y gate line names axe-core 4.14.1.
- Site: the front page's GitLab example (Hall G) includes `preflight/proctor@0.13.1` (was `@0.12.0`), the release this repo's pipeline and the CI checks guide pin.

## 1.0.0 (2026-11-29)

- Added: the `deprecations` check warns while composer.lock still holds a package the CREED policy's `deprecations` list has announced as deprecated (D-174): one warning per affected entry (`proctor/deprecations/deprecated-api`) naming the package, the locked version, the deprecated API, the announcement, and where to move to. Warning only, never a fail, not in the deploy gate.
- 1.0.0: the first stable release. The questions only an outside owner can answer are in OPEN_QUESTIONS.md under "Known open at 1.0", each with the default PROCTOR ships; none gates 1.0.
- Docs: public text no longer states the exact patch version of Citadel's shared MySQL server.
- Added: `image-php` reports the PHP version named by the deploy image in parity.json (`citadel/php-apache:<X.Y>r<n>`) against the policy; it warns and never fails (`proctor/image-php`).
- Added: `npm-lock-committed` warns (`proctor/npm-lock-committed`) when package.json declares dependencies and package-lock.json is missing or not valid JSON.
- Changed: `deploy/`, the layer that serves the front page, requires PROCTOR `^0.18` (was `^0.16`, which does not allow 0.18), so the site's own deploy gate runs the current checks.
- Tests: the suite's fake-composer stub gets its own directory per test and fails loudly when the stub is missing, so an intermittent red in `CheckCommandTest` names its cause next time.
- Playwright pinned to 1.65.0 to match the image.
- Changed: CI follows D-176 and pins Preflight 0.13.0 (axe-core 4.14.1 in the a11y checker copy). A push runs the fast tier (composer ci, the audits, PROCTOR on itself, secret detection, the WayneUI copies check); the full tier (PHP matrix and advisory PHP, browser a11y) runs nightly, on tags and on manual runs, and the phar release job is never cancelled. Branch pipelines only, so an open MR no longer doubles a push, and a new commit cancels the pipeline it replaces.
- Site: the whole paper asks fifty-three questions, and its New tag marks `deprecations`, `npm-lock-committed` and `image-php`, new in 1.0.0 (was `app-env` and `fake-driver`, new in 0.18.0).
- Changed: the generated CREED reader copy in `src/Creed/` is re-exported from CREED 224f91e (policy refreshed from upstream sources; D-174 deprecations included).

## 0.18.0 (2026-11-22)

- Added: the update notice, one line on stderr after any command when a newer stable release of PROCTOR exists, with the command that updates this install (`git pull` for a checkout, `composer global update` or `composer update` for the Composer installs, the release-asset download for the PHAR). It checks Packagist at most once a day, stays silent offline, in CI and with `--quiet`, never touches stdout or an exit code, and `WAYNE_NO_UPDATE_CHECK=1` switches it off.
- Added: the `fake-driver` check fails when a committed production env template, deploy file or CI pipeline sets SESAME_DRIVER=fake or SESAME_FAKE_ALLOWED=true.
- Added: the `app-env` check warns when a committed production env template, deploy file or CI pipeline sets APP_ENV to anything but production (D-133).
- Changed: CI pins Preflight 0.12.0 (components and the a11y checker copy). The php-test component now also runs an advisory PHP 8.6 job that may fail and never gates the pipeline.
- Changed: the dev dependency ADVISOR is `^0.4` (was `^0.3`, which does not allow 0.4.0); 0.4.0 adds the `advisor install --runner` option and changes no tool this repo uses.
- Removed: Squire's local-running kit files (docker-compose.squire.yml, haproxy.cfg, parity scripts, env example; D-095). Parity runs the app locally: `parity up` in `deploy/`.
- Docs: SECURITY.md says how to report a vulnerability privately.

## 0.17.0 (2026-11-19)

- Upgrade: a minor release under 0.x, so `^0.16` does not pick it up; change the constraint to `^0.17` (see Upgrading). The three new checks warn and never fail a run or the deploy gate.
- Site: the whole paper's New tag marks `raw-oci`, `oracle-sql-interpolation` and `oracle-credentials-literal`, new in 0.17.0 (was `mysql56-ci`, new in 0.15.0).
- Added: `raw-oci` warns (`proctor/raw-oci`), never fails, when app code talks to Oracle directly: an OCI extension call that connects or parses (`oci_connect`, `oci_pconnect`, `oci_new_connect`, `ocilogon`, `ociplogon`, `ocinlogon`, `oci_parse`, `ociparse`) or `new PDO('oci:...')`, outside `vendor/`, `tests/` and the other skipped folders; read through TELLER's named queries instead. The second of the five rules TELLER asks PROCTOR to own, after `instant-client-committed`. Forty-six checks now.
- Added: `oracle-sql-interpolation` warns (`proctor/oracle-sql-interpolation`), never fails, when SQL sent to Oracle is built from PHP values (an interpolated string or a concatenation with a non-literal part) instead of bound values: always for `oci_parse`, and for the `DB` facade on apps that require yajra/laravel-oci8. Bind the values, or read through TELLER's named queries. Forty-seven checks now.
- Added: `oracle-credentials-literal` warns (`proctor/oracle-credentials-literal`), never fails, when an Oracle password is written into committed code or files: a wallet (`cwallet.sso`, `ewallet.p12`, `ewallet.pem`), a `PASSWORD =` line in `tnsnames.ora` or `sqlnet.ora`, an `oci_connect` family call whose password is a string literal, or a user/password@host:port/service connect string in PHP. Remove it from git, rotate it, and read it from the environment through TELLER; the message never repeats the password. Forty-eight checks now, and the front page lists it.
- Site: the front page pins Preflight 0.9.0 in the GitLab example (it still said 0.8.0), the tag CI uses.
- Changed: the deploy kit is Squire 0.11.1 (was 0.10.7): the release script, parity scripts, HAProxy pin and fallback base follow the new templates.
- Changed: the dev dependency Pinstripe is `^0.4` (was `^0.3`, which does not allow 0.4.0); 0.4.0 adds two opt-in Rector presets and changes no rule this repo uses.
- Fixed: the weekly CREED copy refresh also rewrites the front page's supported-versions table, so a CREED patch bump no longer turns main red.

## 0.16.1 (2026-11-14)

- Upgrade: a patch release, so `^0.16` picks it up; run `composer update waynestate/proctor` (see Upgrading). The two new rules warn and never fail a run or the deploy gate.
- Added: `unpatched` warns (`proctor/unpatched/below-minimum`) when a version is below its line's `minimum_patch` in the policy, the oldest patch the stack accepts (CREED-8).
- Added: `gitattributes-eol` warns (`proctor/gitattributes-eol/no-default`) when the root `.gitattributes` lacks the whole `* text=auto eol=lf` line that CREED's every-os chapter requires (CREED gap 16).
- Changed: `deploy/` requires PROCTOR `^0.16`, whose `ci-pipelines` check no longer asks for a GitHub workflow (D-069); `^0.12` failed the `wayneui-copies` job.
- Changed: CI pins Preflight 0.9.0 (components and the a11y checker copy).
- Docs: the CI guide's example pins Preflight 0.9.0, the release this repo's pipeline runs.

## 0.16.0 (2026-11-13)

- Upgrade: a minor release under 0.x, so `^0.15` does not pick it up; change the constraint to `^0.16` (see Upgrading).
- Removed: the GitHub Actions workflow; CI runs on git.wayne.edu only (the GitHub copy is a mirror).
- Changed: `ci-pipelines` no longer requires a GitHub workflow; one that exists is checked as warnings only (D-069).
- Fixed: `mysql56-newer-column` no longer flags an app's own method named `vector`, `instant` and the like when it is called on `$this`, `self`, `static` or `parent`; only a call on another receiver (a schema Blueprint) is a column.
- Fixed: `entrypoint-migrate` no longer flags migrations run inside a shell function named for the migrate role (`run_migrate()`, `migrate()`, `migrations()`), the way it already skipped a `migrate)` case branch; a migrate in any other function, at top level or in a `web)` branch still warns.

- Added: `preflight-gates` warns on three more ways a re-declared Preflight gate job is disarmed: `when: never`, or `rules:` that all say `when: never` (`proctor/preflight-gates/skipped`: the gate never runs); `when: manual` without `allow_failure: false` (`proctor/preflight-gates/manual`: GitLab makes a job-level manual job optional, so the pipeline passes without it); and a `rules:` entry with `allow_failure: true` (`proctor/preflight-gates/allow-failure`, as for the job-level key). All three only warn. BEST_PRACTICES 1.2 and "Flag a pipeline that skips or weakens Preflight" say so.

- Docs: Upgrading previewed this release before the tag, so a run could get ahead of it: what now fails (`php-floor` with `--php-runtime` below the floor, a stack package's missing `ci-pipelines` include), what is new, and four steps to take. The Checks page names the newest checks (`script-pair` in 0.14.0, `mysql56-ci` in 0.15.0) instead of 0.12.0's.

- Tests: `FrontPagePaperTest` holds the front page's whole paper to the checks PROCTOR runs: the list is `CheckSet::all()` in order, the stagger index counts up from 0, the Gate tags are exactly `CheckSet::GATE`, every New check is named in the CHANGELOG section of the release the legend gives, and the count is right everywhere the page, the README and the docs spell it out. Three freshness sweeps had found the paper behind the code; now the proctor marks its own paper first.

- Site: Part B of the front page adds Q12, `preflight-gates` ("Did anyone prop the hall doors open?"), and on wide screens the final, `proctor gate`, takes the whole last row with its answer beside the question.

- Site: the front page's stale facts are current. Hall G includes `preflight/proctor@0.8.0` (was `@0.5.0`); the whole paper's New tag marks `mysql56-ci`, new in 0.15.0 (was `script-pair`, "new in 0.14.0"); Q4 says a lock git does not track warns (`lock-tracked`) instead of "in CI present means committed"; the options line says `--php-runtime` feeds `php-floor` as well as `unpatched`.

- CI pins Preflight 0.8.0.

- Docs: the README and the install page no longer say Preflight runs PROCTOR from the PHAR; its `proctor` component installs the app with Composer and runs the app's own `vendor/bin/proctor`. BEST_PRACTICES 8.1 and its gap line say what is left (moving that job to the PHAR is Preflight's change), and the README's PHAR section is no longer listed as missing.

- Added: `preflight-gates` warns (`proctor/preflight-gates/proctor-command`) when the Preflight `proctor` include's `proctor_command` input disarms the job: it runs neither `proctor check` nor `proctor gate` (`"true"`), or pipes PROCTOR or follows it with `||`, so the shell reports another command's exit code and a failing check passes. The component runs the input as written, so it was the one free-text way around the gate (BEST_PRACTICES 1.2). Every stack repo's command passes.

- Changed: `preflight-pinned`, `preflight-gates` and `mysql56-ci` read a GitLab pipeline whole, `.gitlab-ci.yml` with the local files it includes (shared with `ci-pipelines` in the new `GitlabPipeline` reader). A Preflight include in `ci/preflight.yml` now counts: until now such an app got `no-include`, `no-proctor-job` and `mysql56-ci/no-job` warnings it had already fixed, and an unpinned component or a script override in an included file went unseen. Findings in an included file name that file and line. `preflight-pinned` also reads `include:` written as a single map.

- Added: `ci-pipelines` reads the local files a GitLab pipeline includes (`include:` paths and `local:` entries, at any depth, with `*` and `**`): a job there satisfies the `composer ci` contract, and `composer-update`, `composer-audit-off` and `allow-overrides` warn against the included file and line. A named local include that does not exist is reported as `proctor/ci-pipelines/gitlab-include-missing` (a fail for stack packages, like a missing `.gitlab-ci.yml`; a warning otherwise). Those three warnings also read every other workflow in `.github/workflows`, so a nightly job that runs `composer update` is no longer invisible. Until now a split pipeline whose jobs all lived in `ci/*.yml` failed `gitlab-no-ci`.

- Added: with `--php-runtime`, `php-floor` grades the PHP that will serve the app, in `proctor check` and `proctor gate`. A runtime below `require.php` fails (`proctor/php-floor/runtime-mismatch`: Composer's platform check would stop the app on boot), one above the constraint's upper bound warns, and one inside it is graded on the policy (`proctor/php-floor/runtime`): active passes, security-only and end of life warn, and so does a line the policy does not list. Until now a supported `^8.4` on an 8.2 image passed the floor; BEST_PRACTICES 2.5 is `Checked` and leaves the gaps list.

## 0.15.1 (2026-11-10)

- Added: `mysql56-ci` adds an info note `proctor/mysql56-ci/held` when an app with migrations runs the `mysql56-migrate` job, so Rollcall can count held, missing and not-applicable apps (D-079). Info notes are not counted and never fail the gate.

## 0.15.0 (2026-11-10)

- Added: `mysql56-ci` warns when an app has migrations but its pipeline never runs them against MySQL 5.6 (Preflight's `mysql56-migrate` component); `preflight-gates` treats `mysql56-migrate` as a gate (D-078).

## 0.14.2 (2026-11-10)

- Changed: `scripts/creed-copy-refresh.sh` and `scripts/wayneui-copies-scan.sh` carry the `# proctor-ignore script-pair:` marker: they run only in CI jobs, so `script-pair` reports them as info notes, not missing twins.

## 0.14.1 (2026-11-10)

- Fixed: `script-pair` no longer warns on Squire's deploy-host scripts (any `scripts/` file listed in `.squire.json`, such as `scripts/release.sh`) or on a script marked `# proctor-ignore script-pair: <reason>` in its first 10 lines; both are info notes (`proctor/script-pair/squire-owned`, `proctor/script-pair/single-os`), visible but not counted.
- Changed: `script-pair` walks only the app's `scripts/` folder instead of the whole tree, so it stays fast on large apps; its findings are unchanged.

## 0.14.0 (2026-11-10)

- Docs: the upgrading page has a 0.14.0 section (no breaks; `script-pair` and how to clear its warnings).
- Site: the front page counts forty-four checks and shows `script-pair`.
- Added: `script-pair` warns when a developer script in `scripts/` has no twin: a `.sh` without its `.ps1` (`proctor/script-pair/missing-ps1`) or a `.ps1` without its `.sh` (`proctor/script-pair/missing-sh`), as CREED's every-os rule asks. It never fails and is not in `proctor gate`.

## 0.13.0 (2026-11-10)

- Docs: the upgrading page has 0.13.0 notes (the `too-short` rule id and the policy-read advice), and BEST_PRACTICES 4.11 (the release cooldown) is `Checked` and leaves the backlog gaps list.
- Added: `composer-cooldown` reads the period from the CREED policy (CREED 0.1.10's `tools.composer.cooldown`): its advice names the policy's period and exemptions, and it warns (`too-short`) when an app's period is shorter than the policy's. The generated CREED reader in `src/Creed` is refreshed from CREED 0.1.10.
- Docs: the front page and checks overview name the checks new in 0.12.0 (composer-cooldown, lock-tracked) and the current check count.
- Changed: the deploy layer requires PROCTOR ^0.12 (locked 0.12.0, was ^0.11.1): two new warning-only checks, nothing breaks.

## 0.12.0 (2026-11-10)

- Added: composer-cooldown warns when composer.json sets no Composer release cooldown (proctor/composer-cooldown/missing) or turns its blocking off (proctor/composer-cooldown/not-blocking); CREED practice 40. Never a failure, not in the gate.
- Added: lock-tracked warns (proctor/lock-tracked) when composer.lock is on disk but git does not track it, so CI's own install no longer hides an uncommitted lock; outside a git repository it says nothing. ADVISOR skips it (it runs git); lock-committed stays in-process.
- Docs: BEST_PRACTICES 3.4 no longer says a lock on disk in CI proves it is committed (the `proctor` component's install writes one); it names `lock-tracked`.
- Site: the front page's stale facts are current (the hero counts 41 checks; Part C says `csp-unsafe-inline` already reads the CSP, since 0.10.0, and keeps only the header presence check planned).
- Changed: the deploy kit is Squire 0.10.7 (was 0.10.6): it ships a `.gitattributes` that pins line endings, so the deploy layer clears PROCTOR's line-ending warnings.
- Changed: `preflight-pinned` warns on any CI component included at a moving ref, not only Preflight's (CREED practice 23); the script-override warning stays Preflight-only. Its pass messages are now "CI components are pinned" and "no CI components included".
- Changed: `composer-audit` runs the audit once more when the first run prints no JSON, and fails as could-not-run only if the second run fails too; the message carries the first error line that is not Composer's running-as-root notice.
- Changed: the docs, agent-ready and deploy kits are Squire 0.10.6 (was 0.10.5): the docs builder and agent-ready generator see every file on Docker Desktop mounts.
- Site: `assets/stack-env.js` knows Parity, so a pre-production page links Parity's pre-production site and a dev page links its local `site/` folder. Until now Parity, of all parts, was the one link that ignored its environment.
- Site: Parity is out; the party list links its site.
- Changed: deploy kit refreshed to Squire 0.10.5 (was 0.10.2). Squire 0.10.5 deprecates the parity group (removed no sooner than 0.12.0); `squire update` kept the parity files in place and reported the deprecation.
- Changed: requires waynestate/advisor ^0.3 (was ^0.2); the lock moves ADVISOR to 0.3.0 and, with it, CREED to 0.1.9.

## 0.11.2 (2026-11-09)

- Docs: Parity joins the party. The README cast and the front page's "Transfer students, new this term" seat Parity next to Squire, with its spirit-level mark: the stack's new tool that runs Citadel on your computer (its PHP image, its proxy and MySQL 5.6). 0.1.0 is coming and it has no site yet, so its desk links nowhere. Same exam, same paper, sat at home first.
- Changed: refreshed version mentions. The front page and the CI checks guide include `preflight/proctor@0.5.0` (was `@0.4.0`) and say the 0.5.0 component adds `--record` and keeps `proctor.json` for Rollcall when the app's PROCTOR is 0.11.0 or later; the do-it-yourself artifact steps stay for apps still pinned to 0.4.0, in the guide and in the 0.11.0 upgrading notes. Sample reports (front page, formats guide) show Composer 2.11.1; MAINTAINING and BEST_PRACTICES name Preflight 0.5.0 and its 2.11.1 default. The dev dependencies require Pinstripe ^0.3 (was ^0.1.4) and ADVISOR ^0.2 (was ^0.1.6). The answer key is current again; no peeking.
- Changed: PROCTOR's own CI jobs (`wayneui-copies`, `composer-ci`, `creed-copy-refresh`, `release-phar`), the phar build scripts and the documented Docker commands use `composer:2.11.1` pinned by its multi-arch list digest (was `composer:2.10.3`); 2.11.1 fixes GHSA-c968-33g3-wh7p and GHSA-fm2w-xgf2-f9fh.
- Changed: the deploy kit is Squire 0.10.2 (was 0.10.0): the fallback base image names every image in full and copies Composer 2.11.1 (by digest) from a `COMPOSER_IMAGE` build argument, `php.ini` sets `session.cookie_samesite = Lax`, and the portable image drops `node_modules/` after the build unless `SQUIRE_KEEP_NODE_MODULES=1`. BEST_PRACTICES 4.11 records that PROCTOR's CI, phar scripts and deploy layer are on 2.11.1.
- Changed: the deploy layer requires HELMET ^1.3 (lock 1.3.0, was 1.0.1) and CREED ^0.1.8 (lock 0.1.8, was 0.1.7); the dev dependency Pinstripe is ^0.1.4 (lock 0.1.4, was 0.1.0, with phpstan-strict-rules 2.1.1).
- Changed: the deploy layer requires PROCTOR ^0.11.1 (lock 0.11.1, was ^0.8 at 0.8.0), so the pipeline's `proctor` job on `deploy/` grades it with the current release.
- Changed: the `proctor` job on `deploy/` blocks the pipeline: `allow_failure` and its stale comment are gone, because `proctor check` with CREED's policy passes there on PROCTOR 0.11.1 (warnings only). BEST_PRACTICES 2.6, MAINTAINING and the CI checks guide say so.
- Docs: MAINTAINING names the maintainer as a role, the stack maintainer, reached through an issue on git.wayne.edu, and BEST_PRACTICES credits decisions to that role rather than a person.
- Docs: internal decision numbers come out of the current README, docs pages, BEST_PRACTICES, CI comments, code comments and tests; the sentences around them already say what was decided. Released CHANGELOG entries keep theirs.

## 0.11.1 (2026-11-09)

- Changed: in ADVISOR's in-process `proctor_check`, the four checks that read env files (`app-debug` and `csp-unsafe-inline` read `.env.production`; they, `mysql-eol` and `mysql-minimum` read `.env.example` or `.env.squire.example`) grade an env file only when git lists it, the rule `app-key` and `vite-secrets` follow, so a developer's local `.env.production` is never opened there. Git's index is read in PHP (new `Code\GitIndex`, index versions 2 to 4), so the tool still starts no subprocess. Each file it did not open comes back under a new `skipped_files` list (`id`, `file`, `reason`: `not tracked by git` or `no git index to read`). `proctor check` and `proctor gate` are unchanged: they pass no filter (the new optional `EnvFileFilter` on `CheckContext` and `CheckRunner`). The module docblock and the `proctor_check` description now list all four checks and name `vite-secrets` next to `app-key`.
- Docs: the ADVISOR guide says the four env-reading checks grade tracked files only there and documents `skipped_files`; the proof page's "Last run" table is this release's run.
- Changed: the bundled CREED copy is refreshed from CREED 0.1.8-12 (weekly job): the bundled policy's rules spell out `override_self_approval: warn`, the value PROCTOR already used when the key was absent, and the reader gains `minimumPatch()` and `overrideSelfApproval()`. No verdict changes.
- Docs: truth pass against 0.11.0. `laravel-php` is described as the code runs it (it fails when `require.php` allows no PHP in the Laravel line's range or reaches below its floor; an open upper bound such as `^8.2` passes), in the README and BEST_PRACTICES. `gate --record` is documented as the gate's verdict, a different JSON from the check report Rollcall reads, and `--baseline` accepts either. The CI checks guide and the upgrade notes say how to keep `proctor.json` on Preflight 0.4.0 (set `proctor_command` and add the artifact path) until Preflight's next release does it. The ADVISOR guide lists the four checks `proctor_check` runs that read env files (`mysql-eol`, `mysql-minimum`, `app-debug`, `csp-unsafe-inline`; never `.env`). The CI checks guide adds the `composer-update` rule; the policy pages list all six rules; the exit-code pages name `override-approver` and an unwritable `--record`; the composer guide names `tools.composer.minimum`; BEST_PRACTICES 2.5 says Squire's release script passes `--php-runtime` since Squire 0.9.0, 4.11 records where Composer 2.11.1 has landed, and four stale citations are fixed; MAINTAINING lists every step of `composer ci` and every CI job.

## 0.11.0 (2026-11-09)

- Added: `proctor check --record=<file>` also writes the JSON report, byte for byte what `--format=json` prints, to a file (its folder is created) whatever `--format` prints, so one CI run feeds both the merge request's Code Quality and Rollcall's reader, which pulls `proctor.json` from the `proctor` job's artifacts. The exit code is the check's own; a record it cannot write is a tool error (exit 2), and a tool error is recorded as the JSON error report. `proctor gate --record` shares the same writer.
- Added: `gitattributes-eol` warns when `.gitattributes` does not pin the app's shell scripts, `*.conf` files and Dockerfiles (`Dockerfile`, `*.Dockerfile`) to `eol=lf`, read the way Git applies it (one line per kind or a broader `* text=auto eol=lf`; a later `-text`, `binary` or `eol=crlf` undoes it), and when a Dockerfile or `.conf` under `deploy/` or `.squire/` has Windows line endings; the message names the lines to add and `git add --renormalize .` (CREED every-os).
- Docs: the ADVISOR guide lists `vite-secrets` among the checks `proctor_check` skips because they read env files, next to `app-key` (ADVISOR already skipped it).
- Changed: the deploy kit is Squire 0.10.0 (was 0.7.1): release.sh keeps Composer and npm download caches in the app folder and the gate takes SQUIRE_PHP_RUNTIME; the compose file, health.php and .env.squire.example follow the template, and the portable image files are added.

## 0.10.0 (2026-11-09)

- Fixed: scripts/a11y.ps1 works on a Windows checkout with CRLF line endings; it strips the carriage returns from the shell command it hands to Docker, which sh rejected with a syntax error.
- Added: `robots-txt` warns when an app with a public/index.php commits no public/robots.txt, or one that lets every crawler in by default (neither `Disallow: /` nor `Allow: /` for `User-agent: *`, as in Laravel's skeleton); an app that wants crawling writes `Allow: /` and passes (CREED production).
- Added: `csp-unsafe-inline` warns when committed app config, server config or an example env file lets scripts run inline ('unsafe-inline' in script-src, script-src-elem or script-src-attr); style-src is left alone (CREED runtime-and-headers).
- Added: `directory-listing` warns when a committed .htaccess or server config turns on directory listing (Apache Options Indexes or All, nginx autoindex on) (CREED production).
- Fixed: `display-errors` reads an ini value without its inline comment, so `display_errors = On ; note` warns.
- Added: `display-errors` warns when a committed php.ini, .user.ini or .htaccess turns display_errors on or log_errors off (CREED runtime-and-headers).
- Docs: the CI examples on the front page, in the README, on the GitHub code scanning page and in the agent prompts no longer pass `--policy`, which PROCTOR refuses in CI (exit 2): they leave Preflight's proctor command at its default, install from the lock instead of `composer require`, pin every GitHub action to a commit SHA, upload SARIF under `if: always()`, and pin Preflight's proctor component to 0.4.0 (was 0.3.1). The front page counts thirty-six checks (was thirty-two) and gains "the whole paper", every check in run order with the eight gate checks and the five new since 0.9.0 marked, each linked to its docs section; its report samples are fresh runs. The docs Rule ids table gains the twelve rows it had fallen behind the README, and `RuleIdContractTest` now holds it to the README's rows. The checks overview adds `mysql-minimum` and `entrypoint-migrate`, says `composer-audit` fails (not informs) when it cannot audit, and names the gate's eight. The PHAR pages say each tag carries it since 0.6.0, and the docs overview no longer says "Version: Unreleased".
- Changed: the weekly creed-copy-refresh job runs composer ci with the CREED clone it already made, so the handbook check-id test runs every week instead of skipping.
- Fixed: the portability check's message says "analyze" (US spelling, as the rest of the stack writes).
- Added: a test reads CREED's handbook (from `CREED_PATH`, the sibling `../creed` checkout or `vendor/waynestate/creed`) and fails when a "PROCTOR check: `<id>`" tag or a "PROCTOR's `<id>` check" line names an id PROCTOR does not register, the way the dependencies chapter once named `package-sources` and `internal-vendor-shadowing`; it skips with a message when no CREED checkout is in reach.
- Added: the `vite-secrets` check warns when a committed env file declares a secret-looking `VITE_` variable such as `VITE_API_KEY` or `VITE_STRIPE_SECRET` (`proctor/vite-secrets/env-file`), or front-end code under `resources/js/` or `src/` reads one through `import.meta.env` (`proctor/vite-secrets/source`), because Vite ships every `VITE_` variable to the browser; only names are read, never values, and it is not in the deploy gate. The README and the checks overview count thirty-six checks.
- Added: the `preflight-gates` check warns when `.gitlab-ci.yml` includes no Preflight component (`proctor/preflight-gates/no-include`), lets a Preflight gate fail with `allow_failure` (`proctor/preflight-gates/allow-failure`), or has no job that runs PROCTOR (`proctor/preflight-gates/no-proctor-job`), the flags Preflight's practice 3.3 asks for; it reports, and is not in the deploy gate. The README and the checks overview count thirty-five checks.
- Changed: CI pins the Preflight components to 0.4.0 (was 0.3.1): the proctor job clones the full history (`git_depth: "0"`, spelled out), so override-approver can read git blame on every override line, and php-test and proctor refuse a Composer older than 2.9.6.
- Added: the `mysql-minimum` check warns (`proctor/mysql-minimum/below`) when the app's MySQL or MariaDB image is below the minimum the policy records for its Laravel line; it reports, and is not in the deploy gate.
- Added: `crlf-deploy-script` warns (`proctor/crlf-deploy-script/no-gitattributes`) when the app has a deploy script and .gitattributes does not pin `*.sh` to `eol=lf` (CREED practice 34).
- Added: the `entrypoint-migrate` check warns when a container entrypoint runs `artisan migrate` at start; run migrations once per release as a job (WELD W24). It reports, and is not in the deploy gate.
- Added: the `ci-pipelines` check warns (`proctor/ci-pipelines/allow-overrides`) when an app's pipeline sets `PROCTOR_ALLOW_OVERRIDES` to 1, which lets it pass `--policy` and `--today` in CI (BEST_PRACTICES 1.2); any other value leaves the guard on.
- Added: the `app-debug` check warns when a committed production env (`.env.production`, `.env.squire.example`), deploy or CI file sets APP_DEBUG=true (CREED practice 12); `.env.example` is the local-development template and is not read; it reports, and is not in the deploy gate.

## 0.9.0 (2026-11-08)

- Added: the `dev-only-packages` check: Laravel Boost, Debugbar (fail) and Telescope (warning) in `require` install in production and expose app internals, and test tools in `require` (phpunit, Pest, Mockery, Sail, Pail, Collision) are a warning; it reports, and is not in the deploy gate.
- Added: `case-clash` fails when two paths differ only by letter case (`README.md` and `readme.md`), because they collide on macOS and Windows checkouts. It is not part of the deploy gate.
- Added: the `override-approver` check (`proctor check` only, not the gate) flags an override approved by someone who wrote it: git blame names who last wrote each line of an entry, and `approved_by` must not name one of them (`proctor/override-approver/self-approved`); a line holding only `approved_by` is the approver's signature. With no git, no checkout or a line a shallow clone credits to its oldest commit it reports `proctor/override-approver/could-not-run`, never a pass. CREED's `rules.override_self_approval` (`warn` when absent, or `fail`) sets the status. An override cannot target the check or waive its failure. The docs say why the merge request approval is the human control on GitLab Community Edition and this check the tripwire. The front page and README count thirty checks.
- Changed: the deploy layer runs Squire's kit 0.7.1 (was 0.6.0): `.squire/php.ini` no longer sets the deprecated `session.sid_*` lines, web requests get a `disable_functions` list and Apache hardening (`.squire/php-web.ini`, `.squire/apache-hardening.conf`), and opcache gets production settings with `SQUIRE_OPCACHE_VALIDATE` as the one switch.
- Docs: BEST_PRACTICES.md's backlog lists only the practices still open (13, was 38): the stale items for 1.2, 2.5, 2.6, 3.7, 4.3, 4.4, 4.5, 4.11, 4.12, 5.5, 5.6, 7.1, 7.2 and 8.4 are rewritten or dropped, 4.7 and 4.8 are no longer called done, and closed practices leave the list. 4.12 is Partially (composer-audit warns on dev-only advisories since 0.6.0), 4.11 records that Composer 2.11 is stable while the base images still pin 2.10.3, 4.8 says Preflight installs a pinned Composer (2.10.3) while the policy minimum stays 2.8.0, and 1.2 notes that nothing flags an app setting `PROCTOR_ALLOW_OVERRIDES` in its own pipeline. The README, the checks overview and the front page count twenty-nine checks, with case-clash.
- Docs: BEST_PRACTICES.md is current at 0.8.0: thirteen stale "How the stack holds it" lines fixed (override cap, abandoned packages, CI guard, gate, SARIF rule ids, test names), and the tag table lists Partially.
- Changed: the front page deploy layer requires HELMET ^1.0 (lock at 1.0.1, was 0.4.0), like the rest of the stack; its shared front controller already runs on HELMET 1.0 in Squire, Sourdough and Pinstripe.
- Changed: the local a11y scripts run Preflight's own checker (vendored from 0.3.1 and pinned by a test), so they check what CI checks: axe-core 4.14.0, 320 and 1280 px, and the reflow check.
- Added: CI runs Preflight's a11y component (0.3.1) on site/, every page in light and dark at 320 and 1280 px with the WCAG 1.4.10 reflow check, blocking.
- Changed: CI pins the Preflight components to 0.3.1 (fixed cache keys, and caches saved even when a job fails; D-072).
- Changed: CI saves its Composer and npm caches even when a job fails, so a retry after a dropped download fetches only what is missing (D-072).
- Changed: CI caches Composer and npm downloads under a fixed key, so a lock change downloads only what changed (D-072).
- Added: the deploy gate honors CREED's gate stages (PROCTOR-23, D-071): a failure that would block is `staged` when the policy puts its check at `report` or `warn` today, so it is logged and the deploy goes ahead; the JSON summary gains `staged` and the finding `stage`. CREED ships no stages, so today's gate is unchanged. Also re-exported the CREED reader at 0.1.7-38-g66791ef.
- Added: the front page shows the supported versions from the bundled policy, written by `bin/supported-versions.php`; `composer ci` fails when the table is stale (PROCTOR-107).
- Added: an override may run at most 90 days past today (CREED rules.override_max_days); a longer one fails the overrides check (proctor/overrides/too-long) and is not applied.
- Fixed: the docs menu closes with Escape and hands focus back to its button (docs kit synced from Squire).
- Fixed: the docs kit's copy button no longer covers the first line of code when it says Copied or Failed: over the code it keeps its resting width and shows a check or a cross when the word does not fit (docs kit synced from Squire).
- Fixed: the front page's version chip shows the full version the docs show (Form 0.8.0, was Form 0.1). It carries `data-docs-version` now, so the docs builder (synced from Squire) rewrites it at every release and `composer docs:check` fails while it is stale.
- Fixed: the front page lists the gate, node-eol and wayneui-outdated as built, and the check count says twenty-eight.
- Docs: README and BEST_PRACTICES match 0.8.0 (proctor gate, the release phar, tags, the composer-update rule id); RuleIdContractTest now checks the README rule table.
- Changed: the deploy layer requires PROCTOR ^0.8 (locked 0.8.0).
- Fixed: `proctor check` writes a report in every format when a tool error stops the run (exit 2): `text` prints the message as a FAIL line, `json` writes the report shape with `result` set to `error`, an `error` field carrying the message and empty findings, and `sarif` writes a log whose run reports an unsuccessful invocation; before, only `codequality` did. `proctor gate` writes its text verdict on exit 2 too.
- Fixed: BEST_PRACTICES.md dates the unbacked-ignore rule to 0.6.0 and says the PHAR ships with each GitLab Release.

## 0.8.0 (2026-11-08)

- Changed: `preflight-pinned` accepts a Preflight component pinned to a full release tag (`MAJOR.MINOR.PATCH`, optional leading `v`, such as `@0.3.0`) as well as a commit SHA, since published stack tags are never moved or deleted (D-054). A branch, `~latest`, a partial version such as `0.3` or `1`, or no ref still warns, and the warning now says to pin a release tag such as `@0.3.0` or a commit SHA.
- Added: a weekly `creed-copy-refresh` CI job (`scripts/creed-copy-refresh.sh`; schedule variable `PROCTOR_JOB=creed-copy`, or by hand from the web on main) re-exports the generated CREED copy in `src/Creed` from CREED main, rebuilds the docs and agent-ready files, runs `composer creed-copy:check` and `composer ci`, and pushes to main with the job token only when both pass; a red run leaves main untouched.
- Changed: the pipeline pins every Preflight CI component to 0.3.0 (preflight@0.3.0); component image inputs are plain image names, since Preflight adds the Dependency Proxy prefix itself.
- Changed: `mysql-eol` warns on a floating major tag such as `mysql:8` or `mysql:5` (pin a major.minor so it can be graded) instead of staying silent (SQUIRE-21c).
- Tests: the MySQL EOL check proves bare-major tags, the last security-support day and MariaDB images (SQUIRE-21b).
- Changed: the bundled CREED copy in `src/Creed` is refreshed from CREED 0.1.7-21: the policy gains the `sessions` block (SESAME and Drawbridge session lifetimes), and the latest Laravel patches move to 12.71.0 and 13.40.0 (the first policy-bot refresh).
- Added: an ADVISOR module (`Waynestate\Proctor\Advisor\ProctorModule`): a coding agent that runs ADVISOR gains two read-only tools, `proctor_rules` (every rule id, and which are in the deploy gate) and `proctor_check` (PROCTOR's file checks on an app folder, in-process; the subprocess and `.env` checks are skipped and listed).
- Added: `crlf-deploy-script` fails when a deploy script (`build.sh`, `release.sh`, or a `.sh` under `deployments/`, `deploy_scripts/`, `deploy/` or `scripts/`) has Windows line endings, which break it on Linux (SQUIRE-17). It is not part of the deploy gate.
- Changed: the front page's deploy layer (`deploy/`) runs Squire's kit 0.6.0 (was 0.5.0): `scripts/release.sh` asks PROCTOR's deploy gate for a go or no-go on each release (a report, not a stop, unless `SQUIRE_PROCTOR=enforce`), and `.env.squire.example` lists the new setting. The layer's pins move to HELMET `^0.4` (locked 0.4.0) and PROCTOR `^0.7` (locked 0.7.0).
- Docs: the Docker commands in the README and docs mount the shared `stack-composer-cache` volume, so Composer downloads are cached between runs.
- Changed: `raw-identity-header` also flags direct reads of `X-Sesame-Assertion`, the signed assertion Drawbridge sends; only SESAME's gateway driver should read it.
- Fixed: the README and docs usage line for `proctor check` lists `--timeout` (seconds for `composer audit`, default 300), which the command has accepted all along.
- Fixed: the front page says Sourdough starts all five app shapes with PROCTOR set up; it no longer says raw PHP only.
- Changed: CI caches Composer downloads per lock file (`.composer-cache`, keyed on `composer.lock` and `deploy/composer.lock`), so a pipeline stops fetching every package from Packagist on every run. Images already come through the Dependency Proxy.
- Added: `mysql-eol` grades every MySQL or MariaDB version the repository names (an official `mysql` or `mariadb` image on an `image:` line in a root `docker-compose*.yml` or `compose*.yml`, and `SQUIRE_MYSQL_IMAGE=mysql:<version>` in `.env.squire.example` or `.env.example`) against the policy's mysql and mariadb lines as of `--today`, with the same table as php-floor except a supported version stays silent instead of passing: active is silent, security-only warns with the days left, and eol and `eol_grace_expired` warn until Citadel offers a supported MySQL (D-008; rule id `proctor/mysql-eol`). Silent when the policy has no mysql or mariadb component.
- Changed: `mysql-eol` warns, never fails, until Citadel's shared database server offers a supported MySQL (D-008); an end-of-life line still says `eol_grace_expired` and to move to MySQL 8.4 or later (D-053).
- Fixed: the README's `raw-identity-header` entry says a direct `X-Sesame-Assertion` read is flagged (it said it was not), and the front page's GitLab example includes `preflight/proctor@0.3.0` (was `@0.1.1`).

## 0.7.0 (2026-11-07)

- Added: `proctor gate`, the deploy gate (ADR-0006, CREED's deploy-gate chapter). It runs the deploy-time checks (`php-floor`, `unpatched`, `laravel-eol`, `laravel-php`, `lock-committed`, `composer-audit`, `overrides`, `policy-age`) with the app's overrides, ratchets them against `--baseline` (a PROCTOR JSON report, or the running deployment's source directory), prints a short text verdict or JSON (`--format=json`), and exits 0 for go, 1 for no-go and 2 when it could not decide. A failure is blocked on a first deploy (no baseline), on a regression (the baseline passed that rule) or for an expired override of any check; it is held when the baseline failed the same rule id too, and waived when composer-audit had no advisory data. `--record` also writes the JSON verdict to a file that the next run can read as its baseline. `--timeout` defaults to 60 seconds here. Squire's release script consumes it.
- Changed: `proctor check` and `proctor gate` share one list of registered checks and one reader for `--path`, `--policy`, `--today`, `--php-runtime` and `--timeout`; `proctor check` behaves exactly as before.

- Added: `raw-identity-header` warns, never fails, when app code reads an identity header directly instead of taking the user from SESAME: a string key on `$_SERVER` or `$_ENV`, the quoted argument of `getenv()` or `apache_getenv()`, the quoted first argument of the request's `header()`, `server()`, `hasHeader()`, `getHeader()` or `getHeaderLine()` methods (and of `get()` on a `->headers` object), or a key on the result of `getallheaders()` or `apache_request_headers()` (rule id `proctor/raw-identity-header`). Only SESAME's gateway driver may read those headers: it verifies the signed assertion first (CREED auth-3). Warnings only.
- Changed: the stack's CI needs GitLab 18.7 or later; BEST_PRACTICES 8.7 now names the floor, and the install page lists it under Requirements and names git.wayne.edu as the canonical repository.
- Changed: The canonical repository is git.wayne.edu (ADR-0021); docs, links and package metadata no longer point at the archived copy.
- Added: The Proof page records its last run.
- Added: `node-eol` grades every Node version the repository pins (`.nvmrc`, `.node-version`, package.json `volta.node`, an official `node` image in `.gitlab-ci.yml` or on a Dockerfile `FROM` line) against the policy's node lines as of `--today`, with the same table as php-floor: active passes, security-only warns with the days left, eol fails, and past the grace window it fails as `eol_grace_expired` (rule id `proctor/node-eol`). `engines.node` warns at worst (`proctor/node-eol/engines`) and an odd major always warns (`proctor/node-eol/odd-major`). Silent when the policy has no node component.
- Note: node-eol can turn a passing run into a failing one: an app that pins an end-of-life Node line (Node 20 or older under the bundled policy, as of 2026-04-30) now fails. Node 20 left security support on 2026-04-30 and is past the grace window, so it fails as `eol_grace_expired`, which no override softens: move to Node 22 or 24.
- Added: `env-outside-config` warns for every `env()` call in a Laravel app outside its config files, which returns null after `php artisan config:cache` (rule id `proctor/env-outside-config`); a call carrying Larastan's ignore marker for the same rule is an info note (`proctor/env-outside-config/suppressed`). Warnings only.
- Added: `app-key` warns on a committed real env file (`proctor/app-key/committed-env`), a real APP_KEY or APP_PREVIOUS_KEYS committed in an env file or `config/app.php` (`proctor/app-key/committed-key`, the key never printed), and the cookie session driver (`proctor/app-key/cookie-sessions`). A real env file is graded only when git lists it or the run is in CI. Warnings only.
- Added: `served-folder` warns when a committed file under `public/` is a dump, backup, editor copy, log, env file or `adminer*.php` (`proctor/served-folder/debug-file`) or calls `phpinfo()` (`proctor/served-folder/phpinfo`). `world-writable` warns on `chmod 777` (and `0777`, `a+rwx`, `ugo+rwx`) in scripts, Dockerfiles, Makefiles, CI and composer or npm scripts, and on a PHP `chmod()` with `0777` (rule id `proctor/world-writable`). Warnings only.
- Added: a new docs page, App checks, for the seven checks above.

- Added: composer-audit applies CREED's `abandoned_packages` rule (rule id `proctor/composer-audit/abandoned`): it passes the policy's value to the audit as `--abandoned`, fails each abandoned package under `fail` (the bundled policy's value and the default), warns under `report` and stays quiet under `ignore`, naming the suggested replacement (`vendor/pkg is abandoned; use replacement/pkg instead`) or saying there is none; an app's `config.policy.abandoned.ignore` (or legacy `config.audit.ignore-abandoned`) entry or a package-scoped override downgrades the fail to a warning. Abandoned packages were always warnings before, so an app that locks one now fails under the bundled policy.
- Added: a committed accessibility gate for the site (`scripts/a11y.sh` on Linux and macOS, `scripts/a11y.ps1` on Windows): axe-core with the WCAG 2.2 AA tag set in a real Chromium browser via Playwright, run in Docker, checks every HTML page under `site/` (the front page and all docs pages) in light and dark mode at 360 px and 1280 px, and any violation fails the run.
- Security: the front-page deploy layer moves to Symfony 7.4.23 (symfony/http-foundation and symfony/yaml advisories, including CVE-2026-118514).
- Changed: composer-version now also fails when the Composer on PATH is below the CREED policy's `tools.composer.minimum` (2.8.0 in the bundled policy), naming the policy in the message; the CVE floors (2.2.24 on the 2.2 LTS line, 2.7.7 on every other line) stay as absolute floors underneath it, and a policy without a composer minimum behaves exactly as before.
- Added: ci-pipelines warns when a command segment of a GitLab job script line (`script`, `before_script` or `after_script`) or a GitHub step run starts with `composer update` or `composer require` (rule id `proctor/ci-pipelines/composer-update`): CI must install from the lock (BEST_PRACTICES rule 3.7). A warning, never a fail.
- Added: two checks for apps that lock laravel/framework, reading CREED's Laravel PHP ranges and support dates from the policy: `laravel-eol` classifies the locked line as of `--today` (active passes, security-only warns naming the end date and the days left, eol fails, past the security end date plus the grace window it fails as `eol_grace_expired`; rule id `proctor/laravel-eol`), and `laravel-php` fails when composer.json's `require.php` allows no PHP version inside the policy's PHP range for the locked Laravel major, or allows PHP below the range's floor, and passes otherwise (an open upper bound such as `^8.2` passes; rule id `proctor/laravel-php`). No finding when the lock has no laravel/framework.

## 0.6.0 (2026-11-05)

- This is a pre-1.0 minor: consumers that pin `^0.5` stay on 0.5.x until they move their constraint to `^0.6`. Three changes can turn a passing run into a failing one (see the Note entries below).

- Changed: the docs' dark mode is the exam hall after hours (warm graphite paper with the same faint rules, cream type, a pale green ink for links, gold for Copy, focus and card tops) instead of a dark green page; WSU green stays on the seal and the footer band. On phones, wide tables keep readable columns and scroll in their frame, every table that scrolls shows a soft edge shade, and the stacked pager cards run the full column. Two front-page touches, only when reduced motion is off: the current page's bubble in the docs menu is pencilled in as the page lands, and the pager cards take the red pen's tick on hover (`docs/theme/proctor.css`).
- Fixed: on the front page, a command or printout too wide for its box (the install command, the report carbons, the notes and the hall examples) takes a tab stop while it scrolls sideways, so keyboard users can scroll it, with a gold focus ring on the dark slabs (axe `scrollable-region-focusable`).
- Changed: the docs site wears PROCTOR's brand: the front page masthead and main menu (Docs marked current), ruled paper, Young Serif titles, the install slab with the gold Copy tab, answer-sheet tables, note slips for callouts and the green footer band, with a derived dark mode and motion only when reduced motion is off (`docs/_header.html`, `docs/theme/proctor.css` and a `theme` key in `docs/docs.json`).
- Changed: the vendored docs builder and kit are synced from Squire's unified builder (theme hook, callouts, code tabs, task-list labels, a working Copy button, keyboard-reachable scrolling code blocks).
- Changed: updated the Symfony packages in composer.lock to patched releases (symfony/yaml and symfony/filesystem security advisories, 2026-11-04).
- Changed: composer-audit warns (instead of failing) for advisories on packages that composer.lock lists only in packages-dev, marking the message with ` [dev dependency]`; a name in both lists counts as runtime and still fails at or above the threshold.
- Added: `release-phar` GitLab job, tag-triggered only: it builds `build/proctor.phar` in the pinned `composer:2.10.3` image without Docker-in-Docker, verifies it with `php build/proctor.phar --version`, writes `build/proctor.phar.sha256`, uploads both files to the project's generic package registry under the tag (refusing to overwrite an existing file), and attaches them as asset links to the GitLab Release for the tag via curl and the GitLab API. The phar is published on every release from the next one on.
- Changed: composer-audit fails when the composer executable is not on PATH or the app has no composer.lock (rule id `proctor/composer-audit/skipped`, message starting with `not audited:`); an active `composer-audit` override in policy-overrides.json with a reason and an expiry downgrades those fails to warnings.
- Note: this is a pre-1.0 behavior change: consumers on `^0.5` that have no lock, or run where Composer is not on PATH, will now fail until the audit can run or an override is recorded.
- Changed: composer-audit fails each ignore entry in composer.json that no active `composer-audit` override backs (rule id `proctor/composer-audit/unbacked-ignore`); an override backs the entry when its `advisory` field equals the entry's advisory id case-insensitively, its `package` field matches the entry's package, or it carries no scope at all, and a backing override is not reported unused.
- Note: this is a pre-1.0 behavior change: consumers on `^0.5` that carry audit ignore entries in composer.json without matching overrides will now fail until each entry is backed.
- Changed: `--policy` and `--today` are refused in CI (any of `CI`, `GITLAB_CI` or `GITHUB_ACTIONS` set to a value other than `0` or `false`) with a tool error (exit 2) unless the job sets `PROCTOR_ALLOW_OVERRIDES=1`: in CI the policy and the date must come from the stack, not from the app being checked, so a pipeline that could pass its own policy or date could grade itself. Pre-1.0 behavior change for consumers on ^0.5 whose pipelines pass these options: set `PROCTOR_ALLOW_OVERRIDES: "1"` in a trusted job (a protected or group-level CI variable, not the app's .gitlab-ci.yml), or drop the option and name the policy with `PROCTOR_POLICY`, which stays allowed in CI.

## 0.5.0 (2026-11-03)

- This is a pre-1.0 minor: consumers that pin `^0.4` stay on 0.4.x until they move their constraint to `^0.5`. One check that used to pass now fails: composer-audit fails when the audit produced no parseable output (see the first Changed entry below).

- Changed: the front-page deploy layer pins HELMET ^0.3, PROCTOR ^0.4 and CREED ^0.1 (lock: HELMET 0.3.0, PROCTOR 0.4.0, CREED 0.1.6).
- Changed: CI pins Preflight 0.1.4 (GitLab component includes and the GitHub reusable workflow at its tag commit); the deploy layer sets minimum-stability to stable.
- Changed: composer-audit fails when the audit runs but its stdout is not parseable JSON (rule id `proctor/composer-audit/could-not-run`), with a message that starts with `not audited:` and carries the first stderr line; a green run that audited nothing is worse than a red one.

- Added: composer-config warns when composer.json switches Composer's dependency policy off: `config.policy` set to `false` (rule id `proctor/composer-config/policy-off`), `policy.malware` set to `false` (rule id `proctor/composer-config/policy-malware-off`) or `policy.advisories` set to `false` (rule id `proctor/composer-config/policy-advisories-off`). A warning, never a fail.
- Added: ci-pipelines warns when the pipeline environment switches Composer's audit or blocking policy off: `COMPOSER_NO_AUDIT` or `COMPOSER_NO_BLOCKING` set to anything but an empty string, `0` or `false`, or `COMPOSER_AUDIT_ABANDONED` set to `ignore` (rule id `proctor/ci-pipelines/composer-audit-off`). A warning, never a fail.
- Added: the composer-audit ignore-entries count now also reads `config.policy.advisories.ignore-severity` and `config.policy.abandoned.ignore`, plus the legacy fallbacks `config.audit.ignore-severity` and `config.audit.ignore-abandoned` while their matching `config.policy` block is absent (rule id `proctor/composer-audit/ignore-entries`). A warning, never a fail.
- Added: docs site built from docs/ with generated command and environment reference
- Added: a composer-audit override can name the one advisory or package it covers with the optional `advisory` and `package` fields of policy-overrides.json (case-insensitive, `*` wildcard on the package, both present means both must match), so a scoped override downgrades only the matching failures; on any other check, or with a value that is not a non-empty string, the file is rejected (exit 2), and a scoped override that matches no failure earns the unused warning with its scope in the text.

## 0.4.0 (2026-11-03)

- This is a pre-1.0 minor: consumers that pin `^0.3` stay on 0.3.x until they move their constraint to `^0.4`. The new checks warn and never fail.

- Added: composer-audit warns when composer.json carries audit ignore entries, reporting only their count so they move to the dated override file (rule id `proctor/composer-audit/ignore-entries`). A warning, never a fail.
- Added: overrides warns when an active entry in policy-overrides.json matches no failure (rule id `proctor/overrides/unused`), so a stale approval is removed instead of rotting. A warning, never a fail.
- Added: unbounded-constraints warns on a repository URL that is plain http, because a network attacker can then change what Composer downloads (rule id `proctor/unbounded-constraints/insecure-url`). A warning, never a fail.
- Added: unbounded-constraints warns when composer.json sets minimum-stability below stable (dev, alpha, beta or rc), because every package may then resolve to a pre-release (rule id `proctor/unbounded-constraints/minimum-stability`). A warning, never a fail.
- Fixed: composer-audit no longer passes when Composer's own audit failed: a non-zero exit code with no advisory, ignored-advisory or abandoned finding in the JSON is now a fail (rule id `proctor/composer-audit/exit-code`).
- Added: preflight-pinned warns when a Preflight component is included at a ref that is not a commit SHA, or when an app overrides the script of an included Preflight job.
- Added: lock-committed warns when composer.lock content-hash differs from composer.json.
- Fixed: the report prints raw, so a package name or constraint that looks like a formatting tag is shown as written.
- Fixed: BEST_PRACTICES tags match the code (nine stale "Not yet" tags re-tagged, the pipeline claim in 3.1 corrected).
- Changed: CI pulls its Docker Hub images through the GitLab Dependency Proxy (the group's CI_DEPENDENCY_PROXY_GROUP_IMAGE_PREFIX), so pipelines no longer hit Docker Hub's anonymous pull limit.
- Fixed: the BEST_PRACTICES gap list marks the items already built.
- Fixed: BEST_PRACTICES tags for 4.5, 4.7, 5.6, 6.4 and 8.3 match the code.
- Changed: docs and package metadata name the previous server as the canonical repository, with git.wayne.edu and GitHub as read-only mirrors, until git.wayne.edu has CI runners.
- Fixed: BEST_PRACTICES tags for 1.3 and 8.1 match the code.

## 0.3.1 (2026-11-02)

- Fixed: mysql56 no longer warns on HTTP ->json() calls, or on long strings that are not indexed or unique.
- Changed: composer audit runs with --no-plugins --no-interaction and a minimal explicit environment (PATH plus the variables composer needs to start), so inherited COMPOSER_* switches no longer reach it.
- Fixed: text output strips terminal control characters from app-supplied strings (finding messages, override reasons and approvers); each one prints as a visible ?.

## 0.3.0 (2026-11-01)

- Added: wayneui-forked-views warns when forked WayneUI views or assets are committed in the app.
- Added: wayneui-outdated warns when the locked or copied WayneUI is behind the latest release. A new opt-in setting, `extra.proctor."wayneui.copies"`, can make a stale committed `wayne-ui.css` copy fail instead of warn.
- Added: instant-client-committed warns when Oracle Instant Client (instantclient zips or folders, libclntsh and similar libraries) is committed to the repo, with its size and the git rm fix. A warning, not a failure.
- Fixed: a wildcard package ignore pattern (for example laravel/*) now hides audit findings the way Composer does.

## 0.2.8 (2026-10-30)

- Fixed: composer-audit findings named every advisory "unknown". PROCTOR now reads Composer's real audit JSON, and each finding reads `<package> <version>: <CVE or advisory id> <title> (<severity>)`; the JSON report carries the advisory details.
- Fixed: the app's ignore list matched nothing. `config.policy.advisories.ignore-id`, `config.policy.advisories.ignore` (by package) and the legacy `config.audit.ignore` are read in both their list and map shapes, matching any of the advisory's ids.
- Fixed: a package ignore rule hides findings only the way Composer would: not when it sets `on-audit: false` (a block-only unblock, such as Booster's temporary one), and, when it carries a `constraint`, only for locked versions that satisfy it. Wildcard package patterns are not matched yet, so those findings stay visible.

- Changed: the deploy layer's Squire kit is refreshed to 0.3.3 (release options can now live in ./.env.squire, and SQUIRE_PROCTOR=enforce can stop a release on failing checks).
- Changed: the deploy layer's Squire kit is refreshed to 0.3.4 (the local .env.squire file is now git-ignored).

## 0.2.7 (2026-10-29)

- Added: ci-pipelines skips the GitHub workflow for a private stack package that sets extra.proctor.github-mirror to false.
- Changed: project names written as words except acronyms.
- Fixed: stale capability claims in the site and docs.
- Added: agent-ready site (prompt blocks, Markdown twins, llms.txt), from Squire's kit.

## 0.2.6 (2026-10-29)

- Changed: the proof page moves to a private site that needs a Wayne State sign-in.
- `portability`: stops flagging Laravel's generated cache. In a Laravel app (an `artisan` file at the project root) the top-level `bootstrap/cache/` directory is now skipped, so the files `php artisan optimize` writes there (config.php, routes-v7.php, services.php, packages.php, events.php) no longer raise warnings and hide real findings. A raw-PHP app that keeps its own `bootstrap/cache/` folder is scanned as before.

## 0.2.5 (2026-10-29)

- CREED reader re-exported from CREED 0.1.2: versions older than the oldest listed line are now end of life instead of refused.

## 0.2.4 (2026-10-29)

### Fixed

- A scan of a large app no longer exits 255 with "Allowed memory size exhausted": each file's syntax tree is dropped before the next file is parsed, and `bin/proctor` raises a memory limit below 512M to 512M (a higher limit or -1 is left alone).
- Reports carry the real version: JSON, SARIF and text read the installed `waynestate/proctor` version from Composer, with `0.2.3` as the fallback, instead of the stale `0.1.0`.

## 0.2.3 (2026-10-29)

- `overrides` guards (PROCTOR-6, PROCTOR-33): an entry in policy-overrides.json that names a check that is not registered in the run, or names the `overrides` check itself, is now a tool error (exit 2) instead of being silently accepted; the valid ids are built from the registered checks. An active override that expires within 14 days of `--today` (the expiry day counts) now warns (`proctor/overrides/expiring`); a warning never changes the exit code.

## 0.2.2 (2026-10-29)

- `composer-config`: new check (PROCTOR-17, PROCTOR-18): warns when composer.json sets `allow-plugins` to `true`, `secure-http` to `false`, `lock` to `false` or `audit.block-insecure` to `false`, and notes when `require.php` is set without `config.platform.php`. Warning and info only: never a fail, so an app that passes today keeps passing.

## 0.2.1 (2026-10-29)

- PHPStan now includes Pinstripe's raw preset (`vendor/waynestate/pinstripe/phpstan/raw.neon`) instead of a hand copy of its parameters, so level 8, the ignore-reporting flags and the deprecation checks follow the coding standard from one place. PROCTOR keeps only its own paths and PHP version range. The new deprecation rules caught one call: `bin/proctor` now registers its command with `Application::addCommand()`, because `add()` is deprecated since Symfony 7.4.
- The CREED policy now resolves without `--policy`: the option, then the `PROCTOR_POLICY` environment variable, then the app's `vendor/waynestate/creed/policy/policy.json` (when at least as fresh as the bundled copy), then the policy bundled with PROCTOR. Every report names the policy in use (origin, path, `refreshed_on`, age in days); the `json` format gains a `policy` object and the `text` format a policy line.
- `policy-age`: new warning check (`proctor/policy-age`): warns when the policy in use is more than 60 days old, or when a non-bundled policy has no `refreshed_on` date. Warning only: an old policy never fails a run.
- An app with no composer.json now gets a verdict (php-floor fails) instead of exit 2.

## 0.2.0 (2026-10-29)

- `repo-url-credentials`: new warning check (D-034): flags credentials written into package source URLs in
  composer.json repository entries, composer.lock source/dist URLs, and .npmrc auth lines. The secret is masked as
  `***` in the message. Fix by moving the token to `auth.json`, which is gitignored, or a CI variable, and using
  one registry URL without credentials.
- Rule ids: every finding now carries a stable, namespaced rule id (`proctor/<check-id>` for a check's default
  finding, `proctor/<check-id>/<rule>` for a named rule). It is exposed additively as `rule_id` in the `json`
  format, as `ruleId` in `sarif`, and as `check_name` in `codequality` (previously the check id). The full set of
  45 rule ids is documented in the README; `tests/RuleIdContractTest.php` keeps the table in step with the checks.
- `portability`: PHP files are matched on the syntax tree (nikic/php-parser with names resolved) instead of line by
  line regular expressions. Comments and strings no longer trigger a rule, calls split over lines are caught,
  and `use function ... as ...` aliases resolve. Rules live as data in `Waynestate\Proctor\Code\BannedPatterns`.
- `portability`: a call through a variable (`$f()`) is reported as an info "cannot analyse" note, once per file.
- `portability`: the parse-error warning now names the file ("could not parse src/Foo.php: ...").
- Docs: `BEST_PRACTICES.md` names `Policy::fromFile()` instead of the deleted `JsonFilePolicySource`.
- `vendor/bin/proctor` now works when PROCTOR is installed as a dependency (it finds the host app's autoloader).

## 0.1.0 (2026-10-27)

- First tagged release.
