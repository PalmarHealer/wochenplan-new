<?php

use App\Models\User;
use App\Services\LastSeenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('requires authentication for the day change check', function () {
    $this->getJson(route('day.last-seen'))->assertUnauthorized();
});

it('returns the current last seen timestamp', function () {
    Carbon::setTestNow('2026-11-30 10:00:00');
    app(LastSeenService::class)->touch();

    $this->actingAs(User::factory()->create())
        ->getJson(route('day.last-seen'))
        ->assertOk()
        ->assertExactJson(['current' => '2026-11-30 10:00:00']);
});
