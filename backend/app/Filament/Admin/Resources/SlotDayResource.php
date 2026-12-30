<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Support\StaffResource;
use App\Models\SlotCapacity;
use App\Models\SlotTemplate;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SlotDayResource extends StaffResource
{
    protected static ?string $model = SlotCapacity::class;

    protected static string $area = 'zones';

    protected static bool $creatable = true;

    protected static bool $editable = true;

    protected static string|\UnitEnum|null $navigationGroup = 'Delivery setup';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Slots by day';

    protected static ?string $modelLabel = 'slot on a day';

    protected static ?string $pluralModelLabel = 'Slots by day';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('zone_id')->label('Zone')->relationship('zone', 'name_en')->required(),
            DatePicker::make('date')->required()->format('Y-m-d'),
            Select::make('slot_template_id')->label('Slot')->options(fn () => SlotTemplate::orderBy('starts_at')->get()->mapWithKeys(fn ($s) => [$s->id => "{$s->starts_at} – {$s->ends_at}"]))->required(),
            TextInput::make('capacity')->label('Orders allowed')->numeric()->minValue(0)->required(),
            Toggle::make('is_paused')->label('Pause this slot'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('date')->label('Date')->date('D, d M')->sortable(),
            TextColumn::make('slotTemplate.starts_at')->label('Slot')->formatStateUsing(fn (SlotCapacity $r) => $r->slotTemplate->starts_at.' – '.$r->slotTemplate->ends_at),
            TextColumn::make('zone.name_en')->label('Zone'),
            TextColumn::make('booked')->label('Booked')->formatStateUsing(fn (SlotCapacity $r) => "{$r->booked} of {$r->capacity}")->color(fn (SlotCapacity $r) => $r->booked >= $r->capacity ? 'danger' : null),
            ToggleColumn::make('is_paused')->label('Paused')->disabled(fn () => ! self::may(true)),
        ])->defaultSort('date', 'desc')->filters([SelectFilter::make('zone')->relationship('zone', 'name_en')])->recordActions([self::editAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageSlotDay::route('/')];
    }
}
