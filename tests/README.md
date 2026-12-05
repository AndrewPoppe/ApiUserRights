# Tests

## PHPUnit (unit/integration)

Run from the module directory with the External Module framework's PHPUnit:

```sh
cd <redcap>/modules/api_user_rights_vX.Y.Z
<redcap>/external_modules/vendor/bin/phpunit          # if the framework is overridden in <redcap>/external_modules
<redcap>/redcap_vX.Y.Z/ExternalModules/vendor/bin/phpunit   # otherwise
```

- Test classes must live directly in `tests/` (the framework derives the module from their location).
- Module settings are kept in memory while testing, and `log()` calls are captured by a spy, so the suite does not
  write module settings or module/project logs. (REDCap's bootstrap still records a page view for the run.) Some
  tests read existing projects/users (read-only) and are skipped if none qualify.
- PHP warnings and deprecations raised by module code fail the test.
- `MethodDefinitionsTest::testEveryRedcapApiEndpointIsGatedOrExempt` fails when a REDCap upgrade adds an API endpoint
  the module does not know about yet: add it to `ApiUserRights::$methods` (or `$exemptContent`).

## Playwright (end-to-end)

The e2e tests run against a live REDCap server, using dedicated test accounts and a dedicated project.

```sh
cd tests/playwright
npm ci                              # or: npm install
php setup/e2e_env.php setup         # create/refresh aur_e2e_* users, "AUR E2E Test Project", API tokens
npx playwright test                 # all tests (or: npm run test:api / npm run test:ui)
php setup/e2e_env.php teardown      # optional: suspend the test users, revoke tokens, delete the test project
```

- `setup` writes the test users' password and API tokens to `$HOME/.aur-e2e-env.json` (mode 0600; override the path
  with `AUR_E2E_ENV_FILE`). It refuses to write inside the web server's document root (taken to be the parent of the
  REDCap directory). The password is random unless `AUR_E2E_PASSWORD` is set; accounts that never log in get an
  unrecorded random password. Test users start with no project privileges except those the tests need.
- The module must be enabled system-wide; `setup` enables it in the test project only. The test project is
  recognized by its title and project note, and `setup`/`teardown` refuse to touch any other project.
- Module directories are web-accessible, so `setup/e2e_env.php` only runs from the command line, and Playwright
  artifacts (which can contain passwords and tokens) are written to `$HOME/.cache/aur-e2e-results`, created with
  mode 0700 (override with `AUR_E2E_OUTPUT_DIR`).
- Browser tests use REDCap's base URL. If that hostname resolves to another machine, it is mapped to 127.0.0.1
  (override with `AUR_E2E_HOST_RESOLVER_RULES`, or set `AUR_E2E_BASE_URL` / `AUR_E2E_API_URL`).
- REDCap permanently bans an IP address that exceeds its page-hit rate limit (600/minute by default, API calls
  included). The API helper spaces requests at least 200 ms apart (`AUR_E2E_API_INTERVAL_MS`).
- `api_enforcement.spec.js` checks that `disable-external-module-hooks` (in the query string or POST body) does not
  bypass enforcement. It fails on framework versions without commit `ae256930`.
