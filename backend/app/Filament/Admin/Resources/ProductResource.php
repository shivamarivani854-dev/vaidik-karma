<?php

namespace App\Filament\Admin\Resources;

use App\Domain\Shared\Audit;
use App\Domain\Shared\Money;
use App\Filament\Support\Field;
use App\Filament\Support\StaffResource;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\Warehouse;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductResource extends StaffResource
{
    protected static ?string $model = Product::class;

    protected static string $area = 'catalog';

    protected static bool $creatable = true;

    protected static bool $editable = true;

    protected static string|\UnitEnum|null $navigationGroup = 'Catalog';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?string $navigationLabel = 'Products';

    protected static ?string $modelLabel = 'product';

    protected static ?string $pluralModelLabel = 'Products';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Product')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name_en')->label('Name (English)')->required(),
                TextInput::make('name_hi')->label('Name (Hindi)')->required(),
                Select::make('category_id')->label('Category')->relationship('category', 'name_en')->required(),
                TagsInput::make('synonyms')->label('Other spellings people search')->placeholder('mauli, moli, kalava'),
                Textarea::make('description_en')->label('Description (English)')->rows(2),
                Textarea::make('description_hi')->label('Description (Hindi)')->rows(2),
                FileUpload::make('image_path')->label('Photo')->image()->disk('public')->directory('products')->maxSize(4096),
                Select::make('art')->label('Drawing used until there is a photo')->options(array_combine($a = ['kumkum', 'turmeric', 'thread', 'rice', 'supari', 'spice', 'camphor', 'sandal', 'diya', 'water', 'agarbatti', 'havan', 'flowers', 'leaf', 'coconut', 'fruit', 'banana', 'sweets', 'milk', 'ghee', 'honey', 'dryfruit', 'kalash', 'thali', 'bell', 'conch', 'cloth', 'cloth_yellow', 'cloth_white', 'wood', 'sesame', 'darbha', 'book', 'idol'], $a)),
            ]),
            Section::make('Sizes and prices')->columnSpanFull()->schema([
                Repeater::make('variants')->relationship()->hiddenLabel()->columns(7)->minItems(1)->defaultItems(1)->addActionLabel('Add a size')->deletable(false)->schema([
                    TextInput::make('sku')->label('SKU')->required()->unique('product_variants', 'sku', ignoreRecord: true),
                    TextInput::make('label_en')->label('Size (English)')->required(),
                    TextInput::make('label_hi')->label('Size (Hindi)')->required(),
                    Field::rupees('mrp_paise')->label('MRP')->required(),
                    Field::rupees('price_paise')->label('Selling price')->required()->lte('mrp_paise')->validationMessages(['lte' => 'The selling price cannot be above MRP.']),
                    TextInput::make('max_per_order')->label('Most per order')->numeric()->default(20)->required(),
                    Toggle::make('is_active')->label('On sale')->default(true)->inline(false),
                ]),
            ]),
            Section::make('Tax and legal details')->columns(3)->columnSpanFull()->schema([
                TextInput::make('hsn_code')->label('HSN code'),
                Field::percent('gst_rate_bp')->label('GST rate')->required(),
                TextInput::make('country_of_origin')->default('India')->required(),
                TextInput::make('manufacturer')->label('Manufacturer or packer'),
                TextInput::make('shelf_life_days')->label('Best before (days)')->numeric(),
                TextInput::make('certificate_no')->label('Lab certificate (gemstones)'),
                Toggle::make('is_perishable')->label('Bought fresh each day'),
                Toggle::make('is_food')->label('Food item (packed separately)'),
                Toggle::make('discountable')->label('Pandit discount applies')->default(true),
                Toggle::make('is_active')->label('Shown in the app')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name_en')->label('Product')->description(fn (Product $r) => $r->name_hi)->searchable(query: fn (Builder $query, string $search) => $query->where('search_text', 'like', '%'.mb_strtolower($search).'%')),
            TextColumn::make('category.name_en')->label('Category'),
            TextColumn::make('variants.label_en')->label('Sizes')->listWithLineBreaks()->limitList(3),
            TextColumn::make('prices')->label('Price')->state(fn (Product $r) => $r->variants->map(fn ($v) => Money::format($v->price_paise))->all())->listWithLineBreaks()->limitList(3)->alignEnd(),
            IconColumn::make('is_perishable')->label('Fresh')->boolean()->falseColor('gray'),
            ToggleColumn::make('is_active')->label('Shown')->disabled(fn () => ! self::may(true)),
        ])->modifyQueryUsing(fn (Builder $query) => $query->with('variants', 'category'))->defaultSort('name_en')->filters([SelectFilter::make('category')->relationship('category', 'name_en'), TernaryFilter::make('is_perishable')->label('Bought fresh')])->recordActions([self::editAction()->modalWidth('7xl')]);
    }

    /** Opens a stock row for every new size, so it shows up on the stock page. */
    public static function createAction(): CreateAction
    {
        return parent::createAction()->after(function (Product $record) {
            $warehouse = Warehouse::value('id');
            foreach ($record->variants as $v) {
                StockLevel::firstOrCreate(['warehouse_id' => $warehouse, 'variant_id' => $v->id], ['availability_mode' => $record->is_perishable ? 'daily' : 'stocked']);
            }
            Audit::log('product.created', $record);
        });
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageProduct::route('/')];
    }
}
