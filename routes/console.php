<?php

use App\Jobs\CloseExpiredRfqs;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new CloseExpiredRfqs())->everyMinute();
