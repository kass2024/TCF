<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('enrollments:expire')->hourly();
Schedule::command('referrals:approve')->hourly();
Schedule::command('payments:reconcile')->everyFiveMinutes()->withoutOverlapping();
