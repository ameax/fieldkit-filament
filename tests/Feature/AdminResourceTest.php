<?php

declare(strict_types=1);

use Ameax\FieldkitCore\Models\FieldKitDefinition;
use Ameax\FieldkitCore\Models\FieldKitForm;
use Ameax\FieldkitFilament\Resources\FieldKitDefinitionResource\Pages\CreateFieldKitDefinition;
use Ameax\FieldkitFilament\Resources\FieldKitDefinitionResource\Pages\EditFieldKitDefinition;
use Ameax\FieldkitFilament\Resources\FieldKitDefinitionResource\Pages\ListFieldKitDefinitions;
use Ameax\FieldkitFilament\Resources\FieldKitFormResource\Pages\CreateFieldKitForm;
use Ameax\FieldkitFilament\Resources\FieldKitFormResource\Pages\EditFieldKitForm;
use Ameax\FieldkitFilament\Resources\FieldKitFormResource\Pages\ListFieldKitForms;
use Ameax\FieldkitFilament\Tests\Fixtures\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel('app');
});

it('can list fieldkit forms', function () {
    $form1 = FieldKitForm::factory()->create([
        'purpose_token' => 'customer_registration',
        'name' => 'Customer Registration',
        'is_active' => true,
    ]);

    $form2 = FieldKitForm::factory()->create([
        'purpose_token' => 'checkout_additional',
        'name' => 'Checkout Additional Fields',
        'is_active' => false,
    ]);

    Livewire::test(ListFieldKitForms::class)
        ->assertCanSeeTableRecords([$form1, $form2])
        ->assertTableColumnExists('purpose_token')
        ->assertTableColumnExists('name')
        ->assertTableColumnExists('is_active');
});

it('can create fieldkit form', function () {
    Livewire::test(CreateFieldKitForm::class)
        ->fillForm([
            'purpose_token' => 'test_form',
            'name' => 'Test Form',
            'description' => 'A test form',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('fieldkit_forms', [
        'purpose_token' => 'test_form',
        'name' => 'Test Form',
        'description' => 'A test form',
        'is_active' => true,
    ]);
});

it('can edit fieldkit form', function () {
    $form = FieldKitForm::factory()->create([
        'purpose_token' => 'original_token',
        'name' => 'Original Name',
    ]);

    Livewire::test(EditFieldKitForm::class, [
        'record' => $form->getRouteKey(),
    ])
        ->fillForm([
            'name' => 'Updated Name',
            'description' => 'Updated description',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $form->refresh();

    expect($form->name)->toBe('Updated Name');
    expect($form->description)->toBe('Updated description');
});

it('can list fieldkit definitions', function () {
    $form = FieldKitForm::factory()->create();

    $definition1 = FieldKitDefinition::factory()->create([
        'fieldkit_form_id' => $form->id,
        'key' => 'email',
        'type' => 'email',
        'label' => 'Email Address',
        'is_active' => true,
    ]);

    $definition2 = FieldKitDefinition::factory()->create([
        'fieldkit_form_id' => $form->id,
        'key' => 'phone',
        'type' => 'text',
        'label' => 'Phone Number',
        'is_active' => false,
    ]);

    Livewire::test(ListFieldKitDefinitions::class)
        ->assertCanSeeTableRecords([$definition1, $definition2])
        ->assertTableColumnExists('key')
        ->assertTableColumnExists('type')
        ->assertTableColumnExists('label')
        ->assertTableColumnExists('is_active');
});

it('can create fieldkit definition', function () {
    $form = FieldKitForm::factory()->create();

    Livewire::test(CreateFieldKitDefinition::class)
        ->fillForm([
            'fieldkit_form_id' => $form->id,
            'key' => 'test_field',
            'type' => 'text',
            'label' => 'Test Field',
            'is_required' => true,
            'is_active' => true,
            'sort_order' => 1,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('fieldkit_definitions', [
        'fieldkit_form_id' => $form->id,
        'key' => 'test_field',
        'type' => 'text',
        'label' => 'Test Field',
        'is_required' => true,
        'is_active' => true,
    ]);
});

it('stores external mappings and conditions of a new definition', function () {
    $form = FieldKitForm::factory()->create();

    Livewire::test(CreateFieldKitDefinition::class)
        ->fillForm([
            'fieldkit_form_id' => $form->id,
            'key' => 'vat_id',
            'type' => 'text',
            'label' => 'VAT ID',
            'mappings' => [
                ['adapter' => 'ameax_column', 'target' => 'customer.vat_id', 'transformations' => ['de' => 'DE']],
            ],
            'conditions' => [
                ['field_type' => 'native', 'field_key' => 'customer_type', 'operator' => 'not_equals', 'expected_values' => 'private'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $definition = FieldKitDefinition::query()->where('key', 'vat_id')->sole();

    // Same shape as the form relation manager writes and host apps read.
    expect(array_values($definition->mappings))->toBe([
        ['adapter' => 'ameax_column', 'target' => 'customer.vat_id', 'transformations' => ['de' => 'DE']],
    ])
        ->and(array_values($definition->conditions))->toBe([
            ['field_type' => 'native', 'field_key' => 'customer_type', 'operator' => 'not_equals', 'expected_values' => 'private'],
        ]);
});

it('saves a definition with single-value and list conditions on the edit page', function () {
    $definition = FieldKitDefinition::factory()->create([
        'key' => 'vat_id',
        'type' => 'text',
        'conditions' => [
            ['field_type' => 'native', 'field_key' => 'customer_type', 'operator' => 'not_equals', 'expected_values' => 'private'],
            ['field_type' => 'native', 'field_key' => 'country', 'operator' => 'in', 'expected_values' => 'DE,AT'],
        ],
    ]);

    Livewire::test(EditFieldKitDefinition::class, ['record' => $definition->getRouteKey()])
        ->fillForm(['label' => 'VAT ID'])
        ->call('save')
        ->assertHasNoFormErrors();

    $definition->refresh();

    expect($definition->label)->toBe('VAT ID')
        ->and(array_map(fn (array $c) => $c['expected_values'], array_values($definition->conditions)))->toBe(['private', 'DE,AT']);
});

it('can filter definitions by form', function () {
    $form1 = FieldKitForm::factory()->create(['name' => 'Form 1']);
    $form2 = FieldKitForm::factory()->create(['name' => 'Form 2']);

    $definition1 = FieldKitDefinition::factory()->create([
        'fieldkit_form_id' => $form1->id,
        'key' => 'field1',
    ]);

    $definition2 = FieldKitDefinition::factory()->create([
        'fieldkit_form_id' => $form2->id,
        'key' => 'field2',
    ]);

    Livewire::test(ListFieldKitDefinitions::class)
        ->filterTable('fieldkit_form_id', $form1->id)
        ->assertCanSeeTableRecords([$definition1])
        ->assertCanNotSeeTableRecords([$definition2]);
});

it('can filter definitions by type', function () {
    $form = FieldKitForm::factory()->create();

    $textDefinition = FieldKitDefinition::factory()->create([
        'fieldkit_form_id' => $form->id,
        'type' => 'text',
    ]);

    $emailDefinition = FieldKitDefinition::factory()->create([
        'fieldkit_form_id' => $form->id,
        'type' => 'email',
    ]);

    Livewire::test(ListFieldKitDefinitions::class)
        ->filterTable('type', 'text')
        ->assertCanSeeTableRecords([$textDefinition])
        ->assertCanNotSeeTableRecords([$emailDefinition]);
});
