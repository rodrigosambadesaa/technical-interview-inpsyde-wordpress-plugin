<?php
/**
 * Plugin Name: Assessment CI fixture (test only)
 */
if (!defined('ABSPATH')) {
    exit;
}
add_filter('pre_http_request', static function ($pre, $args, $url) {
    $base = 'https://jsonplaceholder.typicode.com/users';
    $alice = ['id' => 1, 'name' => '<img src=x onerror=alert(1)>', 'username' => 'alice', 'email' => 'alice@example.test'];
    $bob = ['id' => 2, 'name' => 'Bob', 'username' => 'bob'];
    $carol = ['id' => 3, 'name' => 'Carol', 'username' => 'carol'];
    $fixtures = [$base => [$alice, $bob, $carol], $base . '/1' => $alice, $base . '/2' => $bob];
    if ($url === $base . '/3') {
        return new WP_Error('fixture_unavailable', 'Test upstream outage');
    }
    if ($url === $base . '/4') {
        return ['headers' => [], 'body' => '{"id":4,"name":', 'response' => ['code' => 200, 'message' => 'OK']];
    }
    if ($url === $base . '/5') {
        return ['headers' => [], 'body' => str_repeat('x', 65537), 'response' => ['code' => 200, 'message' => 'OK']];
    }
    if ($url === $base . '/6') {
        return ['headers' => [], 'body' => wp_json_encode($alice), 'response' => ['code' => 200, 'message' => 'OK']];
    }
    if ($url === $base . '/7') {
        return ['headers' => ['location' => 'https://example.test/'], 'body' => '', 'response' => ['code' => 302, 'message' => 'Found']];
    }
    if ($url === $base . '/8') {
        return ['headers' => [], 'body' => '{}', 'response' => ['code' => 503, 'message' => 'Unavailable']];
    }
    if ($url === $base . '/9') {
        return ['headers' => [], 'body' => '[]', 'response' => ['code' => 200, 'message' => 'OK']];
    }
    if (!isset($fixtures[$url])) {
        return $pre;
    }
    return ['headers' => [], 'body' => wp_json_encode($fixtures[$url]), 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => [], 'filename' => null];
}, 10, 3);
