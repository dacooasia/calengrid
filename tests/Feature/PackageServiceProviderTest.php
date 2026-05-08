<?php

declare(strict_types=1);

use Dacoo\Calengrid\Widgets\CalendarWidget;
use Filament\Support\Facades\FilamentAsset;

it('publishes package metadata through the service provider', function () {
    expect(view()->exists('calengrid::widgets.calendar'))->toBeTrue()
        ->and(trans('calengrid::calendar.actions.create'))->toBe('Create event');
});

it('registers the built calendar script as a request-loaded Filament asset', function () {
    $scripts = FilamentAsset::getScripts(['dacoo/calengrid']);
    $script = collect($scripts)->first(fn ($script): bool => $script->getId() === 'calengrid');

    expect($script)->not->toBeNull()
        ->and(realpath($script->getPath()))->toBe(realpath(__DIR__.'/../../resources/dist/calengrid.js'))
        ->and($script->isLoadedOnRequest())->toBeTrue()
        ->and(FilamentAsset::getScriptSrc('calengrid', package: 'dacoo/calengrid'))->toContain('/js/dacoo/calengrid/calengrid.js');
});

it('allows calendar widgets to be subclassed', function () {
    $widget = new class extends CalendarWidget {};

    expect($widget)->toBeInstanceOf(CalendarWidget::class);
});
