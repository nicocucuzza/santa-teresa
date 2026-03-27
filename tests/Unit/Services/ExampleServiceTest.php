<?php

namespace Tests\Unit\Services;

use App\Services\ExampleService;
use PHPUnit\Framework\TestCase;

final class ExampleServiceTest extends TestCase
{
    public function test_it_returns_a_basic_status_message(): void
    {
        $service = new ExampleService();

        $this->assertSame('service-layer-ready', $service->status());
    }
}
