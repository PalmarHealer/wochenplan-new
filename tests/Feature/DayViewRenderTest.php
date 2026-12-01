<?php

use App\Filament\Pages\Day;
use App\Models\Absence;
use App\Models\Layout;
use App\Models\Lesson;
use App\Models\Room;
use App\Models\Time;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->room = Room::create(['name' => 'Aula']);
    $this->time = Time::create(['name' => '10:15 Angebot 1']);
    Layout::create([
        'name' => 'Montag',
        'layout' => json_encode([[
            ['room' => $this->room->id, 'time' => $this->time->id, 'rowHeight' => 60],
            ['displayName' => '<p>%tag%</p>', 'room' => null, 'time' => null],
        ]]),
        'weekdays' => [1],
    ]);

    $this->anna = User::factory()->create(['name' => 'Anna', 'display_name' => 'Anna']);
    $this->ben = User::factory()->create(['name' => 'Ben', 'display_name' => 'Ben']);

    $this->lesson = Lesson::create([
        'name' => '<p>Werken</p>',
        'date' => '2026-10-26',
        'room' => $this->room->id,
        'lesson_time' => $this->time->id,
    ]);
    $this->lesson->assignedUsers()->sync([$this->anna->id, $this->ben->id]);
});

function renderDay()
{
    return Livewire::actingAs(User::factory()->create())
        ->withQueryParams(['date' => '26.10.2026'])
        ->test(Day::class);
}

it('renders the lesson in its slot and replaces placeholders', function () {
    renderDay()
        ->assertSeeHtml('<strong><p>Werken</p></strong>')
        ->assertSee('Mo 26.10.2026');
});

it('strikes through only the absent person while others still lead the lesson', function () {
    Absence::create(['user_id' => $this->anna->id, 'start' => '2026-10-26', 'end' => '2026-10-26']);

    // Drop Livewire's morph markers so the plain markup can be matched.
    $html = preg_replace('/<!--\[if (BLOCK|ENDBLOCK)\]><!\[endif\]-->/', '', renderDay()->html());

    expect($html)
        ->toContain('<s>Anna</s>')
        ->not->toContain('<s>Ben</s>')
        ->toContain('<strong><p>Werken</p></strong>');
});

it('strikes through the lesson when everyone assigned is absent', function () {
    foreach ([$this->anna, $this->ben] as $user) {
        Absence::create(['user_id' => $user->id, 'start' => '2026-10-26', 'end' => '2026-10-26']);
    }

    renderDay()->assertSeeHtml('<strong><s><p>Werken</p></s></strong>');
});

it('keeps the snapshot free of unused lesson and layout fields', function () {
    $component = renderDay();

    expect(array_keys($component->get('lessons')[0]))
        ->toEqualCanonicalizing(['room', 'lesson_time', 'name', 'description', 'color', 'disabled', 'assigned_users', 'inline_lesson'])
        ->and($component->get('dayLayout')[0][0])->not->toHaveKey('rowHeight')
        ->and($component->get('dayLayout')[0][1])->not->toHaveKey('room');
});
