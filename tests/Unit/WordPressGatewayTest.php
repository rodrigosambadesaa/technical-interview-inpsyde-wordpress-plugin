<?php

declare(strict_types=1);

namespace Rodrigo\UserDirectory {
    // Test doubles are loaded only by PHPUnit, never by the production autoloader.
    function wp_safe_remote_get(string $url, array $args): mixed
    {
        Tests\GatewayFixture::$requests[] = [$url, $args];

        return Tests\GatewayFixture::$response;
    }

    function is_wp_error(mixed $value): bool
    {
        return $value instanceof Tests\GatewayFailure;
    }

    function wp_remote_retrieve_response_code(array $response): int
    {
        return $response['status'];
    }

    function wp_remote_retrieve_body(array $response): string
    {
        return $response['body'];
    }

    function get_transient(string $key): mixed
    {
        return Tests\GatewayFixture::$cache[$key] ?? false;
    }

    function set_transient(string $key, mixed $value, int $ttl): bool
    {
        Tests\GatewayFixture::$cache[$key] = $value;
        Tests\GatewayFixture::$writes[] = [$key, $value, $ttl];

        return true;
    }
}

namespace Rodrigo\UserDirectory\Tests {
    use PHPUnit\Framework\Attributes\DataProvider;
    use PHPUnit\Framework\TestCase;
    use Rodrigo\UserDirectory\DirectoryException;
    use Rodrigo\UserDirectory\WordPressGateway;

    final class GatewayFailure
    {
    }

    final class GatewayFixture
    {
        public static array $requests = [];
        public static array $cache = [];
        public static array $writes = [];
        public static mixed $response = [];
    }

    final class WordPressGatewayTest extends TestCase
    {
        protected function setUp(): void
        {
            GatewayFixture::$requests = [];
            GatewayFixture::$cache = [];
            GatewayFixture::$writes = [];
            GatewayFixture::$response = ['status' => 200, 'body' => '[{"id":1}]'];
        }

        public function testListRequestIsRestrictedToFixedHttpsOrigin(): void
        {
            self::assertSame([['id' => 1]], (new WordPressGateway())->request('/users'));
            self::assertSame([['https://jsonplaceholder.typicode.com/users', [
                'timeout' => 4,
                'redirection' => 0,
                'sslverify' => true,
                'reject_unsafe_urls' => true,
                'limit_response_size' => 65536,
                'headers' => ['Accept' => 'application/json'],
            ]]], GatewayFixture::$requests);
        }

        public function testDetailRequestUsesFixedPath(): void
        {
            GatewayFixture::$response = ['status' => 200, 'body' => '{"id":10}'];
            self::assertSame(['id' => 10], (new WordPressGateway())->request('/users/10'));
            self::assertSame('https://jsonplaceholder.typicode.com/users/10', GatewayFixture::$requests[0][0]);
        }

        #[DataProvider('invalidPaths')]
        public function testInvalidPathsNeverReachTransport(string $path): void
        {
            try {
                (new WordPressGateway())->request($path);
                self::fail('Expected disallowed path to fail');
            } catch (DirectoryException $error) {
                self::assertSame('Disallowed upstream path', $error->getMessage());
                self::assertSame([], GatewayFixture::$requests);
            }
        }

        public static function invalidPaths(): iterable
        {
            foreach (['', '/users/', '/users/0', '/users/11', '/users/-1', '/users/01', '/users/1?x=2', '/users/1#x', '/users/../users', '/users/%31', '//example.test/users', 'http://example.test/users', "/users/1\n", "/users/1\0"] as $path) {
                yield [$path];
            }
        }

        #[DataProvider('badResponses')]
        public function testBadResponsesAreRejected(string $path, mixed $response): void
        {
            GatewayFixture::$response = $response;
            $this->expectException(DirectoryException::class);
            (new WordPressGateway())->request($path);
        }

        public static function badResponses(): iterable
        {
            yield 'transport error' => ['/users', new GatewayFailure()];
            yield 'redirect' => ['/users', ['status' => 302, 'body' => '[]']];
            yield 'server error' => ['/users', ['status' => 503, 'body' => '[]']];
            yield 'invalid JSON' => ['/users', ['status' => 200, 'body' => '[']];
            yield 'invalid UTF-8' => ['/users', ['status' => 200, 'body' => "[\"\xFF\"]"]];
            yield 'scalar' => ['/users', ['status' => 200, 'body' => 'null']];
            yield 'object instead of list' => ['/users', ['status' => 200, 'body' => '{}']];
            yield 'list instead of object' => ['/users/1', ['status' => 200, 'body' => '[]']];
            yield 'oversized body' => ['/users', ['status' => 200, 'body' => str_repeat('x', 65537)]];
            yield 'too deep' => ['/users', ['status' => 200, 'body' => str_repeat('[', 17) . str_repeat(']', 17)]];
        }

        public function testCacheIsNamespacedAndPreservesTtl(): void
        {
            $gateway = new WordPressGateway();
            self::assertFalse($gateway->read('user_1'));
            $gateway->write('user_1', ['id' => 1], 300);
            self::assertSame(['id' => 1], $gateway->read('user_1'));
            self::assertSame([['assessment_directory_v1_user_1', ['id' => 1], 300]], GatewayFixture::$writes);
        }
    }
}
