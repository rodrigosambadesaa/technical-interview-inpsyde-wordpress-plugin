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
        return $this->load('list', '/users', $this->normalizeList(...));
    }

    /** @param array<mixed> $raw
     * @return list<array{id:int,name:string,username:string,email:string,phone:string,website:string}>
     */
    private function normalizeList(array $raw): array
    {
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

        return $this->load('user_' . $id, '/users/' . $id, function (array $raw) use ($id): array {
            $user = $this->normalize($raw);
            if ($user['id'] !== $id) {
                throw new DirectoryException('Mismatched upstream identifier');
            }

            return $user;
        });
    }

    /**
     * @template T of array
     * @param callable(array<mixed>):T $validate
     * @return T
     */
    private function load(string $key, string $path, callable $validate): array
    {
        $cached = $this->gateway->read($key);
        if ($cached === 'unavailable') {
            throw new DirectoryException('Upstream temporarily unavailable');
        }

        try {
            if (is_array($cached)) {
                return $validate($cached);
            }

            $data = $validate($this->gateway->request($path));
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
