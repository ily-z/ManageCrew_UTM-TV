<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('absensi:mark-alpa')->everyThirtyMinutes();
