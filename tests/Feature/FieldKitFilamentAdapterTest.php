<?php

declare(strict_types=1);

use Ameax\FieldkitCore\Models\FieldKitDefinition;
use Ameax\FieldkitCore\Models\FieldKitForm;
use Ameax\FieldkitCore\Models\FieldKitOption;
use Ameax\FieldkitCore\Services\FieldKitService;
use Ameax\FieldkitFilament\Adapters\FieldKitFilamentAdapter;
use Ameax\FieldkitFilament\Tests\Fixtures\AdapterForm;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->adapter = new FieldKitFilamentAdapter;
    AdapterForm::$fields = [];
});

/**
 * Render the given adapter fields in a real Filament form and return the Livewire test.
 *
 * @param  array<int, array{type: string, config: array<string, mixed>}>  $fields
 */
function adapterForm(array $fields): Testable
{
    AdapterForm::$fields = $fields;

    return Livewire::test(AdapterForm::class);
}

/**
 * Get a field from the rendered adapter form, so getters run inside a schema container.
 */
function adapterField(Testable $test, string $name): Field
{
    $field = $test->instance()->form->getFlatFields(withHidden: true)[$name] ?? null;

    expect($field)->toBeInstanceOf(Field::class);

    return $field;
}

it('identifies itself and the input types it supports', function () {
    expect($this->adapter->getName())->toBe('filament');

    foreach (['text', 'email', 'number', 'textarea', 'checkbox', 'select', 'radio'] as $type) {
        expect($this->adapter->supports($type))->toBeTrue();
    }

    expect($this->adapter->supports('unsupported_type'))->toBeFalse();
});

it('returns null for an unsupported input type', function () {
    expect($this->adapter->createComponent('unsupported_type', ['name' => 'test']))->toBeNull();
});

it('creates text input component', function () {
    $test = adapterForm([[
        'type' => 'text',
        'config' => [
            'name' => 'phone',
            'label' => 'Phone Number',
            'placeholder' => '+1 (555) 123-4567',
            'description' => 'Include the country code',
            'required' => true,
            'max_length' => 20,
        ],
    ]]);

    $field = adapterField($test, 'phone');

    expect($field)->toBeInstanceOf(TextInput::class)
        ->and($field->getName())->toBe('phone')
        ->and($field->getLabel())->toBe('Phone Number')
        ->and($field->getPlaceholder())->toBe('+1 (555) 123-4567')
        ->and($field->isRequired())->toBeTrue()
        ->and($field->getMaxLength())->toBe(20);

    $test->assertSee('Include the country code');
});

it('falls back to the field name as label and optional by default', function () {
    $field = adapterField(adapterForm([['type' => 'text', 'config' => ['name' => 'nickname']]]), 'nickname');

    expect($field->getLabel())->toBe('nickname')
        ->and($field->isRequired())->toBeFalse();
});

it('creates email input component', function () {
    $field = adapterField(adapterForm([[
        'type' => 'email',
        'config' => ['name' => 'email', 'label' => 'Email Address', 'required' => true],
    ]]), 'email');

    expect($field)->toBeInstanceOf(TextInput::class)
        ->and($field->getLabel())->toBe('Email Address')
        ->and($field->isRequired())->toBeTrue()
        ->and($field->isEmail())->toBeTrue()
        ->and($field->getAutocomplete())->toBe('email');
});

it('creates number input component with bounds and step', function () {
    $field = adapterField(adapterForm([[
        'type' => 'number',
        'config' => ['name' => 'quantity', 'min' => 1, 'max' => 10, 'step' => 2],
    ]]), 'quantity');

    expect($field)->toBeInstanceOf(TextInput::class)
        ->and($field->isNumeric())->toBeTrue()
        ->and($field->getMinValue())->toBe(1)
        ->and($field->getMaxValue())->toBe(10)
        ->and($field->getStep())->toBe(2);
});

it('creates textarea component', function () {
    $field = adapterField(adapterForm([[
        'type' => 'textarea',
        'config' => ['name' => 'notes', 'rows' => 6, 'max_length' => 500],
    ]]), 'notes');

    expect($field)->toBeInstanceOf(Textarea::class)
        ->and($field->getRows())->toBe(6)
        ->and($field->getMaxLength())->toBe(500);
});

