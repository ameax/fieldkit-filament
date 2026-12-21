<?php

namespace Ameax\FieldkitFilament\Tests;

use Ameax\FieldkitCore\DefinitionSources\ConfigDefinitionSource;
use Ameax\FieldkitCore\DefinitionSources\DatabaseDefinitionSource;
use Ameax\FieldkitCore\DefinitionSources\JsonDefinitionSource;
use Ameax\FieldkitCore\FieldkitCoreServiceProvider;
use Ameax\FieldkitCore\Inputs\FieldKitCheckboxInput;
use Ameax\FieldkitCore\Inputs\FieldKitEmailInput;
use Ameax\FieldkitCore\Inputs\FieldKitNumberInput;
use Ameax\FieldkitCore\Inputs\FieldKitRadioInput;
use Ameax\FieldkitCore\Inputs\FieldKitSelectInput;
use Ameax\FieldkitCore\Inputs\FieldKitTextareaInput;
use Ameax\FieldkitCore\Inputs\FieldKitTextInput;
use Ameax\FieldkitFilament\FieldkitFilamentServiceProvider;
use Ameax\FieldkitFilament\Tests\Fixtures\TestPanelProvider;
use Ameax\FieldkitFilament\Tests\Fixtures\User;
use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Eloquent\Factories\Factory;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Factory::guessFactoryNamesUsing(
            fn (string $modelName) => 'Ameax\\FieldkitCore\\Database\\Factories\\'.class_basename($modelName).'Factory'
        );
    }

    protected function getPackageProviders($app)
    {
        return [
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeCaptureDirectiveServiceProvider::class,
            LivewireServiceProvider::class,
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            SchemasServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            FilamentServiceProvider::class,
            FieldkitCoreServiceProvider::class,
            FieldkitFilamentServiceProvider::class,
            TestPanelProvider::class,
        ];
    }

    public function getEnvironmentSetUp($app)
    {
        config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        config()->set('auth.providers.users.model', User::class);

        config()->set('database.default', 'testing');
        config()->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        // Queue configuration for testing
        config()->set('queue.default', 'sync');

        // FieldKit configuration for testing
        config()->set('fieldkit.input_types', [
            'text' => FieldKitTextInput::class,
            'email' => FieldKitEmailInput::class,
            'number' => FieldKitNumberInput::class,
            'textarea' => FieldKitTextareaInput::class,
            'checkbox' => FieldKitCheckboxInput::class,
            'select' => FieldKitSelectInput::class,
            'radio' => FieldKitRadioInput::class,
        ]);

        config()->set('fieldkit.definition_sources', [
            'config' => [
                'class' => ConfigDefinitionSource::class,
                'priority' => 200,
            ],
            'database' => [
                'class' => DatabaseDefinitionSource::class,
                'priority' => 100,
            ],
            'json' => [
                'class' => JsonDefinitionSource::class,
                'priority' => 50,
                'path' => storage_path('fieldkit'),
            ],
        ]);

        config()->set('fieldkit.handlers', []);
    }

    protected function defineDatabaseMigrations()
    {
        $this->loadLaravelMigrations();
        $this->loadMigrationsFrom(dirname((new \ReflectionClass(FieldkitCoreServiceProvider::class))->getFileName(), 2).'/database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
    }
}
