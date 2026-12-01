<?php
/**
 * Plugin Name: Assessment User Directory
 * Description: A public, read-only directory backed by JSONPlaceholder.
 * Version: 1.0.0
 * Requires PHP: 8.3
 * Requires at least: 6.8
 * License: MIT
 */

declare(strict_types=1);

namespace Rodrigo\UserDirectory;

if (!defined('ABSPATH')) {
    exit;
}

// Respect site-wide Composer autoloading when available.
if (!class_exists(Plugin::class) && is_readable(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

if (class_exists(Plugin::class)) {
    (new Plugin(__FILE__, new Directory(new WordPressGateway())))->register();
} else {
    add_action('admin_notices', static function (): void {
        if (current_user_can('activate_plugins')) {
            echo '<div class="notice notice-error"><p>Assessment User Directory: run Composer install.</p></div>';
        }
    });
}
