<?php declare(strict_types=1);

namespace Concept\Extensions\ConsoleSymfony\Support;

use Concept\Extensions\ConsoleSymfony\Commands\DisabledCommand;
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\LazyCommand;
use Throwable;

final class LazyCommandFactory
{
    public function __construct(
        private readonly ContainerInterface $container,
    ) {}

    /**
     * @param class-string<Command> $commandClass
     */
    public function create(string $commandClass): Command
    {
        $meta = AsCommandMetadata::tryFrom($commandClass);
        if ($meta === null) {
            return $this->resolveOrDisable($commandClass);
        }

        return new LazyCommand(
            $meta->name,
            $meta->aliases,
            $meta->description,
            $meta->hidden,
            fn(): Command => $this->resolveOrDisable($commandClass),
        );
    }

    /**
     * @param class-string<Command> $commandClass
     */
    private function resolveOrDisable(string $commandClass): Command
    {
        try {
            /** @var Command $command */
            $command = $this->container->get($commandClass);

            return $command;
        } catch (Throwable $e) {
            return new DisabledCommand($commandClass, $e->getMessage());
        }
    }
}
