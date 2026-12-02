<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * RefreshDatabase empties the database it finds. Run on PostgreSQL, a wrong DB_DATABASE would
     * wipe the real library, so the tests refuse to start anywhere but on the database made for them.
     */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $database = (string) config('database.connections.'.config('database.default').'.database');

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException("Los tests vacían la base de datos y «{$database}» no es la de los tests (organizador_test). Revisa DB_DATABASE en phpunit.xml.");
        }
    }
}
