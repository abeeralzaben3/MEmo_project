<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guest_cannot_access_admin_dashboard_summary(): void
    {
        $this->getJson('/api/admin/dashboard/summary')
            ->assertUnauthorized();
    }
}