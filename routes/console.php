<?php

use App\Models\Review;
use App\Services\TextCleaner;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('reviews:preprocess', function () {
    Review::whereNull('clean_text')->chunkById(100, function ($reviews) {
        foreach ($reviews as $r) {
            $r->forceFill(['clean_text' => implode(' ', TextCleaner::tokens($r->text))])->save();
        }
        $this->info($reviews->count() . ' ulasan diproses');
    });
});