<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('mail:fetch')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('interviews:transcribe')->everyFiveMinutes()->withoutOverlapping();
