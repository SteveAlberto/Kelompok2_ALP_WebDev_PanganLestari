<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUpTraits(): array
    {
        $defaultConnection = config('database.default');
        $sqliteDatabase = config('database.connections.sqlite.database');

        if ($defaultConnection !== 'sqlite' || $sqliteDatabase !== ':memory:') {
            throw new RuntimeException(
                'Pengaman aktif: tes hanya boleh berjalan pada SQLite :memory:. Jalankan "php artisan config:clear" atau gunakan "composer test".'
            );
        }

        return parent::setUpTraits();
    }
}
