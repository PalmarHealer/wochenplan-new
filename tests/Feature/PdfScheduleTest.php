<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Input\StringInput;

it('passes every scheduled pdf:generate exactly one date argument', function () {
    Artisan::all(); // boots the console kernel, which loads routes/console.php

    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => str_contains((string) $event->command, 'pdf:generate'))
        ->values();

    expect($events)->toHaveCount(3);

    $definition = Artisan::all()['pdf:generate']->getDefinition();

    $dates = $events->map(function ($event) use ($definition) {
        $input = new StringInput(trim(explode('pdf:generate', $event->command, 2)[1]));
        $input->bind($definition); // throws "Too many arguments" for an unquoted multi-word date
        $input->validate();

        return $input->getArgument('date');
    });

    expect($dates->all())->toEqualCanonicalizing(['yesterday', 'last friday', 'today']);
});
