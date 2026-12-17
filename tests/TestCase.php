<?php

namespace Tests;

use DG\BypassFinals;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // ✅ Позволяет мокировать final классы (например, Elasticsearch\Client)
        if (class_exists(BypassFinals::class)) {
            BypassFinals::enable();
        }
    }
}
