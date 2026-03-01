<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment('AI Website Builder - Build websites with AI');
})->purpose('Display an inspiring quote')->hourly();
