---
title: "App checks | PROCTOR docs"
description: "The checks that read an app's own files for an end-of-life Node line, an end-of-life MySQL or MariaDB image, direct Oracle calls, Oracle SQL built from PHP values, env() outside config, identity headers read directly, a committed APP_KEY, a committed APP_DEBUG, a php.ini or .htaccess that turns display errors on, a .htaccess or server config that turns on directory listing, a Content-Security-Policy that lets scripts run inline, a missing or open robots.txt, secret-looking VITE_ variables, debug files in public/, server files not pinned to LF line endings, a developer script missing its twin and chmod 777."
url: https://proctor.apps.wayne.edu/docs/guides/check-app.html
llms: https://proctor.apps.wayne.edu/llms.txt
generator: Squire agent-ready
---

# App checks [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#app-checks)

This page covers the twenty-two PROCTOR checks that read the app's own files rather than its Composer metadata: the Node line it builds on, the MySQL or MariaDB image it runs, the database version its Laravel line needs, direct Oracle calls, Oracle SQL built from PHP values, `env()` calls outside config, identity headers read directly, a committed APP_KEY, a committed APP_DEBUG, a php.ini or .htaccess that turns display errors on, a .htaccess or server config that turns on directory listing, a Content-Security-Policy that lets scripts run inline, a robots.txt that is missing or lets every crawler in, secret-looking `VITE_` variables that Vite would ship to the browser, migrations run by a container entrypoint, files a stranger can download from `public/`, deploy scripts with Windows line endings, shell scripts, server config and Dockerfiles that `.gitattributes` does not pin to LF, developer scripts in `scripts/` missing their twin, paths that differ only by letter case, `chmod 777`, and the PHP the deploy image tag names. Each one holds a CREED practice. Run `vendor/bin/proctor check` against the app path and fix what the report names. The proctor walks the aisles as well as reading the papers.

`node-eol`, `crlf-deploy-script` and `case-clash` can fail a run. The other nineteen warn, never fail: `mysql-eol` warns until Citadel's shared database server offers a supported MySQL, and a new check must not turn a passing app into a failing one.

## node-eol [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#node-eol)

`node-eol` grades every Node version the repository pins against the policy's `node` lines as of `--today`. The sources:

- `.nvmrc` and `.node-version` (the first line that is not a comment);
- package.json `volta.node`;
- an official `node` image in `.gitlab-ci.yml`, on an `image:` or `name:` line (`node:22`, `node:24-alpine`, `docker.io/library/node:22`, or one behind a registry host or a `$CI_DEPENDENCY_PROXY_...` prefix);
- an official `node` image on a `FROM` line in a `Dockerfile`, `Containerfile`, `Dockerfile.*` or `*.Dockerfile`.

Each source gets the same table as `php-floor`:

| State | Result |
| --- | --- |
| Active | pass, naming the active end date |
| Security only | warning, naming the security end date and the days left |
| End of life | fail, naming the security end date |
| Past the security end date plus the grace window | fail as `eol_grace_expired` |

An active override downgrades the eol fail to a warning, never the grace-expired one.

package.json `engines.node` is a declaration, not what runs, so its lowest allowed major is graded the same way but warns at worst (`proctor/node-eol/engines`). An odd major (21, 23, 25) is never an LTS line and never a target, so it warns wherever it is named (`proctor/node-eol/odd-major`).

No finding when the policy has no node component, when the repository names no Node version, for aliases (`lts/*`, `node`, `latest`), for image tags without a version (`node:lts-alpine`), and for another organization's image that happens to be called node (`someorg/node:14`).

Fix by moving the pin to an active even line, in every place the report names: the `.nvmrc`, the CI image and the Dockerfile should agree.

| Check | Rule id |
| --- | --- |
| `node-eol` | `proctor/node-eol` |
| `node-eol` | `proctor/node-eol/engines` |
| `node-eol` | `proctor/node-eol/odd-major` |

## mysql-eol [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#mysql-eol)

`mysql-eol` grades every MySQL or MariaDB version the repository names against the policy's `mysql` and `mariadb` lines as of `--today`. The sources:

- an official `mysql` or `mariadb` image on an `image:` line in a root `docker-compose*.yml` or `compose*.yml` (`mysql:8.0`, `mariadb:10.11`, `docker.io/library/mysql:8.4`, or one behind a registry host or a `$VAR` prefix);
- `SQUIRE_MYSQL_IMAGE=mysql:<version>` in `.env.example`.

A `@sha256:` digest after the tag is tolerated: the version still comes from the tag. Each source gets the same table as `php-floor`, except an active version stays silent instead of passing:

| State | Result |
| --- | --- |
| Active | silent |
| Security only | warning, naming the security end date and the days left |
| End of life | warning, naming the security end date |
| Past the security end date plus the grace window | warning as `eol_grace_expired` |

Every row warns, never fails, until Citadel offers a supported MySQL. No override is needed while that holds: every graded state already warns.

No finding when the policy has no `mysql` or `mariadb` component, when the repository names no database version, or for another organization's image that happens to be called mysql (`someorg/mysql:8.0`). A bare major tag such as `mysql:8` is a floating tag and gets a warning to pin a major.minor; it is not graded as a guessed line.

Fix by moving the image to an active line, in every place the report names: the compose file and the env example should agree.

| Check | Rule id |
| --- | --- |
| `mysql-eol` | `proctor/mysql-eol` |

## mysql-minimum [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#mysql-minimum)

