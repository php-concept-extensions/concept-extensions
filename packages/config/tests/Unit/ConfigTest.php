<?php declare(strict_types=1);

namespace Tests\Unit;

use Concept\Extensions\Config\Config;
use Concept\Extensions\Config\Exceptions\ConfigKeyNotFoundException;
use Exception;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;
use Tests\Support\ArrayConfig;

final class ConfigTest extends TestCase
{
    private Config $config;

    protected function setUp(): void
    {
        $this->config = new Config(new ArrayConfig([
            'name' => 'concept',
            'port' => '8080',
            'debug' => 'true',
            'off' => 'false',
            'enabled' => 1,
            'disabled' => 0,
            'nullable' => null,
            'routes' => ['web.php', 'api.php', 42],
            'hosts' => ['local' => 'localhost', 'prod' => 'example.com', 'bad' => 123],
            'classes' => [stdClass::class, RuntimeException::class, 'Not\\A\\Class', 7],
            'handlers' => [
                'invalid' => InvalidArgumentException::class,
                'runtime' => RuntimeException::class,
                'broken' => 'Missing\\Handler',
                404 => RuntimeException::class,
            ],
            'nested' => ['a' => 1],
        ]));
    }

    public function testGetHasAndAllDelegateToUnderlyingConfig(): void
    {
        $this->assertTrue($this->config->has('name'));
        $this->assertFalse($this->config->has('missing'));
        $this->assertSame('concept', $this->config->get('name'));
        $this->assertSame('fallback', $this->config->get('missing', 'fallback'));
        $this->assertNull($this->config->get('missing', null));
        $this->assertArrayHasKey('name', $this->config->all());
    }

    public function testGetWithoutDefaultThrowsWhenKeyMissing(): void
    {
        $this->expectException(ConfigKeyNotFoundException::class);
        $this->expectExceptionMessage('Config key "missing" is not defined.');
        $this->config->get('missing');
    }

    public function testGetStringCastsScalarsAndUsesDefaultForNonScalars(): void
    {
        $this->assertSame('concept', $this->config->getString('name'));
        $this->assertSame('8080', $this->config->getString('port'));
        $this->assertSame('default', $this->config->getString('nested', 'default'));
        $this->assertSame('default', $this->config->getString('missing', 'default'));
    }

    public function testGetStringWithoutDefaultThrowsWhenKeyMissing(): void
    {
        $this->expectException(ConfigKeyNotFoundException::class);
        $this->config->getString('missing');
    }

    public function testGetIntParsesNumericValues(): void
    {
        $this->assertSame(8080, $this->config->getInt('port'));
        $this->assertSame(99, $this->config->getInt('missing', 99));
        $this->assertSame(5, $this->config->getInt('name', 5));
    }

    public function testGetIntWithoutDefaultThrowsWhenKeyMissing(): void
    {
        $this->expectException(ConfigKeyNotFoundException::class);
        $this->config->getInt('missing');
    }

    public function testGetBoolNormalizesCommonValues(): void
    {
        $this->assertTrue($this->config->getBool('debug'));
        $this->assertFalse($this->config->getBool('off'));
        $this->assertTrue($this->config->getBool('enabled'));
        $this->assertFalse($this->config->getBool('disabled'));
        $this->assertFalse($this->config->getBool('nullable', false));
        $this->assertTrue($this->config->getBool('missing', true));
    }

    public function testGetBoolWithoutDefaultThrowsWhenKeyMissing(): void
    {
        $this->expectException(ConfigKeyNotFoundException::class);
        $this->config->getBool('missing');
    }

    public function testFalsyDefaultsAreAcceptedWhenKeyMissing(): void
    {
        $this->assertSame('', $this->config->getString('missing', ''));
        $this->assertSame(0, $this->config->getInt('missing', 0));
        $this->assertFalse($this->config->getBool('missing', false));
        $this->assertSame([], $this->config->getArray('missing', []));
        $this->assertSame([], $this->config->getStringList('missing', []));
    }

    public function testGetArrayReturnsArrayOrDefault(): void
    {
        $this->assertSame(['web.php', 'api.php', 42], $this->config->getArray('routes'));
        $this->assertSame(['fallback'], $this->config->getArray('name', ['fallback']));
        $this->assertSame(['fallback'], $this->config->getArray('missing', ['fallback']));
    }

    public function testGetArrayWithoutDefaultThrowsWhenKeyMissing(): void
    {
        $this->expectException(ConfigKeyNotFoundException::class);
        $this->config->getArray('missing');
    }

    public function testGetStringListKeepsOnlyStringItems(): void
    {
        $this->assertSame(['web.php', 'api.php'], $this->config->getStringList('routes'));
    }

    public function testGetStringListWithoutDefaultThrowsWhenKeyMissing(): void
    {
        $this->expectException(ConfigKeyNotFoundException::class);
        $this->config->getStringList('missing');
    }

    public function testGetStringMapKeepsOnlyStringKeysAndValues(): void
    {
        $this->assertSame(
            ['local' => 'localhost', 'prod' => 'example.com'],
            $this->config->getStringMap('hosts'),
        );
    }

    public function testGetClassStringListKeepsOnlyExistingClasses(): void
    {
        $this->assertSame(
            [stdClass::class, RuntimeException::class],
            $this->config->getClassStringList('classes'),
        );
    }

    public function testGetClassListFiltersByBaseClass(): void
    {
        $this->assertSame(
            [RuntimeException::class],
            $this->config->getClassList('classes', RuntimeException::class),
        );
    }

    public function testGetClassMapFiltersByBaseClassAndStringKeys(): void
    {
        $this->assertSame(
            [
                'invalid' => InvalidArgumentException::class,
                'runtime' => RuntimeException::class,
            ],
            $this->config->getClassMap('handlers', Exception::class),
        );
    }

    public function testMergeDefaultsUsesShallowMergeWithExistingWinning(): void
    {
        $config = new Config(new ArrayConfig([
            'component' => [
                'health' => [
                    'checks' => ['AppCheck'],
                ],
            ],
        ]));

        $config->mergeDefaults([
            'component' => [
                'health' => [
                    'checks' => ['PackageCheckA', 'PackageCheckB'],
                    'timeout' => 5,
                ],
            ],
            'only_package' => true,
        ]);

        $this->assertSame(['AppCheck'], $config->getArray('component')['health']['checks']);
        $this->assertTrue($config->getBool('only_package'));
    }

    public function testMergeDefaultsSetsMissingTopLevelKeys(): void
    {
        $config = new Config(new ArrayConfig([]));

        $config->mergeDefaults([
            'component' => [
                'health' => [
                    'checks' => ['PackageCheck'],
                ],
            ],
        ]);

        $this->assertSame(
            ['PackageCheck'],
            $config->getArray('component')['health']['checks'],
        );
    }
}
