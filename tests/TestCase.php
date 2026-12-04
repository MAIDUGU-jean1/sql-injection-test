<?php

declare(strict_types=1);

namespace Tests;

use App\Support\SqlDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function tearDown(): void
    {
        SqlDatabase::setMarketplaceConnection(null);
        SqlDatabase::setLabConnection(null);
        parent::tearDown();
    }
}

