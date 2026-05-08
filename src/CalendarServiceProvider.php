<?php

declare(strict_types=1);

namespace Dacoo\Calengrid;

use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Spatie\LaravelPackageTools\{Package, PackageServiceProvider};

final class CalendarServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('calengrid')
            ->hasConfigFile('calengrid')
            ->hasTranslations()
            ->hasViews();
    }

    public function packageBooted(): void
    {
        FilamentAsset::register(
            assets: [
                Js::make(
                    id: 'calengrid', 
                    path: __DIR__.'/../resources/dist/calengrid.js'
                )->loadedOnRequest()
            ],
            package: 'dacoo/calengrid',
        );
    }
}
