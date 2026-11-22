<?php declare(strict_types=1);

namespace Concept\Extensions\Config\Exceptions;

use RuntimeException;

final class ConfigKeyNotFoundException extends RuntimeException
{
    private const string ERR_KEY_NOT_FOUND = 'Config key "%s" is not defined.';

    public static function forKey(string $key): self
    {
        return new self(sprintf(self::ERR_KEY_NOT_FOUND, $key));
    }
}