`mysql-minimum` warns, never fails, when the app's MySQL or MariaDB image is below the minimum the policy records for its Laravel line: an app on Laravel 12 with `mysql:5.6` passes `mysql-eol`'s line lookup but cannot run its migrations. It reads the locked `laravel/framework` version from composer.lock, resolves its policy line, and takes the line's recorded `requires.mysql` and `requires.mariadb` minimums. The image is found the way `mysql-eol` finds it: an official `mysql` or `mariadb` image on an `image:` line in a root `docker-compose*.yml` or `compose*.yml`, and `SQUIRE_MYSQL_IMAGE=mysql:<version>` in `.env.example`; the version the tag names is what is compared.

Each declared image whose engine has a recorded minimum is compared with it: below the minimum, one warning per declaration (`proctor/mysql-minimum/below`) naming the declaration, such as `mysql 5.6 is below the 5.7 minimum Laravel 12 needs (docker-compose.yml:7)`. With at least one image graded and none below, one pass finding names the first graded image: `mysql 8.4 meets the 5.7 minimum Laravel 12 needs`. No finding when composer.lock has no `laravel/framework`, the line resolves to no policy line, the line records no minimums, or the repository names no database image with a version.

Fix by moving the image to a supported version, in every place the report names: the compose file and the env example should agree.

| Check | Rule id |
| --- | --- |
| `mysql-minimum` | `proctor/mysql-minimum` |
| `mysql-minimum` | `proctor/mysql-minimum/below` |

## env-outside-config [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#env-outside-config)

`env-outside-config` warns for every `env()` call in a Laravel app outside its config files. After `php artisan config:cache`, Laravel no longer loads .env, so the call returns null in production while it works on a laptop.

It runs only on a Laravel app: an `artisan` file at the root, or `laravel/framework` in composer.json `require`. It scans every `*.php` file except the top-level `config/` and `bootstrap/cache/`, and skips `tests/`, `vendor/`, `node_modules/`, `storage/` and `.git/` at any depth.

PHP is read on the syntax tree with names resolved, so `env()` in a comment or a string, a method named `env` (`$app->env()`) and a function imported from another namespace under the name `env` are not flagged. A Blade template is matched line by line and only with a quoted first argument (`{{ env('APP_NAME') }}`); Blade's own `@env('local')` directive is not a call.

Larastan enforces the same rule, so a call that carries its ignore marker for it (`@phpstan-ignore larastan.noEnvCallsOutsideOfConfig`, on the same line or on a comment line right above) was reviewed already. It is an info note (`proctor/env-outside-config/suppressed`), visible in the report but not counted. A closure in `bootstrap/app.php` that runs before config is loaded is the usual reason.

Fix by reading the variable in a config file (`'url' => env('APP_URL')` in `config/app.php`) and calling `config('app.url')` where it is used.

| Check | Rule id |
| --- | --- |
| `env-outside-config` | `proctor/env-outside-config` |
| `env-outside-config` | `proctor/env-outside-config/suppressed` |

## raw-identity-header [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#raw-identity-header)

`raw-identity-header` warns, never fails, when app code reads an identity header directly instead of taking the user from SESAME. Drawbridge, the gateway, signs the session into the `X-Sesame-Assertion` header and passes the user's claims as request headers (`REMOTE_USER`, `X-Authenticated-*`, `X-Drawbridge-*`, `OIDC_CLAIM_*`); only SESAME's gateway driver may open that pair, because it verifies the signature before a claim becomes the logged-in user (CREED auth-3). App code that reads the assertion or a claim header itself accepts whatever value the proxy, or a client, put there.

It runs on every app and scans every `*.php` file except `vendor/`, `node_modules/`, `storage/`, `tests/` and `.git/` at any depth.

PHP is read on the syntax tree with names resolved, so a header name in a comment or a log string, a variable named `$REMOTE_USER`, and `getenv()` with a computed argument are not flagged. Flagged read positions: a string key on `$_SERVER` or `$_ENV`, the quoted argument of `getenv()` or `apache_getenv()`, the quoted first argument of a method named `header`, `server`, `hasHeader`, `getHeader` or `getHeaderLine` (and of `get()` on a `->headers` object), and a string key on the result of `getallheaders()` or `apache_request_headers()`, directly or through a variable assigned from them.

Names match case-insensitively with `-` and `_` interchangeable. Where the read comes from `$_SERVER` or the environment (and from `request()->server()`, which reads the same bag) the `HTTP_` prefix Apache adds to request headers is accepted too. `X-Sesame-Assertion` is the signed assertion itself, so it is flagged like any other direct read; `PHP_AUTH_USER` is basic-auth material, so it is not an identity claim and is not flagged. A file that does not parse is skipped here; the portability check reports it.

Blade templates (`*.blade.php`) are not PHP until compiled, so a Blade line is matched with a pattern for `$_SERVER['...']` and `request()->header('...')` / `request()->server('...')`.

Fix by taking the user from SESAME (the gateway driver) and reading the claims it returns.

| Check | Rule id |
| --- | --- |
| `raw-identity-header` | `proctor/raw-identity-header` |

## raw-oci [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#raw-oci)

`raw-oci` warns, never fails, when app code talks to Oracle directly instead of reading through TELLER's named queries. TELLER is the stack's read-only Oracle layer: named queries with bound values, a read-only transaction and row caps, so one ad-hoc query cannot read more than the app should ever see.

It runs on every app and scans every `*.php` file except `vendor/`, `node_modules/`, `storage/`, `tests/` and `.git/` at any depth.

