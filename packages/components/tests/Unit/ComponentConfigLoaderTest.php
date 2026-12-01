<?php declare(strict_types=1);

namespace Tests\Unit;

use Concept\Extensions\Components\ComponentConfigLoader;
use Concept\Extensions\Config\Config;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tests\Support\ArrayConfig;

final class ComponentConfigLoaderTest extends TestCase
{
    public function testLoadMergesPackageConfigIntoSharedConfig(): void
    {
        $path = sys_get_temp_dir() . '/component-config-' . uniqid('', true) . '.php';
        file_put_contents($path, <<<'PHP'
            <?php declare(strict_types=1);
            return [
                'component' => [
                    'health' => [
                        'checks' => ['PackageCheck'],
                    ],
                ],
            ];
            PHP);

        try {
            $config = new Config(new ArrayConfig([]));
            (new ComponentConfigLoader($config))->load([$path]);

            $this->assertSame(
                ['PackageCheck'],
                $config->getArray('component')['health']['checks'],
            );
        } finally {
            @unlink($path);
        }
    }

    public function testLoadThrowsWhenFileMissing(): void
    {
        $config = new Config(new ArrayConfig([]));

        $this->expectException(InvalidArgumentException::class);
        (new ComponentConfigLoader($config))->load(['/missing/component-config.php']);
    }
}
