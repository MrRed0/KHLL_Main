<?php

use App\Models\AgendaItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config(['app.timezone' => 'UTC', 'app.display_timezone' => 'Europe/Amsterdam']);
});

function makeAgendaItem(array $dates): AgendaItem
{
    return AgendaItem::create(array_merge([
        'title' => 'Concert',
        'status' => 'published',
        'categoryKey' => 'khll',
    ], $dates));
}

function rawDates(AgendaItem $item): object
{
    return DB::table('agenda_items')
        ->where('id', $item->id)
        ->first(['start_date', 'end_date', 'published_at']);
}

test('wintertijd: lokale invoer wordt als UTC opgeslagen (+01:00)', function () {
    $item = makeAgendaItem([
        'start_date' => '2026-12-10T19:00',
        'end_date' => '2026-12-10T22:30',
        'published_at' => '2026-12-01T09:00',
    ]);

    $raw = rawDates($item);

    expect($raw->start_date)->toBe('2026-12-10 18:00:00')
        ->and($raw->end_date)->toBe('2026-12-10 21:30:00')
        ->and($raw->published_at)->toBe('2026-12-01 08:00:00');
});

test('zomertijd: lokale invoer wordt als UTC opgeslagen (+02:00)', function () {
    $item = makeAgendaItem([
        'start_date' => '2026-07-15T20:00',
        'end_date' => '2026-07-15T23:00',
        'published_at' => '2026-07-01T12:00',
    ]);

    $raw = rawDates($item);

    expect($raw->start_date)->toBe('2026-07-15 18:00:00')
        ->and($raw->end_date)->toBe('2026-07-15 21:00:00')
        ->and($raw->published_at)->toBe('2026-07-01 10:00:00');
});

test('datums worden in de Nederlandse tijdzone teruggegeven', function () {
    $item = makeAgendaItem([
        'start_date' => '2026-12-10T19:00',
        'end_date' => '2026-07-15T23:00',
        'published_at' => '2026-12-01T09:00',
    ])->fresh();

    expect($item->start_date->timezoneName)->toBe('Europe/Amsterdam')
        ->and($item->start_date->format('Y-m-d H:i'))->toBe('2026-12-10 19:00')
        ->and($item->end_date->format('Y-m-d H:i'))->toBe('2026-07-15 23:00')
        ->and($item->formatted_start_date)->toBe('10-12-2026 19:00')
        ->and($item->formatted_published_at)->toBe('01-12-2026 09:00');
});

test('JSON bevat ISO 8601 datums met de juiste offset', function () {
    $item = makeAgendaItem([
        'start_date' => '2026-12-10T19:00',
        'end_date' => '2026-07-15T20:00',
        'published_at' => null,
    ])->fresh();

    $json = $item->toArray();

    expect($json['start_date'])->toBe('2026-12-10T19:00:00+01:00')
        ->and($json['end_date'])->toBe('2026-07-15T20:00:00+02:00')
        ->and($json['published_at'])->toBeNull();
});

test('invoer met expliciete offset of Carbon-instantie wordt correct omgerekend', function () {
    $item = makeAgendaItem([
        'start_date' => '2026-12-10T18:00:00Z',
        'end_date' => Carbon::create(2026, 12, 10, 22, 0, 0, 'Europe/Amsterdam'),
        'published_at' => '',
    ]);

    $raw = rawDates($item);

    expect($raw->start_date)->toBe('2026-12-10 18:00:00')
        ->and($raw->end_date)->toBe('2026-12-10 21:00:00')
        ->and($raw->published_at)->toBeNull();
});

test('published scope respecteert de releasedatum in de juiste tijdzone', function () {
    // "Nu" is 10 december 2026 12:00 Nederlandse tijd (11:00 UTC)
    Carbon::setTestNow(Carbon::create(2026, 12, 10, 12, 0, 0, 'Europe/Amsterdam'));

    $released = makeAgendaItem(['start_date' => '2026-12-20T19:00', 'published_at' => '2026-12-10T11:30']);
    $notYet = makeAgendaItem(['start_date' => '2026-12-20T19:00', 'published_at' => '2026-12-10T12:30']);

    $ids = AgendaItem::published()->pluck('id');

    expect($ids)->toContain($released->id)
        ->not->toContain($notYet->id);

    Carbon::setTestNow();
});

test('opslaan en terugsturen via de API behoudt de ingevoerde lokale tijd', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user, 'sanctum')->postJson('/api/agenda', [
        'title' => 'Kerstconcert',
        'start_date' => '2026-12-20T19:30',
        'end_date' => '2026-12-20T22:00',
        'status' => 'published',
        'published_at' => '2026-12-01T10:00',
        'categoryKey' => 'khll',
    ]);

    $response->assertCreated();
    $id = $response->json('data.id');

    $this->getJson("/api/agenda/{$id}")
        ->assertOk()
        ->assertJsonPath('data.start_date', '2026-12-20T19:30:00+01:00')
        ->assertJsonPath('data.end_date', '2026-12-20T22:00:00+01:00')
        ->assertJsonPath('data.published_at', '2026-12-01T10:00:00+01:00');

    // De frontend vult het datetime-local veld met de eerste 16 tekens;
    // dat moet exact de oorspronkelijke invoer opleveren.
    expect(substr($this->getJson("/api/agenda/{$id}")->json('data.start_date'), 0, 16))
        ->toBe('2026-12-20T19:30');
});
