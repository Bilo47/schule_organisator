<?php

namespace Tests\Feature;

use Tests\TestCase;

class StatusTest extends TestCase
{
    public function test_meldet_ok(): void
    {
        $this->getJson('/api/status')->assertOk()->assertJsonPath('status', 'ok');
    }
}
