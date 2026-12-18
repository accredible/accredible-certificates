# accredible-certificates review guidelines

Rules for reviewing this WordPress plugin. Flag code that breaks them; don't restate them when it
doesn't.

## Sources

These guidelines cover what is specific to this plugin. For anything they don't cover, follow the
WordPress developer docs:

- Coding standards: https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/
- Plugin handbook: https://developer.wordpress.org/plugins/
- Security: https://developer.wordpress.org/apis/security/
- Plugin directory guidelines: https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/
- WPCS sniffs: https://github.com/WordPress/WordPress-Coding-Standards

Those docs describe the latest WordPress and PHP. When they recommend syntax or an API that doesn't
work on PHP 7.4, the Compatibility section below wins: don't suggest it.

## Compatibility

The plugin declares `Requires PHP: 7.4` (plugin header in `class-accredible-certificates.php` and
`readme.txt`). `.phpcs.xml.dist` runs PHPCompatibility with `testVersion` `7.4-`, and CI tests PHP
7.4 to 8.4 against WordPress 6.2 to 7.2.

- No PHP 8-only syntax: union types, `mixed`/`static`/`never` return types, constructor property
  promotion, `match`, named arguments, the nullsafe operator `?->`, enums, `readonly`, first-class
  callable syntax, trailing commas in parameter lists. PHP 7.4 syntax (`??`, `??=`, arrow
  functions, typed properties) is fine.
- Don't suggest rewriting existing code to newer syntax, `final` classes, or short `[]` arrays: the
  codebase uses long `array( ... )` syntax throughout, and `Users_List` is tested through an
  injectable constructor that `final` would break.
- No runtime Composer dependencies. `vendor/` is dev tooling only and doesn't ship (`.distignore`);
  plugin code must never `require` from it. HTTP calls go through WordPress' HTTP API.
- Moving the PHP floor is its own change that updates both `Requires PHP:` lines, `testVersion` and
  the lowest CI matrix row together. Flag it if it's bundled into anything else.

## Public contract

Installed sites depend on these. Renaming or removing one needs a migration that keeps the old name
working for at least a release; flag a bare rename.

- The `[accredible_credential]` shortcode and its `image`, `limit` and `style` attributes.
- The `accredible_widget` widget ID base.
- Options `api_key`, `automatically_issue_certificates` and `accredible_db_version`.
- Table `{$wpdb->prefix}accredible_mapping` and its columns.
- Cron hook `hourly_certificate_issuance`.
- Admin page slugs `certificates-admin` and `accredible_certificates`.
- Class names `Accredible_Certificates`, `Users_List` and `Accredible_Widget`.

Activation must stay idempotent: `add_option()` (not `update_option()`) for defaults, `dbDelta()`
for the table, and no duplicate cron schedule.

## Security

Admin pages run with `list_users` / `manage_options`, and output combines request parameters, the
WordPress user table and Accredible API responses. Treat all three as untrusted.

- **Escape at output, by context**: `esc_html()`, `esc_attr()`, `esc_url()`, `esc_textarea()`,
  `wp_kses()` / `wp_kses_post()` for markup. Translated strings use `esc_html__()` / `esc_html_e()` /
  `esc_attr__()`, not bare `__()` / `_e()`. A value sanitized on input still needs escaping on
  output. Widget wrapper args (`$before_widget`, `$before_title`, ...) are theme HTML and are echoed
  raw by convention; escaping them is a bug.
- **API data is untrusted**: credential URLs, names and images from the Accredible API need
  `esc_url()` / `esc_html()` / `esc_attr()` like any user input.
- **Sanitize every superglobal read** with `wp_unslash()` plus a sanitizer that fits the shape
  (`sanitize_key()`, `sanitize_text_field()`, `absint()`, `array_map( 'absint', ... )` for arrays).
  In `Users_List`, use the existing `sanitize_request_parameter`, `sanitize_search_parameter` and
  `sanitize_post_parameter` helpers, or add a sibling helper, instead of reading `$_GET`, `$_POST`
  or `$_REQUEST` inline.
- **Validate against an allowlist** any value that reaches a query, redirect or file path (as
  `get_users()` does for `orderby`). Database queries use `$wpdb->prepare()`.
- **Nonces before any state change**: the form outputs `wp_nonce_field()` and the handler verifies
  it before reading other input or calling the API. A new mutating action gets its own nonce
  action string rather than reusing `accredible_certificates_bulk_action`.
