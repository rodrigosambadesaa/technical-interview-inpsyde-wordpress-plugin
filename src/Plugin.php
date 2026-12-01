<?php

declare(strict_types=1);

namespace Rodrigo\UserDirectory;

final class Plugin
{
    public function __construct(
        private readonly string $file,
        private readonly Directory $directory,
    ) {
    }

    public function register(): void
    {
        add_action('template_redirect', [$this, 'page'], 0);
        add_action('wp_ajax_assessment_directory_user', [$this, 'details']);
        add_action('wp_ajax_nopriv_assessment_directory_user', [$this, 'details']);
    }

    public function page(): void
    {
        // Match a literal path relative to home_url; works with plain permalinks.
        // Compare only the parsed path to a fixed literal; sanitizing could change its meaning.
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Strict path equality below; never rendered.
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (!is_string($uri)) {
            return;
        }
        $path = wp_parse_url(wp_unslash($uri), PHP_URL_PATH);
        $expected = wp_parse_url(home_url('/assessment-users/'), PHP_URL_PATH);
        if (!is_string($path) || !is_string($expected) || untrailingslashit($path) !== untrailingslashit($expected)) {
            return;
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Exact comparison to GET, no output.
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
            header('Allow: GET');
            status_header(405);
            exit;
        }

        $this->headers();
        $users = [];
        $failed = false;
        try {
            $users = $this->directory->users();
            status_header(200);
        } catch (DirectoryException $error) {
            $failed = true;
            status_header(503);
            $this->logFailure();
        }

        $asset = plugins_url('assets/', $this->file);
        $ajax = admin_url('admin-ajax.php');
        require dirname($this->file) . '/templates/directory.php';
        exit;
    }

    public function details(): void
    {
        nocache_headers();
        header('X-Content-Type-Options: nosniff');
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Exact comparison to GET, no output.
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
            header('Allow: GET');
            wp_send_json_error(['message' => 'Method not allowed.'], 405);
        }

        // Public read-only data: no authentication or nonce pretending to be
        // access control. The strictly bounded input is the only parameter.
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.Security.NonceVerification -- Public read-only data; exact allowlist below.
        $raw = $_GET['id'] ?? null;
        if (!is_string($raw) || !preg_match('/\A(?:[1-9]|10)\z/D', wp_unslash($raw))) {
            wp_send_json_error(['message' => 'Invalid user identifier.'], 400);
        }

        try {
            wp_send_json_success($this->directory->user((int) $raw));
        } catch (DirectoryException $error) {
            $this->logFailure();
            wp_send_json_error(['message' => 'Directory temporarily unavailable.'], 503);
        }
    }

    private function headers(): void
    {
        nocache_headers();
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; connect-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'");
    }

    private function logFailure(): void
    {
        // No raw request, remote payload, credentials, or stack trace.
        error_log('Assessment user directory: upstream unavailable or invalid.');
    }
}
