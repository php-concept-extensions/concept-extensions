<?php declare(strict_types=1);

namespace Concept\Extensions\Components;

use Concept\Extensions\Config\Contracts\ConfigInterface;
use InvalidArgumentException;

/**
 * Loads component package config files into the shared application Config.
 */
final class ComponentConfigLoader
{
    private const string ERR_CONFIG_NOT_FOUND = 'Component config file not found: %s';
    private const string ERR_CONFIG_NOT_ARRAY = 'Component config file must return an array: %s';

    public function __construct(
        private readonly ConfigInterface $config,
    ) {}

    /**
     * @param list<string> $paths absolute filesystem paths
     */
    public function load(array $paths): void
    {
        foreach ($paths as $path) {
            if (!is_file($path)) {
                throw new InvalidArgumentException(sprintf(self::ERR_CONFIG_NOT_FOUND, $path));
            }

            /** @var mixed $data */
            $data = require $path;
            if (!is_array($data)) {
                throw new InvalidArgumentException(sprintf(self::ERR_CONFIG_NOT_ARRAY, $path));
            }

            /** @var array<string, mixed> $defaults */
            $defaults = $data;
            $this->config->mergeDefaults($defaults);
        }
    }
}
