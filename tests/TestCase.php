<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // En los tests no hace falta compilar el frontend (public/build/manifest.json)
        $this->withoutVite();
    }
}