<?php

declare(strict_types=1);

namespace Rodrigo\UserDirectory;

use JsonException;

final class WordPressGateway implements Gateway
{
    private const BASE = 'https://jsonplaceholder.typicode.com';

    /** @return array<mixed> */
    public function request(string $path): array
    {
        if (!preg_match('~\A/users(?:/(?:[1-9]|10))?\z~D', $path)) {
            throw new DirectoryException('Disallowed upstream path');
        }

        $response = wp_safe_remote_get(self::BASE . $path, [
            'timeout' => 4,
            'redirection' => 0,
            'sslverify' => true,
            'reject_unsafe_urls' => true,
            'limit_response_size' => 65536,
            'headers' => ['Accept' => 'application/json'],
        ]);

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            throw new DirectoryException('Upstream request failed');
        }

        $body = wp_remote_retrieve_body($response);
        if (strlen($body) > 65536) {
            throw new DirectoryException('Upstream response too large');
        }

        try {
            $data = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new DirectoryException('Invalid upstream JSON');
        }

        if (!is_array($data) || ($path === '/users' && !str_starts_with(ltrim($body), '[')) || ($path !== '/users' && !str_starts_with(ltrim($body), '{'))) {
            throw new DirectoryException('Invalid upstream response');
        }

        return $data;
    }

    public function read(string $key): mixed
    {
        return get_transient('assessment_directory_v1_' . $key);
    }

    public function write(string $key, mixed $value, int $ttl): void
    {
        set_transient('assessment_directory_v1_' . $key, $value, $ttl);
    }
}
