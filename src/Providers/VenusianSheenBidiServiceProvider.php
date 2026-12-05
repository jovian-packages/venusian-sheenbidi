<?php

namespace Jovian\Typography\SheenBidi\Providers;

use Jovian\Typography\SheenBidi\SheenBidiTextOrdererDriver;
use Voyager\NutsAndBolts\ServiceProvider;

class VenusianSheenBidiServiceProvider extends ServiceProvider
{
    public function register(): void
    {

    }

    public function boot(): void
    {
        $this->registerTypographyDrivers();
    }

    /**
     * 'sheenbidi' on Typography's text orderers, picked by typography.orderer. It is registered on every PHP: picking
     * it where ext-sheenbidi is not loaded fails with a TypographyException that says so.
     */
    protected function registerTypographyDrivers(): void
    {
        app('typography.orderers')->extend('sheenbidi', fn () => new SheenBidiTextOrdererDriver());
    }
}
