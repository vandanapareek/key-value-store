<?php

namespace Tests\Feature;

use Tests\TestCase;

class DeploymentGateTest extends TestCase
{
    public function test_deployment_is_blocked_when_tests_fail(): void
    {
        $this->assertTrue(false);
    }
}
