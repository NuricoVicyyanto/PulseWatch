<?php

namespace App\Services\Monitoring;

use App\Models\Monitor;

interface MonitoringClient
{
    public function check(Monitor $monitor): CheckOutcome;
}
