<?php

namespace Ameax\FieldkitFilament\Tests\Fixtures;

use Ameax\FieldkitFilament\FieldkitFilamentPlugin;
use Filament\Panel;
use Filament\PanelProvider;

class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('app')
            ->path('app')
            ->plugin(FieldkitFilamentPlugin::make());
    }
}