- **Capabilities, separately from nonces**: a mutating handler calls `current_user_can()` itself;
  the menu page's capability doesn't protect a POST. Gate on capabilities, never on `is_admin()` or
  a role name.
- **The API key** (`get_option( 'api_key' )`) must never be logged, put in an exception message or
  admin notice, or sent to the browser.

## Accredible API

- Calls go through `Accredible_Certificates_Api_V1_Client` / `_Request` (WordPress HTTP API, 30 s
  timeout, `Accredible-Integration: Wordpress` header). No raw `curl_*`, `file_get_contents()` on
  URLs, or new HTTP clients.
- The `Accredible_Certificates` API methods throw on failure. Callers wrap them in try/catch: admin
  screens show a notice with `display_admin_notice()`, and the widget and shortcode render nothing
  rather than breaking the page. After a catch, return or continue: don't walk an unset response.
- `Users_List` fetches credentials for a page of users in one `batch_requests` call. Flag per-user
  API calls in a loop, or a page size above 20.
- `error_log()` is only allowed behind `WP_DEBUG` and never with the API key or full responses.

## WordPress Coding Standards

CI runs `phpcs` with the `WordPress` ruleset (`.phpcs.xml.dist`) and fails the build on any
violation, so review for what it enforces, and for what it can't see in the excluded folders
(`tests/`, `templates/`, `post-types/`, `assets/`, `css/`).

- **Prefixes**: every global function, class, constant, hook name and file-scope variable starts
  with `accredible_certificates` / `ACCREDIBLE_CERTIFICATES`. New classes are named
  `Accredible_Certificates_*`. Only `class-users-list.php` and `class-accredible-widget.php` may have
  unprefixed class names; flag new exemptions in `.phpcs.xml.dist`.
- **Text domain**: `accredible-certificates` on every i18n call. User-facing text goes through the
  i18n functions; flag hard-coded English in output.
- **Formatting**: tabs, spaces inside parentheses, Yoda conditions, strict comparisons (`===`),
  aligned `=>` and `=`, no blank line after an opening brace or before a closing one.
- **Docblocks**: every file has one with `@package Accredible_Certificates`; every class, method,
  function and property has one, with `@param` and `@return` types and descriptions ending in a
  period.
- **Files**: one class per file, named `class-<name>.php`, each starting with
  `defined( 'ABSPATH' ) || die;` and wrapping the class in `if ( ! class_exists( ... ) )`.
- **`phpcs:ignore`** must name the exact sniff, cover the smallest scope (a matched
  `phpcs:disable` / `phpcs:enable` pair for blocks), and have a comment saying why the sniff is
  wrong here. Flag any suppression of `WordPress.Security.EscapeOutput` on real user or API data,
  and any suppression of `PHPCompatibility`.
- WordPress functions over PHP ones where WordPress has them: `wp_remote_get()`, `wp_json_encode()`,
  `wp_parse_url()`, `wp_safe_redirect()` plus `exit`.

## Tests

- PHPUnit 9 with the WordPress core test framework. Files are `tests/test-<subject>.php` (other
  names don't run), classes `Test_<Subject> extends WP_UnitTestCase`, methods `test_<behaviour>()`.
- Tests never call the real Accredible API: mock `Accredible_Certificates` and inject it through the
  constructor, or filter `pre_http_request` when testing the API classes. JSON fixtures live in
  `tests/fixtures/`.
- Tests are excluded from phpcs but follow the same standards, docblocks included.
- New behaviour, especially permission checks, nonce handling and API error handling, needs a test.
  Test what the code does, not how it does it.

## Releases

A version bump touches all four places together: the `Version:` header and
`ACCREDIBLE_CERTIFICATES_VERSION` in `class-accredible-certificates.php`, and `Stable tag:` plus a new
`== Changelog ==` entry in `readme.txt`. Flag a bump that misses one. `Tested up to:` should match
the newest WordPress in the CI matrix.

## Workflows

- Values from the GitHub event (branch names, PR titles, inputs) reach `run:` scripts through
  `env:`, never inline `${{ }}`, to avoid script injection.
- Workflows ask for the least `permissions` they need. Publishing a GitHub release deploys to
  WordPress.org, so changes to `deploy-to-wordpress.yml` or `.distignore` deserve extra care: dev
  files (`vendor/`, `tests/`, `.claude/`, config) must not ship.
