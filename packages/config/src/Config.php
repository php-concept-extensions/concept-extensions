<?php declare(strict_types=1);

namespace Concept\Extensions\Config;

use Concept\Extensions\Config\Contracts\ConfigInterface;
use Concept\Extensions\Config\Exceptions\ConfigKeyNotFoundException;
use Noodlehaus\ConfigInterface as NoodlehausConfigInterface;

final class Config implements ConfigInterface
{
    public function __construct(
        private readonly NoodlehausConfigInterface $noodlehausConfig,
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        if ($this->has($key)) {
            return $this->noodlehausConfig->get($key);
        }

        if (func_num_args() >= 2) {
            return $default;
        }

        throw ConfigKeyNotFoundException::forKey($key);
    }

    public function has(string $key): bool
    {
        return $this->noodlehausConfig->has($key);
    }

    public function all(): array
    {
        return $this->noodlehausConfig->all();
    }

    public function getString(string $key, ?string $default = null): string
    {
        $value = $this->value($key, $default);
        if (!is_scalar($value)) {
            return $default ?? '';
        }

        return (string) $value;
    }

    public function getInt(string $key, ?int $default = null): int
    {
        $value = $this->value($key, $default);
        if (!is_numeric($value)) {
            return $default ?? 0;
        }

        return (int) $value;
    }

    public function getBool(string $key, ?bool $default = null): bool
    {
        $value = $this->value($key, $default);
        if ($value === null) {
            return $default ?? false;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public function getArray(string $key, ?array $default = null): array
    {
        $value = $this->value($key, $default);
        if (!is_array($value)) {
            return $default ?? [];
        }

        return $value;
    }

    /**
     * @param array<mixed>|null $default
     * @return list<string>
     */
    public function getStringList(string $key, ?array $default = null): array
    {
        $items = [];
        foreach ($this->getArray($key, $default) as $item) {
            if (is_string($item)) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * @param array<mixed>|null $default
     * @return array<string, string>
     */
    public function getStringMap(string $key, ?array $default = null): array
    {
        $map = [];
        foreach ($this->getArray($key, $default) as $mapKey => $value) {
            if (is_string($mapKey) && is_string($value)) {
                $map[$mapKey] = $value;
            }
        }

        return $map;
    }

    /**
     * @param array<mixed>|null $default
     * @return list<class-string>
     */
    public function getClassStringList(string $key, ?array $default = null): array
    {
        $items = [];
        foreach ($this->getArray($key, $default) as $item) {
            if (is_string($item) && $item !== '' && class_exists($item)) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @param array<mixed>|null $default
     * @return list<class-string<T>>
     */
    public function getClassList(string $key, string $class, ?array $default = null): array
    {
        $items = [];
        foreach ($this->getArray($key, $default) as $item) {
            if (is_string($item) && $item !== '' && is_a($item, $class, true)) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @param array<mixed>|null $default
     * @return array<string, class-string<T>>
     */
    public function getClassMap(string $key, string $class, ?array $default = null): array
    {
        $map = [];
        foreach ($this->getArray($key, $default) as $mapKey => $value) {
            if (is_string($mapKey) && is_string($value) && $value !== '' && is_a($value, $class, true)) {
                $map[$mapKey] = $value;
            }
        }

        return $map;
    }

    /**
     * @param array<string, mixed> $defaults
     */
    public function mergeDefaults(array $defaults): void
    {
        foreach ($defaults as $key => $value) {
            if ($key === '') {
                continue;
            }

            if (!$this->has($key)) {
                $this->noodlehausConfig->set($key, $value);

                continue;
            }

            $existing = $this->noodlehausConfig->get($key);
            if (is_array($value) && is_array($existing)) {
                /** @var array<int|string, mixed> $value */
                /** @var array<int|string, mixed> $existing */
                $this->noodlehausConfig->set($key, array_merge($value, $existing));
            }
        }
    }

    /** null $default = required key. */
    private function value(string $key, mixed $default): mixed
    {
        if ($this->has($key)) {
            return $this->noodlehausConfig->get($key);
        }

        if ($default !== null) {
            return $default;
        }

        throw ConfigKeyNotFoundException::forKey($key);
    }
}
