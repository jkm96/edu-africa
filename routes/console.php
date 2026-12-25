<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('data:export')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('submissions:prune')->daily();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