it('creates select component with options', function () {
    $field = adapterField(adapterForm([[
        'type' => 'select',
        'config' => [
            'name' => 'category',
            'label' => 'Category',
            'required' => true,
            'searchable' => true,
            'options' => ['electronics' => 'Electronics', 'clothing' => 'Clothing'],
        ],
    ]]), 'category');

    expect($field)->toBeInstanceOf(Select::class)
        ->and($field->getLabel())->toBe('Category')
        ->and($field->isRequired())->toBeTrue()
        ->and($field->isSearchable())->toBeTrue()
        ->and($field->getOptions())->toBe(['electronics' => 'Electronics', 'clothing' => 'Clothing']);
});

it('creates radio component with options', function () {
    $field = adapterField(adapterForm([[
        'type' => 'radio',
        'config' => ['name' => 'size', 'inline' => true, 'options' => ['s' => 'Small', 'l' => 'Large']],
    ]]), 'size');

    expect($field)->toBeInstanceOf(Radio::class)
        ->and($field->getOptions())->toBe(['s' => 'Small', 'l' => 'Large'])
        ->and($field->isInline())->toBeTrue();
});

it('creates checkbox component', function () {
    $field = adapterField(adapterForm([[
        'type' => 'checkbox',
        'config' => ['name' => 'newsletter', 'label' => 'Subscribe to Newsletter', 'required' => false],
    ]]), 'newsletter');

    expect($field)->toBeInstanceOf(Checkbox::class)
        ->and($field->getLabel())->toBe('Subscribe to Newsletter')
        ->and($field->isRequired())->toBeFalse();
});

it('applies validation rules correctly', function () {
    $fields = [[
        'type' => 'text',
        'config' => [
            'name' => 'phone',
            'required' => true,
            'validation' => ['max:20', 'regex:/^\+[1-9]\d{1,14}$/'],
        ],
    ]];

    adapterForm($fields)
        ->fillForm(['phone' => '0151 1234'])
        ->call('save')
        ->assertHasFormErrors(['phone' => 'regex']);

    adapterForm($fields)
        ->fillForm(['phone' => null])
        ->call('save')
        ->assertHasFormErrors(['phone' => 'required']);

    adapterForm($fields)
        ->fillForm(['phone' => '+4915112345678'])
        ->call('save')
        ->assertHasNoFormErrors();
});

it('accepts a single validation rule as a string', function () {
    adapterForm([['type' => 'text', 'config' => ['name' => 'code', 'validation' => 'min:3']]])
        ->fillForm(['code' => 'ab'])
        ->call('save')
        ->assertHasFormErrors(['code' => 'min']);
});

it('applies conditional visibility correctly', function () {
    $conditions = [[
        'field_type' => 'native',
        'field_key' => 'customer_type',
        'operator' => 'equals',
        'expected_values' => 'business',
    ]];
    $allFields = [
        ['key' => 'customer_type', 'conditions' => []],
        ['key' => 'company_phone', 'conditions' => $conditions],
    ];

    $test = adapterForm([
        ['type' => 'select', 'config' => [
            'name' => 'customer_type',
            'options' => ['private' => 'Private', 'business' => 'Business'],
            'all_fields' => $allFields,
        ]],
        ['type' => 'text', 'config' => [
            'name' => 'company_phone',
            'conditions' => $conditions,
            'all_fields' => $allFields,
        ]],
    ]);

    // The field other fields depend on must be live, the dependent one need not be.
    expect(adapterField($test, 'customer_type')->isLive())->toBeTrue()
        ->and(adapterField($test, 'company_phone')->isLive())->toBeFalse();

    $test->assertFormFieldHidden('company_phone')
        ->fillForm(['customer_type' => 'private'])
        ->assertFormFieldHidden('company_phone')
        ->fillForm(['customer_type' => 'business'])
        ->assertFormFieldVisible('company_phone');
});

