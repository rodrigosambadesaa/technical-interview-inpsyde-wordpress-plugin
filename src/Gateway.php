<?php

declare(strict_types=1);

namespace Rodrigo\UserDirectory;

interface Gateway
{
    /** @return array<string, mixed>|list<mixed> */
    public function request(string $path): array;

    public function read(string $key): mixed;

    public function write(string $key, mixed $value, int $ttl): void;
}
