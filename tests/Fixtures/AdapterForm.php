<?php

namespace Ameax\FieldkitFilament\Tests\Fixtures;

use Ameax\FieldkitFilament\Adapters\FieldKitFilamentAdapter;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
use Livewire\Component;

/**
 * Livewire host that renders adapter-built components, so tests can exercise
 * conditional visibility and validation through a real Filament form.
 */
class AdapterForm extends Component implements HasForms
{
    use InteractsWithForms;

    /** @var array<int, array{type: string, config: array<string, mixed>}> */
    public static array $fields = [];

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        $adapter = new FieldKitFilamentAdapter;

        return $schema
            ->components(array_map(
                fn (array $field) => $adapter->createComponent($field['type'], $field['config']),
                static::$fields,
            ))
            ->statePath('data');
    }

    public function save(): void
    {
        $this->form->getState();
    }

    public function render(): string
    {
        return '<div>{{ $this->form }}</div>';
    }
}
