<?php

namespace Tests\Unit;

use App\Models\Tenant;
use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    public function test_active_status_without_a_term_fails_closed(): void
    {
        $tenant = new Tenant;
        $tenant->status = 'active';
        $this->assertFalse($tenant->available());
        $this->assertSame('expired', $tenant->state());
    }
}
