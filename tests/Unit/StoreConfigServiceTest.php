<?php

namespace Tests\Unit;

use App\Core\Services\StoreConfigService;
use Tests\TestCase;

class StoreConfigServiceTest extends TestCase
{
    public function test_resolve_local_code_normalizes_base(): void
    {
        $service = new StoreConfigService;

        $this->assertSame('BASE 06', $service->resolveLocalCode('Base 06'));
        $this->assertSame('BASE 05', $service->resolveLocalCode('BASE 05'));
        $this->assertSame('BASE 03', $service->resolveLocalCode('B03'));
    }
}
