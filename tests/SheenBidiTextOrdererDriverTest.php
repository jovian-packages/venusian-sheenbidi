<?php

declare(strict_types=1);

use Jovian\Typography\SheenBidi\Providers\VenusianSheenBidiServiceProvider;
use Jovian\Typography\SheenBidi\SheenBidiTextOrderer;
use Jovian\Typography\SheenBidi\SheenBidiTextOrdererDriver;
use Surface\Core\Providers\TopsideServiceProvider;
use Voyager\Config\Repository;
use Voyager\Core\RenderedInstance;

/** A booted framework core with topside's providers and this package's, reading the given typography config. */
function core(array $typography): RenderedInstance
{
    $app = new RenderedInstance(sys_get_temp_dir());
    $app->registerInstance('config', new Repository([
        'app' => ['name' => 'venusian-sheenbidi-tests'],
        'main' => ['title' => 'SheenBidi Tests'],
        'typography' => $typography,
    ]));
    $app->register(TopsideServiceProvider::class);
    $app->register(VenusianSheenBidiServiceProvider::class);
    $app->boot();

    return $app;
}

it('registers \'sheenbidi\' on the text orderers manager, handing out one sheenbidi orderer', function (): void {
    $driver = core(['orderer' => 'sheenbidi'])->make('typography.orderers')->driver();

    expect($driver)->toBeInstanceOf(SheenBidiTextOrdererDriver::class)
        ->and($driver->driver())->toBe('sheenbidi')
        ->and($driver->orderer())->toBeInstanceOf(SheenBidiTextOrderer::class)
        ->and($driver->orderer())->toBe($driver->orderer());
});

it('refuses with a TypographyException where ext-sheenbidi is not loaded', function (): void {
    // A PHP with no ini loads no extensions: the driver is made there.
    $script = 'require '.var_export(dirname(__DIR__).'/vendor/autoload.php', true).';'
        .'try { new Jovian\Typography\SheenBidi\SheenBidiTextOrdererDriver(); echo "made"; }'
        .' catch (Surface\Contracts\Typography\TypographyException $e) { echo "refused: ", $e->getMessage(); }';
    $process = proc_open([PHP_BINARY, '-n', '-r', $script], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $output = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
    proc_close($process);

    expect($output)->toBe("refused: The 'sheenbidi' text orderer needs ext-sheenbidi, which this PHP has not loaded.");
});
