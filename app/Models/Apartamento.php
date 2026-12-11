<?php

namespace App\Models;

use Database\Factories\CasaFactory;

/** @deprecated Use Casa. This alias keeps existing integrations working during the transition. */
class Apartamento extends Casa
{
    protected static function newFactory(): CasaFactory
    {
        return CasaFactory::new();
    }
}
