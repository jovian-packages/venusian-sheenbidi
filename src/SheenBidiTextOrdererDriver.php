<?php

namespace Jovian\Typography\SheenBidi;

use Surface\Contracts\Typography\TextOrderer;
use Surface\Contracts\Typography\TypographyException;
use Surface\Typography\Orderers\TextOrdererDriver;

/** 'sheenbidi': Typography's text orderer answered by SheenBidi through ext-sheenbidi. */
class SheenBidiTextOrdererDriver extends TextOrdererDriver
{
    private ?SheenBidiTextOrderer $orderer = null;

    /** @throws TypographyException When ext-sheenbidi is not loaded. */
    public function __construct()
    {
        SheenBidiTextOrderer::require();
    }

    public function driver(): string
    {
        return 'sheenbidi';
    }

    public function orderer(): TextOrderer
    {
        return $this->orderer ??= new SheenBidiTextOrderer();
    }
}