it('evaluates in, not_in and not_equals conditions', function (string $operator, string $expected, ?string $value, bool $visible) {
    $test = adapterForm([
        ['type' => 'text', 'config' => ['name' => 'country']],
        ['type' => 'text', 'config' => [
            'name' => 'vat_id',
            'conditions' => [['field_key' => 'country', 'operator' => $operator, 'expected_values' => $expected]],
        ]],
    ])->fillForm(['country' => $value]);

    $visible
        ? $test->assertFormFieldVisible('vat_id')
        : $test->assertFormFieldHidden('vat_id');
})->with([
    'in, listed' => ['in', 'DE, AT', 'AT', true],
    'in, not listed' => ['in', 'DE, AT', 'FR', false],
    'in, empty' => ['in', 'DE, AT', null, false],
    'not_in, listed' => ['not_in', 'DE, AT', 'DE', false],
    'not_in, not listed' => ['not_in', 'DE, AT', 'FR', true],
    'not_equals, same' => ['not_equals', 'DE', 'DE', false],
    'not_equals, different' => ['not_equals', 'DE', 'FR', true],
]);

it('requires all conditions to be met', function () {
    $test = adapterForm([
        ['type' => 'text', 'config' => ['name' => 'customer_type']],
        ['type' => 'text', 'config' => ['name' => 'country']],
        ['type' => 'text', 'config' => [
            'name' => 'vat_id',
            'conditions' => [
                ['field_key' => 'customer_type', 'operator' => 'equals', 'expected_values' => 'business'],
                ['field_key' => 'country', 'operator' => 'in', 'expected_values' => 'DE,AT'],
            ],
        ]],
    ]);

    $test->fillForm(['customer_type' => 'business', 'country' => 'FR'])
        ->assertFormFieldHidden('vat_id')
        ->fillForm(['customer_type' => 'private', 'country' => 'DE'])
        ->assertFormFieldHidden('vat_id')
        ->fillForm(['customer_type' => 'business', 'country' => 'DE'])
        ->assertFormFieldVisible('vat_id');
});

it('keeps checking conditions after one on an empty field', function () {
    $test = adapterForm([
        ['type' => 'text', 'config' => ['name' => 'customer_type']],
        ['type' => 'text', 'config' => ['name' => 'country']],
        ['type' => 'text', 'config' => [
            'name' => 'vat_id',
            'conditions' => [
                ['field_key' => 'customer_type', 'operator' => 'not_equals', 'expected_values' => 'private'],
                ['field_key' => 'country', 'operator' => 'in', 'expected_values' => 'DE,AT'],
            ],
        ]],
    ]);

    $test->fillForm(['customer_type' => null, 'country' => 'FR'])
        ->assertFormFieldHidden('vat_id')
        ->fillForm(['customer_type' => null, 'country' => 'DE'])
        ->assertFormFieldVisible('vat_id');
});

// Replaces the removed convertToSchema(): the core FieldKitService turns a form's
// definitions into components through the adapter.
it('renders form components for a purpose through the field kit service', function () {
    $form = FieldKitForm::factory()->create(['purpose_token' => 'checkout', 'is_active' => true]);

    FieldKitDefinition::factory()->create([
        'fieldkit_form_id' => $form->id,
        'key' => 'phone',
        'type' => 'text',
        'label' => 'Phone',
        'is_required' => false,
        'sort_order' => 2,
    ]);
    FieldKitDefinition::factory()->create([
        'fieldkit_form_id' => $form->id,
        'key' => 'email',
        'type' => 'email',
        'label' => 'Email',
        'is_required' => true,
        'sort_order' => 1,
    ]);
    $category = FieldKitDefinition::factory()->create([
        'fieldkit_form_id' => $form->id,
        'key' => 'category',
        'type' => 'select',
        'label' => 'Category',
        'sort_order' => 3,
    ]);
    FieldKitOption::create(['fieldkit_definition_id' => $category->id, 'value' => 'a', 'label' => 'Option A', 'sort_order' => 1]);
    FieldKitDefinition::factory()->create([
        'fieldkit_form_id' => $form->id,
        'key' => 'inactive',
        'type' => 'text',
        'is_active' => false,
        'sort_order' => 4,
    ]);

    $schema = app(FieldKitService::class)->renderFormComponents('checkout', $this->adapter);

    expect($schema)->toHaveCount(3)
        ->and(array_map(fn ($component) => $component->getName(), $schema))->toBe(['email', 'phone', 'category'])
        ->and($schema[0])->toBeInstanceOf(TextInput::class)
        ->and($schema[1])->toBeInstanceOf(TextInput::class)
        ->and($schema[2])->toBeInstanceOf(Select::class)
        ->and($schema[2]->getOptions())->toBe(['a' => 'Option A']);
});
