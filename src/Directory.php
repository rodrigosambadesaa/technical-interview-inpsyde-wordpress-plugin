<?php

declare(strict_types=1);

namespace Rodrigo\UserDirectory;

final class Directory
{
    // JSONPlaceholder currently exposes ten fixture users. A bounded identifier
    // space prevents arbitrary cache-key growth and upstream request amplification.
    public const MAX_ID = 10;

    public function __construct(private readonly Gateway $gateway)
    {
    }

    /** @return list<array{id:int,name:string,username:string,email:string,phone:string,website:string}> */
    public function users(): array
    {
        $raw = $this->load('list', '/users');
        if (!array_is_list($raw) || count($raw) > self::MAX_ID) {
            throw new DirectoryException('Invalid upstream list');
        }

        $users = [];
        foreach ($raw as $item) {
            $user = $this->normalize($item);
            if (isset($users[$user['id']])) {
                throw new DirectoryException('Duplicate user');
            }
            $users[$user['id']] = $user;
        }

        return array_values($users);
    }

    /** @return array{id:int,name:string,username:string,email:string,phone:string,website:string} */
    public function user(int $id): array
    {
        if ($id < 1 || $id > self::MAX_ID) {
            throw new DirectoryException('Invalid identifier');
        }

        $user = $this->normalize($this->load('user_' . $id, '/users/' . $id));
        if ($user['id'] !== $id) {
            throw new DirectoryException('Mismatched upstream identifier');
        }

        return $user;
    }

    /** @return array<mixed> */
    private function load(string $key, string $path): array
    {
        $cached = $this->gateway->read($key);
        if (is_array($cached)) {
            return $cached;
        }
        if ($cached === 'unavailable') {
            throw new DirectoryException('Upstream temporarily unavailable');
        }

        try {
            $data = $this->gateway->request($path);
            $this->gateway->write($key, $data, 300);

            return $data;
        } catch (DirectoryException $error) {
            $this->gateway->write($key, 'unavailable', 30);
            throw $error;
        }
    }

    /** @return array{id:int,name:string,username:string,email:string,phone:string,website:string} */
    private function normalize(mixed $raw): array
    {
        if (!is_array($raw) || !isset($raw['id']) || !is_int($raw['id'])) {
            throw new DirectoryException('Invalid upstream user');
        }
        $id = $raw['id'];
        if ($id < 1 || $id > self::MAX_ID) {
            throw new DirectoryException('Invalid upstream identifier');
        }

        return [
            'id' => $id,
            'name' => $this->field($raw, 'name', true),
            'username' => $this->field($raw, 'username', true),
            'email' => $this->field($raw, 'email', false),
            'phone' => $this->field($raw, 'phone', false),
            'website' => $this->field($raw, 'website', false),
        ];
    }

    /** @param array<mixed> $raw */
    private function field(array $raw, string $key, bool $required): string
    {
        $value = $raw[$key] ?? '';
        if (!is_string($value) || strlen($value) > 512 || ($required && trim($value) === '')) {
            throw new DirectoryException('Invalid upstream field');
        }

        return $value;
    }
}
