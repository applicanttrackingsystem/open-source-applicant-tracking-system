<?php

namespace App\Support;

use App\Models\CustomFieldDefinition;
use App\Models\CustomFieldValue;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Builds Filament form fields from custom field definitions and persists
 * their values in custom_field_values (one row per definition and record).
 */
class CustomFields
{
    /**
     * @return Collection<int, CustomFieldDefinition>
     */
    public static function definitions(string $entityType): Collection
    {
        return CustomFieldDefinition::query()
            ->with('options')
            ->where('entity_type', $entityType)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * A section holding one field per definition. Returns no components when
     * the entity has no custom fields, so forms stay unchanged until used.
     *
     * @return array<int, Section>
     */
    public static function section(string $entityType, bool $standalone = false): array
    {
        $definitions = static::definitions($entityType);

        if ($definitions->isEmpty()) {
            return [];
        }

        return [
            Section::make('Custom fields')
                ->columns(2)
                ->schema($definitions->map(fn (CustomFieldDefinition $definition) => static::field($entityType, $definition, $standalone))->all()),
        ];
    }

    public static function field(string $entityType, CustomFieldDefinition $definition, bool $standalone = false): mixed
    {
        $name = 'custom_field_'.$definition->id;

        $field = match ($definition->field_type) {
            'textarea' => Textarea::make($name)->columnSpanFull(),
            'number' => TextInput::make($name)->numeric(),
            'date' => DatePicker::make($name),
            'checkbox' => Checkbox::make($name),
            'select' => Select::make($name)
                ->native(false)
                ->options($definition->options->pluck('name', 'id')->all()),
            default => TextInput::make($name)->maxLength(255),
        };

        $field->label($definition->name)
            ->helperText($definition->description)
            ->required((bool) $definition->is_required);

        // Standalone fields (modal actions) return their value in the form data.
        if ($standalone) {
            return $field;
        }

        return $field
            ->dehydrated(false)
            ->afterStateHydrated(function ($component, ?Model $record) use ($entityType, $definition): void {
                if (! $record) {
                    return;
                }

                $component->state(static::read($entityType, $record, $definition));
            })
            ->saveRelationshipsUsing(function ($component, ?Model $record, $state) use ($entityType, $definition): void {
                if ($record) {
                    static::write($entityType, $record, $definition, $state);
                }
            });
    }

    public static function read(string $entityType, Model $record, CustomFieldDefinition $definition): mixed
    {
        $value = CustomFieldValue::query()
            ->where('definition_id', $definition->id)
            ->where('entity_id', $record->getKey())
            ->first();

        if (! $value) {
            return null;
        }

        return match ($definition->field_type) {
            'number' => $value->value_number,
            'date' => $value->value_date,
            'checkbox' => (bool) $value->value_bool,
            'select' => $value->value_option_id,
            default => $value->value_text,
        };
    }

    public static function write(string $entityType, Model $record, CustomFieldDefinition $definition, mixed $state): void
    {
        $attributes = [
            'value_text' => null,
            'value_number' => null,
            'value_date' => null,
            'value_bool' => null,
            'value_option_id' => null,
        ];

        $column = match ($definition->field_type) {
            'number' => 'value_number',
            'date' => 'value_date',
            'checkbox' => 'value_bool',
            'select' => 'value_option_id',
            default => 'value_text',
        };

        $attributes[$column] = $state === '' ? null : $state;

        CustomFieldValue::query()->updateOrCreate(
            ['definition_id' => $definition->id, 'entity_id' => $record->getKey()],
            $attributes,
        );
    }
}
