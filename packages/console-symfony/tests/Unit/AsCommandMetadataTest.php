<?php declare(strict_types=1);

namespace Tests\Unit;

use Concept\Extensions\ConsoleSymfony\Support\AsCommandMetadata;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Tests\Support\SampleConsoleCommand;

final class AsCommandMetadataTest extends TestCase
{
    public function testReadsNameAndDescription(): void
    {
        $meta = AsCommandMetadata::tryFrom(SampleConsoleCommand::class);

        $this->assertNotNull($meta);
        $this->assertSame('sample:run', $meta->name);
        $this->assertSame([], $meta->aliases);
        $this->assertFalse($meta->hidden);
    }

    public function testParsesAliasesAndHidden(): void
    {
        $meta = AsCommandMetadata::tryFrom(HiddenAliasedCommand::class);

        $this->assertNotNull($meta);
        $this->assertSame('demo:main', $meta->name);
        $this->assertSame(['demo:alias'], $meta->aliases);
        $this->assertTrue($meta->hidden);
        $this->assertSame('Hidden demo', $meta->description);
    }

    public function testReturnsNullWithoutAttribute(): void
    {
        $this->assertNull(AsCommandMetadata::tryFrom(BareCommand::class));
    }

    public function testReturnsNullForMissingClass(): void
    {
        $this->assertNull(AsCommandMetadata::tryFrom('Missing\\Command\\Class'));
    }
}

#[AsCommand(name: '|demo:main|demo:alias', description: 'Hidden demo')]
final class HiddenAliasedCommand extends Command
{
    protected function execute(
        \Symfony\Component\Console\Input\InputInterface $input,
        \Symfony\Component\Console\Output\OutputInterface $output,
    ): int {
        return Command::SUCCESS;
    }
}

final class BareCommand extends Command
{
    protected function execute(
        \Symfony\Component\Console\Input\InputInterface $input,
        \Symfony\Component\Console\Output\OutputInterface $output,
    ): int {
        return Command::SUCCESS;
    }
}
