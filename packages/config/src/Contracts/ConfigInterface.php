<?php declare(strict_types=1);

namespace Concept\Extensions\Config\Contracts;

/**
 * Missing key without a default → ConfigKeyNotFoundException.
 *
 * get($key) — required; get($key, $default) — optional (including null).
 * Typed getters: null default = required key; non-null default = optional.
 */
interface ConfigInterface
{
    public function get(string $key, mixed $default = null): mixed;

    public function has(string $key): bool;

    /**
     * @return array<mixed, mixed>
     */
    public function all(): array;

    public function getString(string $key, ?string $default = null): string;

    public function getInt(string $key, ?int $default = null): int;

    public function getBool(string $key, ?bool $default = null): bool;

    /**
     * @param array<mixed>|null $default
     * @return array<mixed>
     */
    public function getArray(string $key, ?array $default = null): array;

    /**
     * @param array<mixed>|null $default
     * @return list<string>
     */
    public function getStringList(string $key, ?array $default = null): array;

    /**
     * @param array<mixed>|null $default
     * @return array<string, string>
     */
    public function getStringMap(string $key, ?array $default = null): array;

    /**
     * @param array<mixed>|null $default
     * @return list<class-string>
     */
    public function getClassStringList(string $key, ?array $default = null): array;

    /**
     * @template T of object
     * @param class-string<T> $class
     * @param array<mixed>|null $default
     * @return list<class-string<T>>
     */
    public function getClassList(string $key, string $class, ?array $default = null): array;

    /**
     * @template T of object
     * @param class-string<T> $class
     * @param array<mixed>|null $default
     * @return array<string, class-string<T>>
     */
    public function getClassMap(string $key, string $class, ?array $default = null): array;

    /**
     * Merge package defaults (Laravel mergeConfigFrom semantics).
     * Per top-level key: array_merge(defaults, existing) — existing values win; list keys replaced wholesale.
     *
     * @param array<string, mixed> $defaults
     */
    public function mergeDefaults(array $defaults): void;
}