PHP is read on the syntax tree with names resolved, so an `oci_parse` in a comment or a log string, and a method call named `oci_parse` (`$db->oci_parse()`), are not flagged. Flagged calls: `oci_connect`, `oci_pconnect`, `oci_new_connect`, `ocilogon`, `ociplogon`, `ocinlogon`, `oci_parse` and `ociparse`, matched case-insensitively after namespace fallback to the global function, and `new PDO(...)` / `new \PDO(...)` whose first argument is a string literal starting with `oci:`. A file that does not parse is skipped here; the portability check reports it.

Blade templates (`*.blade.php`) are skipped: no Oracle calls belong in a template.

Fix by moving the read into a TELLER named query.

Two allowances turn a call into an info note whose message ends in `(allowed: <reason>)`: visible in every report, not counted.

- The app's own word: `// proctor-ignore raw-oci: <reason>` on the call's line or the line directly above it, for code that is the app's Oracle layer on purpose (for example a framework-free app's one Oracle helper, where every value is a bind). The reason is required. How markers work: [Overrides](https://proctor.apps.wayne.edu/docs/guides/overrides.html#allowing-a-warning-in-place-proctor-ignore-markers).
- Squire's kit: a file listed in the `files` object of the app's `.squire.json` whose content still has the sha256 recorded there (line endings normalized to LF, as Squire hashes), such as Squire's deploy-time Oracle probe `oracle-check.php`. That file is the stack's code, not the app's. Once the app edits it, the hash no longer matches and the call warns like any other.

| Check | Rule id |
| --- | --- |
| `raw-oci` | `proctor/raw-oci` |

## oracle-sql-interpolation [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#oracle-sql-interpolation)

`oracle-sql-interpolation` warns, never fails, when SQL sent to Oracle is built from PHP values instead of bound values: an interpolated string (a double-quoted string or heredoc with a `$var` or `{$expr}` part) or a concatenation with at least one leaf that is not a plain string literal (`'a' . 'b'` is fine; `'a' . $id` is built). A value spliced into the query text is a place where crafted input can change what the query means.

It runs on every app and scans every `*.php` file except `vendor/`, `node_modules/`, `storage/`, `tests/` and `.git/` at any depth.

PHP is read on the syntax tree with names resolved, so an interpolated string in a comment or a log line is not flagged. Flagged calls: `oci_parse` and `ociparse`, matched case-insensitively after namespace fallback to the global function, whose second argument is built SQL, and, on apps whose composer.json requires `yajra/laravel-oci8` (what makes the DB facade talk to Oracle), `DB::select`, `DB::selectOne`, `DB::statement`, `DB::unprepared`, `DB::insert`, `DB::update` and `DB::delete` (the class as written `DB` or resolving to `Illuminate\Support\Facades\DB`) whose first argument is built SQL. A variable, a call result, `sprintf`, a nowdoc or a heredoc without interpolation is not flagged: the check cannot tell where the text came from. A file that does not parse is skipped here; the portability check reports it.

Blade templates (`*.blade.php`) are skipped: no SQL belongs in a template.

Fix by binding the values instead:

```php
$stmt = oci_parse($conn, 'SELECT NAME FROM PEOPLE_V WHERE ID = :id');
oci_bind_by_name($stmt, ':id', $id);

DB::select('SELECT NAME FROM PEOPLE_V WHERE TERM = :term', ['term' => $term]);
```

or move the read into a TELLER named query. One warning per call, each naming the call, the file and the line.

| Check | Rule id |
| --- | --- |
| `oracle-sql-interpolation` | `proctor/oracle-sql-interpolation` |

## oracle-credentials-literal [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#oracle-credentials-literal)

`oracle-credentials-literal` warns, never fails, when an Oracle password is written into committed code or files. TELLER is the stack's read-only Oracle layer and reads its own credentials from the environment (`TELLER_PASSWORD` or `TELLER_PASSWORD_FILE`), so a password typed into the repository ships with it: anyone who can read the repository can read the database.

It runs on every app and scans every committed file except `vendor/`, `node_modules/`, `storage/`, `tests/` and `.git/` at any depth.

Flagged: a wallet by name (`cwallet.sso`, `ewallet.p12` or `ewallet.pem`), one warning per file; a `tnsnames.ora` or `sqlnet.ora` with a `PASSWORD =` line, one warning per file on that line; an `oci_connect`, `oci_pconnect` or `oci_new_connect` call (case-insensitive, after namespace fallback to the global function) whose second argument is a non-empty string literal; and any plain string literal in a `*.php` file in the user/password@host:port/service connect string form. A password from `env()` or `getenv()`, a variable, a constant or a method call, an empty string, a one-argument `oci_connect`, a method call named like the OCI function and a plain path such as `docs/readme.md` are not flagged. Blade templates (`*.blade.php`) are skipped, and a file that does not parse is skipped here; the portability check reports it.

Fix by removing the credential from git, rotating it, and reading it from the environment through TELLER:

```php
$conn = oci_connect('report_ro', getenv('TELLER_PASSWORD'), $dsn);
```

One warning per finding, sorted by file and then line. The message names the file, the line and the call, never the password.

| Check | Rule id |
| --- | --- |
| `oracle-credentials-literal` | `proctor/oracle-credentials-literal` |

## app-key [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#app-key)

`app-key` warns when the repository gives away the Laravel APP_KEY, or makes a leaked one worse. Whoever holds the key can forge encrypted payloads the app will unserialize, which can mean code execution.

| Rule id | Warns when |
| --- | --- |
| `proctor/app-key/committed-env` | A real env file is committed: `.env`, `.env.production`, or any `.env.*` that is not an example or a test file. |
| `proctor/app-key/committed-key` | A committed env file, examples included, sets `APP_KEY` or `APP_PREVIOUS_KEYS` to a real key (`base64:` and 16 or 32 bytes), or `config/app.php` carries one as a literal. The key is never printed. |
| `proctor/app-key/cookie-sessions` | `SESSION_DRIVER=cookie` in a committed env file, or a `cookie` default in `config/session.php`: every session is sealed with the APP_KEY, so a leaked key opens all of them. |

A real env file is graded only when PROCTOR knows it is committed: git lists it, or `CI`, `GITLAB_CI` or `GITHUB_ACTIONS` is set, where the checkout holds only what the repository holds. A developer's own `.env` on a laptop never raises a flag. Example files (`.example`, `.dist`, `.sample`, `.template`) are always graded; test files (`.env.testing`, `.env.test`, `.env.ci`, `.env.dusk.*`) are skipped.

Fix by running `git rm --cached` on the file, adding it to .gitignore and committing a `.env.example` with placeholders. Then rotate the key with `php artisan key:generate` on every environment that used it, and every other secret the file held. Move sessions to the `database` or `redis` driver.

| Check | Rule id |
| --- | --- |
| `app-key` | `proctor/app-key` |
| `app-key` | `proctor/app-key/committed-env` |
| `app-key` | `proctor/app-key/committed-key` |
| `app-key` | `proctor/app-key/cookie-sessions` |

## app-debug [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#app-debug)

`app-debug` warns, never fails, when a committed env, deploy or CI file sets `APP_DEBUG` to a truthy value: `true` or `1`, case-insensitive, with optional spaces around `=` or `:`. A debug build shows stack traces and environment values to whoever requests the page, so it must stay off in production; Laravel reads `APP_DEBUG` in `config/app.php`. It reports, and is not in the deploy gate.

Scanned: `.env.production` at the root, every file under a top-level `deploy/` or `deployments/` directory at any depth, and the CI pipelines (`.gitlab-ci.yml` and every `.github/workflows/*.yml`). Skipped at any depth: `vendor/`, `node_modules/` and `.git/`. One warning per file, on the line of its first true value; a file that cannot be read is skipped. It never reads `.env` (a committed `.env` is the app-key check's finding) or `.env.example`, the local-development template where debug is expected to be on.

Fix by setting `APP_DEBUG=false` in the file the report names.

| Check | Rule id |
| --- | --- |
| `app-debug` | `proctor/app-debug` |
| `app-debug` | `proctor/app-debug/enabled` |

## app-env [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#app-env)

`app-env` warns, never fails, when a committed env, deploy or CI file sets `APP_ENV` to a literal environment that is not `production` (case-insensitive, optional spaces around `=` or `:`). A deployed environment runs as production, so a template, deploy script or CI pipeline that pins `staging` or `local` ships the wrong border with the release (D-133). It reports, and is not in the deploy gate.

Scanned: `.env.production` and `.env.squire.example` at the root, every file under a top-level `deploy/` or `deployments/` directory at any depth, and the CI pipelines (`.gitlab-ci.yml` and every `.github/workflows/*.yml`). Skipped at any depth: `vendor/`, `node_modules/` and `.git/`. One warning per file, on the line of its first flagged value; a file that cannot be read is skipped. A value that starts with `$` (a variable reference) is not flagged, and a line whose first non-space character is `#` is skipped. It never reads `.env` (a committed `.env` is the app-key check's finding) or `.env.example`, the local-development template where another environment is expected.

Fix by setting `APP_ENV=production` in the file the report names.

| Check | Rule id |
| --- | --- |
| `app-env` | `proctor/app-env` |
| `app-env` | `proctor/app-env/not-production` |

## fake-driver [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#fake-driver)

`fake-driver` fails when a committed env, deploy or CI file allows SESAME's fake driver: `SESAME_DRIVER=fake` or `SESAME_FAKE_ALLOWED=true`, case-insensitive, with optional spaces around `=` or `:`. The fake driver signs anyone in without an identity provider, so it belongs in local and test environments only; a production config must use `cas` (or another real driver) and never set `SESAME_FAKE_ALLOWED`. It is not in the deploy gate.

Scanned: `.env.production` and `.env.squire.example` at the root, every file under a top-level `deploy/` or `deployments/` directory at any depth, and the CI pipelines (`.gitlab-ci.yml` and every `.github/workflows/*.yml`). Skipped at any depth: `vendor/`, `node_modules/` and `.git/`. One failure per file, on the line of its first match; a file that cannot be read is skipped. It never reads `.env` (a committed `.env` is the app-key check's finding) or `.env.example`, the local-development template where the fake driver belongs.

Fix by setting `SESAME_DRIVER=cas` (or another real driver) and removing `SESAME_FAKE_ALLOWED` from the file the report names.

| Check | Rule id |
| --- | --- |
| `fake-driver` | `proctor/fake-driver` |
| `fake-driver` | `proctor/fake-driver/enabled` |

## display-errors [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#display-errors)

`display-errors` warns, never fails, when a committed php.ini, .user.ini or .htaccess turns `display_errors` on or `log_errors` off. CREED runtime-and-headers keeps `display_errors` Off and `log_errors` On in production: a committed ini or .htaccess that flips them ships stack traces to users and closes the log. It reports, and is not in the deploy gate.

Scanned: any `*.ini` file at the app root and at any depth under a top-level `public/`, `deploy/`, `deployments/` or `docker/` directory, and every `.htaccess` at the root or at any depth under those folders. Skipped at any depth: `vendor/`, `node_modules/`, `.git/` and anything under `tests/`; a file whose base name contains `dev`, `local` or `development` (case-insensitive), such as `php.dev.ini`, is the local-development template and is skipped too. A line whose first non-space character is `;` or `#` is ignored; a file that cannot be read is skipped.

In an ini file, `display_errors = <v>` (spaces optional, key case-insensitive) is on when `<v>`, with optional quotes, is `On`, `1`, `true`, `yes`, `stdout` or `stderr` (`proctor/display-errors/on`); `log_errors = <v>` is off when `<v>` is `Off`, `0`, `false` or `no` (`proctor/display-errors/log-off`). The value stops at the first `;` outside quotes, as PHP reads the rest as an inline comment: `display_errors = On ; temporary` is on, and `display_errors = "On;x"` is the value `on;x`, which is not. In an .htaccess, `php_flag display_errors on` or `php_value display_errors 1` (case-insensitive) is on, and `php_flag log_errors off` or `php_value log_errors 0` is off. One warning per file per rule, on the line of its first match.

Fix by keeping `display_errors` Off and `log_errors` On in the file the report names.

| Check | Rule id |
| --- | --- |
| `display-errors` | `proctor/display-errors` |
| `display-errors` | `proctor/display-errors/on` |
| `display-errors` | `proctor/display-errors/log-off` |

## directory-listing [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#directory-listing)

`directory-listing` warns, never fails, when a committed .htaccess or server config turns on directory listing. CREED production says the web server must not list directory contents: a config that leaves Apache's `Indexes` option or nginx's `autoindex` on hands every visitor the folder's inventory. It reports, and is not in the deploy gate.

Scanned: every `.htaccess` at the app root and at any depth under a top-level `public/`, `deploy/`, `deployments/` or `docker/` directory, and every `*.conf` at any depth under a top-level `deploy/`, `deployments/` or `docker/` directory. Skipped at any depth: `vendor/`, `node_modules/`, `.git/` and anything under `tests/`; a file that cannot be read is skipped. A line whose first non-space character is `#` is ignored.

A line turns on directory listing when it is an Apache `Options` directive (case-insensitive, leading spaces allowed) whose arguments carry `+Indexes`, a bare `Indexes` or `All`, unless the same line also has `-Indexes` after it, or when it is an nginx `autoindex on;` (case-insensitive, spaces allowed before the `;`). `Options -Indexes`, `Options FollowSymLinks` and `autoindex off;` pass. One warning per file, on the line of its first match.

Fix by keeping `Indexes` off (`Options -Indexes`) and `autoindex off;` in the file the report names.

| Check | Rule id |
| --- | --- |
| `directory-listing` | `proctor/directory-listing` |
| `directory-listing` | `proctor/directory-listing/indexes` |

## csp-unsafe-inline [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#csp-unsafe-inline)

`csp-unsafe-inline` warns, never fails, when committed app config, server config or an example env file lets scripts run inline. CREED runtime-and-headers says an app should not weaken the default Content-Security-Policy with `'unsafe-inline'` for scripts: HELMET gives every page a nonce instead, and `'unsafe-inline'` in a script source lets any injected `<script>` run. It reports, and is not in the deploy gate.

Scanned: every `*.php` directly in a top-level `config/` or `bootstrap/` directory, `public/index.php`, and every `*.php` at any depth under a top-level `app/` directory; every `.htaccess` at the app root and at any depth under a top-level `public/`, `deploy/`, `deployments/` or `docker/` directory, and every `*.conf` at any depth under a top-level `deploy/`, `deployments/` or `docker/` directory; and `.env.example` and `.env.production` at the root, where only the lines that start with `HELMET_CSP=` are read. Skipped at any depth: `vendor/`, `node_modules/`, `.git/` and anything under `tests/`; a file that cannot be read is skipped. A line whose first non-space characters are `//`, `#` or `*` (a PHP or shell comment, or a docblock line) is ignored.

A directive counts when its name is `script-src`, `script-src-elem` or `script-src-attr` (case-insensitive), and it warns when its value list carries `'unsafe-inline'` (with the single quotes, case-insensitive). In a header string (server config, an env line, or a PHP string such as `"script-src 'self' 'unsafe-inline'; img-src *"`) the value list runs from the directive name to the next `;`, the end of the quoted string or the end of the line. In a PHP array (`'script-src' => ["'self'", "'unsafe-inline'"]`, the key in single or double quotes) it runs from the `=>` to the first `]` after it, which may be on a later line. `style-src`, `style-src-elem` and `style-src-attr` never warn: HELMET's own default keeps `style-src-attr 'unsafe-inline'`. A nonce or `'strict-dynamic'` beside the `'unsafe-inline'` still warns, and a report-only policy does too. One warning per file, on the line where the first offending `'unsafe-inline'` appears.

Fix by removing `'unsafe-inline'` from the script source in the file the report names and letting HELMET's CSP nonce carry the inline scripts.

| Check | Rule id |
| --- | --- |
| `csp-unsafe-inline` | `proctor/csp-unsafe-inline` |
| `csp-unsafe-inline` | `proctor/csp-unsafe-inline/script-src` |

## robots-txt [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#robots-txt)

`robots-txt` warns, never fails, when a served app commits no `public/robots.txt`, or one that lets every crawler in by default. CREED production says every app must set robots.txt to keep spiders out unless crawling is wanted (WSU developer standards, 2024). It reports, and is not in the deploy gate.

It applies only to an app with a committed `public/index.php`, the served folder `served-folder` reads; without one it emits no finding at all. Only committed files count: the git-tracked files, or the files on disk when git cannot be asked.

- `proctor/robots-txt/missing`: no committed `public/robots.txt`.
- `proctor/robots-txt/allows-all`: no group for `User-agent: *` holds `Disallow: /` or `Allow: /`. Laravel's skeleton ships `User-agent: *` with an empty `Disallow:`, which lets everyone in without anyone deciding so. `Disallow: /admin` and `Allow: /public` cover one corner, not the hall, and a rule under `User-agent: Googlebot` speaks only for Googlebot.
- `proctor/robots-txt` (pass): a group for `User-agent: *` holds `Disallow: /`, which keeps every crawler out, or `Allow: /`, which is a written choice to be crawled. A group with both passes too: it is already a decision.

Field names are case-insensitive, everything from a `#` to the end of its line is a comment, and blank lines are ignored. A group is the run of rules after one or more `User-agent` lines, so `User-agent: Googlebot` and `User-agent: *` on consecutive lines share the rules that follow. `Disallow: /` and `Allow: /` with trailing spaces count; Windows line endings and a byte order mark are fine.

Fix by committing a `public/robots.txt` that keeps every crawler out:

```text
User-agent: *
Disallow: /
```

An app that wants crawling, such as a public front page, says so in the same file instead, and passes:

```text
User-agent: *
Allow: /
```

| Check | Rule id |
| --- | --- |
| `robots-txt` | `proctor/robots-txt` |
| `robots-txt` | `proctor/robots-txt/missing` |
| `robots-txt` | `proctor/robots-txt/allows-all` |

## vite-secrets [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#vite-secrets)

`vite-secrets` warns, never fails, when a secret-looking variable carries Vite's `VITE_` prefix. Vite exposes every `VITE_` variable to the client code it bundles, so the value ships to every visitor's browser, and a name that says it holds a secret is a leak waiting for a value. It reports, and is not in the deploy gate.

Two places are read:

- Env files (`proctor/vite-secrets/env-file`): a line that declares a secret-looking `VITE_` name, `export` allowed. Example files (`.env.example` and any `.env.*` whose name has an `example`, `dist`, `sample` or `template` part) are meant to be committed and are always read, at any depth. Every other `.env*` file is read only when PROCTOR knows it is committed: git lists it, or `CI`, `GITLAB_CI` or `GITHUB_ACTIONS` is set. The `.env` on a developer's laptop is never opened.
- Front-end code (`proctor/vite-secrets/source`): a `.js`, `.mjs`, `.cjs`, `.jsx`, `.ts`, `.mts`, `.cts`, `.tsx`, `.vue` or `.svelte` file under the top-level `resources/js/` or `src/` that reads one as `import.meta.env.VITE_...` or `import.meta.env['VITE_...']`. Lines that start with `//`, `/*` or `*` are comments and are skipped.

A name is secret-looking when a word of it after `VITE_` (words split on `_`, any case) is `SECRET`, `TOKEN`, `PASSWORD`, `PASSWD`, `PASSPHRASE`, `CREDENTIAL` (or a plural) or `APIKEY`, or starts with `PRIVATE`; when `KEY` follows `API`, `ACCESS`, `SIGNING` or `ENCRYPTION`; or when the name is `VITE_APP_KEY`, Laravel's own key. Pusher and Reverb app keys (`VITE_PUSHER_APP_KEY`, `VITE_REVERB_APP_KEY`) are public by design and pass; their `..._APP_SECRET` does not.

Only the name is matched: the value after `=` is never parsed or printed, and the process environment is never read. Skipped at any depth: `vendor/`, `node_modules/` and `.git/`. One warning per line (one per name when a line reads two). With nothing to flag, one pass when the app uses Vite (a root `vite.config.*`, or `vite` in package.json `dependencies` or `devDependencies`): `no secret-looking VITE_ variable is committed or read by the front-end code`; otherwise no finding.

Fix by keeping the secret on the PHP side under a name without the `VITE_` prefix, and having the front end call a route that uses it. A value that is public by design (a maps browser key restricted by referrer) can keep its prefix under a name that does not say secret.

| Check | Rule id |
| --- | --- |
| `vite-secrets` | `proctor/vite-secrets` |
| `vite-secrets` | `proctor/vite-secrets/env-file` |
| `vite-secrets` | `proctor/vite-secrets/source` |

## entrypoint-migrate [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#entrypoint-migrate)

`entrypoint-migrate` warns, never fails, when a container entrypoint runs migrations at start: with two replicas both would run `migrate` at the same moment, and a failed migration crash-loops the container, so WELD practice W24 runs migrations once per release as a job, never in an entrypoint. It reports, and is not in the deploy gate.

Scanned: every file whose name contains `entrypoint` (case-insensitive) at any depth; Dockerfiles themselves are not read. Skipped at any depth: `vendor/`, `node_modules/` and `.git/`. A line is flagged when, after removing a trailing shell comment, it contains `artisan migrate` followed by whitespace, `;`, `&`, `|`, a quote or the end of the line, so `migrate --force` and a bare `migrate` flag while `migrate:status`, `migrate:fresh` and the other subcommands do not; a line whose first non-space character is `#` is ignored. A line inside a shell `case` branch whose label is `migrate)` or `migrate|...)`, with optional spaces before it, is not flagged: the branch runs from its label line to the next line ending in `;;`, or to `esac`. That is the shape Squire's own entrypoint takes, where the `migrate` role runs once as a job. One warning per file, on the line of its first flagged line; a file that cannot be read is skipped.

Fix by moving the migration out of the entrypoint and running it once per release as a job.

| Check | Rule id |
| --- | --- |
| `entrypoint-migrate` | `proctor/entrypoint-migrate` |
| `entrypoint-migrate` | `proctor/entrypoint-migrate/runs` |

## image-php [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#image-php)

`image-php` reads the deploy image named in parity.json and grades the PHP version its tag names against the policy as of `--today`. The tag must end in `php-apache:<X.Y>r<n>` (for example `citadel/php-apache:8.5r3`), with `php-apache` at the start of the value or right after a `/`, so a registry-prefixed image such as `registry.example/x/php-apache:8.5r3` is read the same way; any other image, or a tag without a version, says nothing here. Active passes, security-only warns, eol and eol_grace_expired warn, and a line the policy does not list warns that its support cannot be graded (`proctor/image-php`). A stale image serves an unsupported PHP even when composer.json is fine, which is why the check exists; it warns and never fails, and is not in the deploy gate. It says nothing when parity.json is missing, unreadable, not valid JSON, or has no string `image`, because other checks own those verdicts.

Fix by moving the image to a newer php-apache tag.

| Check | Rule id |
| --- | --- |
| `image-php` | `proctor/image-php` |

## served-folder [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#served-folder)

`served-folder` warns when a committed file under the top-level `public/` is something a stranger should not be able to download:

- a PHP file that calls `phpinfo()`, which shows the server configuration and environment (`proctor/served-folder/phpinfo`);
- a database dump (`*.sql`, `*.sql.gz`, `*.sql.zip`, `*.sql.bz2`, `*.dump`), a backup or editor copy (`*.bak`, `*.backup`, `*.old`, `*.orig`, `*.swp`, `*.swo`, a name ending in `~`), a log, an env file, or a database admin tool (`adminer*.php`) (`proctor/served-folder/debug-file`).

No finding when the app has no `public/` folder. Fix by deleting the file, or moving it out of `public/` and out of the repository.

| Check | Rule id |
| --- | --- |
| `served-folder` | `proctor/served-folder` |
| `served-folder` | `proctor/served-folder/debug-file` |
| `served-folder` | `proctor/served-folder/phpinfo` |

## crlf-deploy-script [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#crlf-deploy-script)

`crlf-deploy-script` fails when a deploy script has Windows line endings (CRLF): bash on Linux reads the carriage return as part of each command, so `set -e` becomes `set -e\r` and the script breaks on the host that runs it.

Scanned: the top-level `build.sh` and `release.sh`, and every `.sh` file under a `deployments/`, `deploy_scripts/`, `deploy/` or `scripts/` directory at any depth. Skipped at any depth: `vendor/`, `node_modules/` and `.git/`. One finding per file, on the line of its first carriage return.

Warns (`proctor/crlf-deploy-script/no-gitattributes`) when the app has a deploy script and `.gitattributes` has no `*.sh`, `**/*.sh` or `*` line with `eol=lf`.

Fix by converting the file to LF (`sed -i 's/\r$//' build.sh`, or the editor's line-ending setting) and adding `*.sh text eol=lf` to .gitattributes, so Git keeps it LF on every machine.

| Check | Rule id |
| --- | --- |
| `crlf-deploy-script` | `proctor/crlf-deploy-script` |
| `crlf-deploy-script` | `proctor/crlf-deploy-script/no-gitattributes` |

## gitattributes-eol [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#gitattributes-eol)

`gitattributes-eol` warns, never fails, when the files a Linux container reads line by line are not pinned to LF line endings. A carriage return in a shell script, an Apache or nginx `.conf` or a Dockerfile breaks the container that reads it, and Git on Windows adds one easily. CREED every-os asks every repo for a `.gitattributes` with `* text=auto eol=lf`, and anything that runs on a Linux host to be LF. It reports, and is not in the deploy gate.

- `proctor/gitattributes-eol/not-pinned`: a kind of file the app has is not pinned. The kinds are `*.sh`, `*.conf`, and `Dockerfile` with `*.Dockerfile`; a kind the app has no file of is not asked about. Every file of the kind must come out of `.gitattributes` with `eol=lf` and `text` not unset. One warning, on `.gitattributes`, naming the first unpinned file of each kind and the exact lines to add.
- `proctor/gitattributes-eol/crlf`: a `Dockerfile`, `*.Dockerfile` or `*.conf` at any depth under the top-level `deploy/` or `.squire/` has a carriage return on disk. One warning per file, on the line of its first carriage return. Shell scripts there are left to `crlf-deploy-script`, which fails on them.
- `proctor/gitattributes-eol` (pass): every kind the app has is pinned and no file under `deploy/` or `.squire/` has a carriage return, or the app has nothing to pin.

The attributes are worked out the way Git works them out: every `.gitattributes` from the app root down to the file's folder, lines in order, so a later line, or a file in a deeper folder, wins over an earlier one. These forms pin a file:

- one line per kind: `*.sh text eol=lf`, `*.conf text eol=lf`, `Dockerfile text eol=lf`, `*.Dockerfile text eol=lf`;
- a broader line: `* text=auto eol=lf` or `* text eol=lf`;
- `eol=lf` without `text` (Git treats the file as text), and the old `crlf=input`;
- a pattern with a folder (`/deploy/*.conf`, anchored to the folder its `.gitattributes` sits in), with `**` (`**/Dockerfile`, `deploy/**/*.conf`), `?` or a `[...]` class, following Git's matching: `*` and `?` never cross a `/`;
- a `.gitattributes` in a subfolder, for the files under it.

These undo a pin when they come later: `-text`, `binary`, `eol=crlf`, `-eol` and `!eol`. `* text=auto` alone does not pin: it normalizes on commit, but a Windows checkout still writes CRLF. Blank lines, `#` comments and `[attr]` macro definitions are skipped, and a macro of your own is not expanded. Only the `.gitattributes` files inside the app path are read: not one above it, `.git/info/attributes` or `core.attributesFile`. `vendor/`, `node_modules/`, `.git/` and `tests/` are skipped at any depth.

Fix by adding the lines the message names at the end of `.gitattributes` (or one broader line), converting any file with CRLF to LF, then renormalizing what is already committed:

```text
*.sh text eol=lf
*.conf text eol=lf
Dockerfile text eol=lf
*.Dockerfile text eol=lf
```

```bash
git add --renormalize .
git commit -m "Pin shell scripts, server config and Dockerfiles to LF"
```

| Check | Rule id |
| --- | --- |
| `gitattributes-eol` | `proctor/gitattributes-eol` |
| `gitattributes-eol` | `proctor/gitattributes-eol/not-pinned` |
| `gitattributes-eol` | `proctor/gitattributes-eol/crlf` |

## script-pair [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#script-pair)

`script-pair` warns, never fails, when a developer script ships without its twin. CREED every-os asks every developer script to ship as a `.ps1` and `.sh` pair that do the same thing, or as one PHP command, so a script with no twin for the other operating system is visible instead of silent. It reports, and is not in the deploy gate.

- `proctor/script-pair/missing-ps1`: a `.sh` under the top-level `scripts/` directory has no `.ps1` at the same path minus the extension. One warning per unpaired script, on line 1.
- `proctor/script-pair/missing-sh`: a `.ps1` under the top-level `scripts/` directory has no `.sh` at the same path minus the extension. One warning per unpaired script, on line 1.
- `proctor/script-pair/squire-owned`: an unpaired script whose app-relative path is a key of the `files` object of the app's `.squire.json` is a Squire kit file that runs on the deploy host, not a developer machine. One info note per such script, on line 1; visible in the report, not counted.
- `proctor/script-pair/single-os`: an unpaired script that carries `# proctor-ignore script-pair: <reason>` anywhere in one of its first 10 lines, with a non-empty reason, is single-OS by its own word. One info note per such script, on the marker's line; visible in the report, not counted.
- `proctor/script-pair` (pass): every developer script in `scripts/` has its twin, or the app has no `scripts/` directory.

Scanned: files at any depth under the top-level `scripts/` directory only (not `deploy/`, `bin/` or anything else), whose name ends in `.sh` or `.ps1` (case-sensitive). Skipped at any depth: `vendor/`, `node_modules/` and `.git/`. Pairing is by the same path minus the extension, in the same folder: `scripts/a11y.sh` pairs with `scripts/a11y.ps1`, `scripts/tools/x.sh` with `scripts/tools/x.ps1`; a twin in another folder does not count.

Fix by adding the missing twin with the same path minus the extension, doing the same thing, or by making the script one PHP command instead. A script that runs only on the deploy host or only inside a CI container can say so with `# proctor-ignore script-pair: <reason>` in its first 10 lines.

| Check | Rule id |
| --- | --- |
| `script-pair` | `proctor/script-pair` |
| `script-pair` | `proctor/script-pair/missing-ps1` |
| `script-pair` | `proctor/script-pair/missing-sh` |
| `script-pair` | `proctor/script-pair/squire-owned` |
| `script-pair` | `proctor/script-pair/single-os` |

## case-clash [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#case-clash)

`case-clash` fails when two paths differ only by letter case (`Docs/Guide.md` and `docs/guide.md`): macOS and Windows ignore case, so one checkout silently overwrites the other, and a Linux host then autoloads a different file than the developer edited.

Scanned: every file and directory under the app path. Skipped at any depth: `vendor/`, `node_modules/` and `.git/`. One finding per topmost clash, naming every colliding path; a clash below a clashing directory is part of it, not its own finding.

Fix by keeping one name and removing the duplicate: `git rm docs/guide.md`, or `git mv` it to a different name.

| Check | Rule id |
| --- | --- |
| `case-clash` | `proctor/case-clash` |

## world-writable [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#world-writable)

`world-writable` warns when the repository sets mode 777, which lets any process on the host change the file or folder:

- `chmod` with `777`, `0777`, `a+rwx` or `ugo+rwx` (flags such as `-R` allowed) in a shell script, a `Dockerfile` or `Containerfile`, a `Makefile`, `.gitlab-ci.yml`, or the `scripts` of composer.json and package.json;
- a PHP `chmod()` call whose mode is the literal `0777`.

Comment lines, the sticky `1777` and `mkdir()` (the umask still applies to it) are not flagged; `tests/` is skipped.

Fix by giving the web server user write access to the folders it needs (`storage/` and `bootstrap/cache/` in Laravel) and nothing more. Whether the container runs as a non-root user is a runtime fact, outside what PROCTOR reads.

| Check | Rule id |
| --- | --- |
| `world-writable` | `proctor/world-writable` |

## Related [#](https://proctor.apps.wayne.edu/docs/guides/check-app.html#related)

- [Checks](https://proctor.apps.wayne.edu/docs/guides/checks-overview.html)
- [PHP checks](https://proctor.apps.wayne.edu/docs/guides/check-php.html)
- [Overrides](https://proctor.apps.wayne.edu/docs/guides/overrides.html)
- [Rule ids](https://proctor.apps.wayne.edu/docs/reference/rule-ids.html)
