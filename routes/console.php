<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('fasilkita:cek-langganan')->dailyAt('00:05');
