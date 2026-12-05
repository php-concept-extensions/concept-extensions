<?php declare(strict_types=1);

namespace Concept\Extensions\ConsoleSymfony\Support;

use ReflectionClass;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

/**
 * Reads Symfony #[AsCommand] without instantiating the command.
 */
final class AsCommandMetadata
{
    /**
     * @param list<string> $aliases
     */
    private function __construct(
        public readonly string $name,
        public readonly array $aliases,
        public readonly string $description,
        public readonly bool $hidden,
    ) {}

    /**
     * @param class-string<Command>|string $commandClass
     */
    public static function tryFrom(string $commandClass): ?self
    {
        if (!class_exists($commandClass)) {
            return null;
        }

        $attribute = (new ReflectionClass($commandClass))
            ->getAttributes(AsCommand::class)[0] ?? null;

        if ($attribute === null) {
            return null;
        }

        /** @var AsCommand $asCommand */
        $asCommand = $attribute->newInstance();
        $parts = explode('|', ltrim($asCommand->name, '|'));
        $name = $parts[0];

        if ($name === '') {
            return null;
        }

        return new self(
            name: $name,
            aliases: array_slice($parts, 1),
            description: $asCommand->description ?? '',
            hidden: str_starts_with($asCommand->name, '|'),
        );
    }
}
