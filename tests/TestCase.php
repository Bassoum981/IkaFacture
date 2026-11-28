<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Les vues appellent @vite : inutile d'exiger un build front pour les tests.
        $this->withoutVite();
    }
}
