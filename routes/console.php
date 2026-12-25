<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('submissions:prune')->daily();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
