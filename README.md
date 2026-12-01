# Assessment User Directory

A modern, AI-assisted reconstruction of the original 2020 Inpsyde WordPress engineering assignment. This is a standalone portfolio project, not an official Syde product.

## Requirements

- PHP 8.3+ (a deliberate modernization of the original PHP 7.2+ requirement)
- WordPress 6.8+; use a currently supported and patched release
- Composer 2
- HTTPS access to JSONPlaceholder for real data
- Modern browser with JavaScript enabled for asynchronous details

## Install without Docker

Clone the repository into a folder under your WordPress installation's wp-content/plugins directory. From the repository directory run:

    composer install --no-dev --optimize-autoloader

Activate Assessment User Directory from the WordPress Plugins screen or via WP-CLI:

    wp plugin activate technical-interview-inpsyde-wordpress-plugin

Open your site's /assessment-users/ URL (relative to its home URL). Ensure your web server forwards unknown paths to WordPress's index.php. The plugin also supports site-wide Composer PSR-4 autoloading. No asset compilation is required. Installations use the committed Composer lock for reproducible development dependencies. For production copy only user-directory.php, src, assets, templates, LICENSE and production vendor files; keep repository metadata and test tools outside the document root.

## Install with Docker

Install Docker Engine with Compose v2, curl and OpenSSL. Run from the repository root:

    bash scripts/init-local.sh

The script generates random local database credentials if .env does not exist. Visit http://127.0.0.1:8080/wp-admin/install.php and choose a strong administrator password. Activate the plugin using the dashboard or:

    docker compose run --rm cli plugin activate assessment-directory

Visit http://127.0.0.1:8080/assessment-users/. The web port binds only to localhost; the database is not published. This is a development/evaluation environment, not a production deployment. The Apache and PHP configuration in docker/ restricts direct access to plugin internals and common process-execution functions; for non-Docker installations apply equivalent host controls as appropriate. To stop without losing data use docker compose down. To rebuild with new plugin files, reset the disposable environment with docker compose down -v (deletes its database and WordPress files), then rerun the script.

## Functionality and decisions

The non-REST custom page requests /users server-side and renders the mandatory ID, name and username columns as links. Clicking any link uses WordPress's public AJAX handler to request /users/{id}; JavaScript replaces a single details region without page reload. Details include name, username, email, phone and website as plain text. Responsive CSS, keyboard-accessible native links and live status messages are included.

Directory handles domain validation and caching through a Gateway interface. WordPressGateway adapts the WordPress HTTP and transient APIs; Plugin handles routing and presentation. The fixed ten-user ID range matches the JSONPlaceholder fixture and bounds upstream amplification and cache cardinality. Only normalized, validated public fields are written to cache; invalid upstream or cached data is negatively cached. A five-minute success TTL reduces network latency; a 30-second negative cache reduces repeated failed requests. No user-controlled outbound URL, database query or shell command is needed. Requests fail gracefully and the rest of the site is unaffected.

The browser cancels obsolete requests and uses textContent, not innerHTML, so untrusted upstream fields are not executable. The page has a restrictive CSP. See SECURITY.md for OWASP Top 10:2025 coverage, residual risks and deployment requirements.

## Development and verification

    composer install
    composer test
    composer lint
    composer analyse
    composer audit --abandoned=fail

Unit tests run without loading WordPress or calling the real API, using a mocked Gateway and test-only doubles for the WordPress HTTP/transient API. The latter verify the exact fixed HTTPS origin, path allowlist, TLS and redirect flags, response shape and size limits, and cache namespace and TTL. PHP 8.3 CI also reports unit-test coverage. GitHub Actions executes PHP lint, PHPUnit, Syde-Core PHPCS, PHPStan, Composer audit and a browser test against actual Dockerized WordPress with a deterministic test-only HTTP fixture. The browser test checks asynchronous detail replacement, error UI, XSS-safe rendering, security headers and malformed ID/method rejection. The fixture is never included in the Docker image or production plugin. CI additionally removes the fixture, clears transient caches and checks real JSONPlaceholder listing and AJAX details. CI also installs WordPress directly on the runner using native PHP, MySQL, WP-CLI and a production-only Composer autoloader, without Docker; server-specific hardening is tested in the Docker job. The external service is outside the project's control, so a live smoke failure must be distinguished from deterministic regression failures.

The original Inpsyde standards package reached end of life in 2025; the supported successor syde/phpcs is used. PHP 8.3+ and GitHub (instead of the original private Bitbucket repository) are deliberate updates. No production runtime dependencies beyond WordPress and PHP are required. The original task did not require a separate package or full coverage.

## License

MIT. This implementation was generated with AI assistance; review and understand it before presenting it as part of a recruitment process.
