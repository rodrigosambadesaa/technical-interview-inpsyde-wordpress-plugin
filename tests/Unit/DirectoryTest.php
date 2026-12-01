<?php

declare(strict_types=1);

namespace Rodrigo\UserDirectory\Tests;

use PHPUnit\Framework\TestCase;
use Rodrigo\UserDirectory\Directory;
use Rodrigo\UserDirectory\DirectoryException;
use Rodrigo\UserDirectory\Gateway;

final class DirectoryTest extends TestCase
{
    private function fixture(int $id = 1): array
    {
        return ['id' => $id, 'name' => 'Alice', 'username' => 'alice', 'email' => 'alice@example.test'];
    }

    public function testListAndCache(): void
    {
        $fixture = [$this->fixture(), $this->fixture(2)];
        $gateway = $this->createMock(Gateway::class);
        $gateway->method('read')->willReturnOnConsecutiveCalls(false, $fixture);
        $gateway->expects(self::once())->method('request')->with('/users')->willReturn($fixture);
        $gateway->expects(self::once())->method('write')->with('list', array_map(static fn (array $user): array => $user + ['phone' => '', 'website' => ''], $fixture), 300);
        $directory = new Directory($gateway);
        self::assertSame([1, 2], array_column($directory->users(), 'id'));
        self::assertSame('Alice', $directory->users()[0]['name']);
    }

    public function testDetailUsesExactPath(): void
    {
        $gateway = $this->createMock(Gateway::class);
        $gateway->method('read')->willReturn(false);
        $gateway->expects(self::once())->method('request')->with('/users/2')->willReturn($this->fixture(2));
        self::assertSame(2, (new Directory($gateway))->user(2)['id']);
    }

    public function testInvalidIdNeverTouchesGateway(): void
    {
        $gateway = $this->createMock(Gateway::class);
        $gateway->expects(self::never())->method('read');
        $gateway->expects(self::never())->method('request');
        $this->expectException(DirectoryException::class);
        (new Directory($gateway))->user(11);
    }

    public function testWrongUpstreamIdRejected(): void
    {
        $gateway = $this->createMock(Gateway::class);
        $gateway->method('read')->willReturn($this->fixture(3));
        $this->expectException(DirectoryException::class);
        (new Directory($gateway))->user(2);
    }

    public function testDuplicateUsersRejected(): void
    {
        $gateway = $this->createMock(Gateway::class);
        $gateway->method('read')->willReturn([$this->fixture(), $this->fixture()]);
        $this->expectException(DirectoryException::class);
        (new Directory($gateway))->users();
    }

    public function testMalformedUserRejected(): void
    {
        $gateway = $this->createMock(Gateway::class);
        $gateway->method('read')->willReturn(['id' => 1, 'name' => ['bad'], 'username' => 'alice']);
        $this->expectException(DirectoryException::class);
        (new Directory($gateway))->user(1);
    }

    public function testUpstreamFailureNegativelyCached(): void
    {
        $gateway = $this->createMock(Gateway::class);
        $gateway->method('read')->willReturn(false);
        $gateway->method('request')->willThrowException(new DirectoryException('failure'));
        $gateway->expects(self::once())->method('write')->with('list', 'unavailable', 30);
        $this->expectException(DirectoryException::class);
        (new Directory($gateway))->users();
    }

    public function testNegativeCacheAvoidsNetwork(): void
    {
        $gateway = $this->createMock(Gateway::class);
        $gateway->method('read')->willReturn('unavailable');
        $gateway->expects(self::never())->method('request');
        $this->expectException(DirectoryException::class);
        (new Directory($gateway))->user(1);
    }
    public function testMalformedFreshDataIsOnlyNegativelyCached(): void
    {
        $gateway = $this->createMock(Gateway::class);
        $gateway->method('read')->willReturn(false);
        $gateway->method('request')->willReturn([['id' => 1, 'name' => ['bad']]]);
        $gateway->expects(self::once())->method('write')->with('list', 'unavailable', 30);
        $this->expectException(DirectoryException::class);
        (new Directory($gateway))->users();
    }

    public function testUnexpectedFieldsAreNotPersisted(): void
    {
        $raw = $this->fixture() + ['private' => 'discard', 'address' => ['city' => 'test']];
        $expected = $this->fixture() + ['phone' => '', 'website' => ''];
        $gateway = $this->createMock(Gateway::class);
        $gateway->method('read')->willReturn(false);
        $gateway->method('request')->willReturn($raw);
        $gateway->expects(self::once())->method('write')->with('user_1', $expected, 300);
        self::assertSame($expected, (new Directory($gateway))->user(1));
    }

    public function testMalformedCachedDataIsNotRetained(): void
    {
        $gateway = $this->createMock(Gateway::class);
        $gateway->method('read')->willReturn(['id' => 1, 'name' => str_repeat('x', 513), 'username' => 'alice']);
        $gateway->expects(self::never())->method('request');
        $gateway->expects(self::once())->method('write')->with('user_1', 'unavailable', 30);
        $this->expectException(DirectoryException::class);
        (new Directory($gateway))->user(1);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidRecords')]
    public function testInvalidRecordsAreRejected(array $raw): void
    {
        $gateway = $this->createMock(Gateway::class);
        $gateway->method('read')->willReturn(false);
        $gateway->method('request')->willReturn($raw);
        $gateway->expects(self::once())->method('write')->with('user_1', 'unavailable', 30);
        $this->expectException(DirectoryException::class);
        (new Directory($gateway))->user(1);
    }

    public static function invalidRecords(): iterable
    {
        yield 'missing id' => [['name' => 'A', 'username' => 'a']];
        yield 'string id' => [['id' => '1', 'name' => 'A', 'username' => 'a']];
        yield 'wrong id' => [['id' => 2, 'name' => 'A', 'username' => 'a']];
        yield 'missing name' => [['id' => 1, 'username' => 'a']];
        yield 'blank username' => [['id' => 1, 'name' => 'A', 'username' => ' ']];
        yield 'oversized email' => [['id' => 1, 'name' => 'A', 'username' => 'a', 'email' => str_repeat('a', 513)]];
        yield 'non-string phone' => [['id' => 1, 'name' => 'A', 'username' => 'a', 'phone' => 1]];
        yield 'non-string website' => [['id' => 1, 'name' => 'A', 'username' => 'a', 'website' => ['bad']]];
    }
}
