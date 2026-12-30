<?php

namespace App\Filament\Admin\Pages;

use App\Domain\Identity\Staff;
use App\Domain\Shared\Rules;
use App\Filament\Support\Field;
use App\Models\RuleVersion;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class BusinessRules extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Business rules';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Staff::can(auth('admin')->user(), 'rules');
    }

    public function getSubheading(): string
    {
        $v = RuleVersion::with('author')->latest('id')->first();

        return 'A change applies to new orders only. Last changed '.$v?->created_at->timezone('Asia/Kolkata')->format('d M Y, g:i A').' by '.($v?->author?->name ?? 'setup').'.';
    }

    public function mount(): void
    {
        $this->form->fill(Rules::all());
    }

    private const PERCENT = ['discount_rate_bp', 'points_silver_bp', 'points_gold_bp', 'points_platinum_bp'];

    private const LABELS = [
        'Pandit discount' => ['discount_rate_bp' => 'Customer discount', 'discount_cap_paise' => 'Most per order', 'discount_min_order_paise' => 'Smallest order that gets it'],
        'Pandit points' => ['points_silver_bp' => 'Silver rate', 'points_gold_bp' => 'Gold rate', 'points_platinum_bp' => 'Platinum rate', 'tier_gold_orders' => 'Orders in 90 days for Gold', 'tier_platinum_orders' => 'Orders in 90 days for Platinum', 'points_release_hours' => 'Hours after delivery before points are ready', 'points_expiry_months' => 'Months before points expire', 'remember_pandit_days' => 'Days a customer\'s Pandit is remembered', 'benefit_alert_paise' => 'Warn Finance when a Pandit spends', 'benefit_limit_paise' => 'PAN needed above (per tax year)'],
        'Cash on delivery' => ['cod_limit_paise' => 'Largest order', 'cod_fee_paise' => 'Charge', 'cod_max_refusals' => 'Refused orders before it is switched off'],
        'Delivery' => ['puja_buffer_minutes' => 'Minutes between delivery and puja', 'same_day_lead_minutes' => 'Minutes of notice for same-day slots', 'perishable_cutoff_hour' => 'Hour to order fresh items for next morning (24-hour)', 'perishable_same_day_from_hour' => 'Same-day fresh items only for slots from (24-hour)'],
        'Payments, refunds and quotes' => ['payment_timeout_minutes' => 'Minutes to pay before cancelling', 'issue_window_hours' => 'Hours to report a problem', 'refund_approval_above_paise' => 'Refunds above this need Finance', 'quote_minutes' => 'Minutes to send a quote', 'quote_valid_hours' => 'Hours a quote is valid', 'quote_puja_gap_hours' => 'Quote ends this many hours before the puja', 'free_service_limit' => 'Free service requests per 30 days'],
    ];

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            ...array_map(fn ($title, $fields) => Section::make($title)->columns(3)->schema(array_map(fn ($key, $label) => match (true) {
                in_array($key, self::PERCENT, true) => Field::percent($key)->label($label)->required(),
                str_ends_with($key, '_paise') => Field::rupees($key)->label($label)->required(),
                default => TextInput::make($key)->label($label)->numeric()->integer()->minValue(0)->required(),
            }, array_keys($fields), $fields)), array_keys(self::LABELS), self::LABELS),
            Section::make()->schema([TextInput::make('reason')->label('Why are you changing this?')->required()->minLength(5)]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save')->footer([Actions::make([Action::make('save')->label('Save rules')->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $reason = $data['reason'];
        unset($data['reason']);
        Rules::change($data, auth('admin')->user(), $reason);
        $this->form->fill(Rules::all());
        Notification::make()->success()->title('Rules saved')->body('New orders use them from now.')->send();
    }
}
