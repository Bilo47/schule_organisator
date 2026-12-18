<?php

namespace Tests\Unit;

use App\Services\SolverClient;
use PHPUnit\Framework\TestCase;

class SolverClientTest extends TestCase
{
    public function test_zeitslot_kennung_laesst_sich_zurueckrechnen(): void
    {
        $this->assertSame(203, SolverClient::zeitslotId(2, 3));
        $this->assertSame([2, 3], SolverClient::tagUndStunde(203));
        $this->assertSame([5, 12], SolverClient::tagUndStunde(SolverClient::zeitslotId(5, 12)));
    }
}
