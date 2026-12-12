<?php

namespace App\Filament\Pages;

use Closure;
use UnitEnum;
use BackedEnum;
use NumberFormatter;
use Filament\Pages\Page;
use Filament\Actions\Action;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Support\Enums\FontWeight;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use App\Support\ActivitySchemeCalculator;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\UnorderedList;
use Filament\Schemas\Components\Utilities\Get;

class BusinessCalculator extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'Field Operations';

    protected static ?string $navigationLabel = 'Activity Calculator';

    protected static ?string $title = 'Activity Scheme Calculator';

    protected static ?string $slug = 'business-calculator';

    protected string $view = 'filament.pages.business-calculator';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->content->fill(ActivitySchemeCalculator::defaults());
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('resetDefaults')
                ->label('Reset defaults')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(function (): void {
                    $this->content->fill(ActivitySchemeCalculator::defaults());
                    $this->resetValidation();
                }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Grid::make(['default' => 1, 'lg' => 2])
                    ->schema([
                        $this->inputsSection()->columnSpan(1),
                        Group::make([
                            $this->calculationsSection(),
                            $this->quickSummarySection(),
                            $this->notesSection(),
                        ])->columnSpan(1),
                    ]),
            ]);
    }

    protected function inputsSection(): Section
    {
        return Section::make('1. Inputs')
            ->description('Edit the fields below. All billing, stock-cost, and KPI results recalculate automatically.')
            ->schema([
                $this->numericInput('rate_per_strip', 'Selling price (₹)', 'Taxable selling price per paid strip (PTR or PTS), before GST.', 0, '0.01')
                    ->prefix('₹'),

                $this->numericInput('activity_expenditure', 'Activity expenditure (₹)', 'Amount spent on the activity.', 0, '0.01')
                    ->prefix('₹'),

                $this->numericInput('billing_kpi_target_multiple', 'Billing KPI target (multiple)', 'Example: 3 means taxable sales should be 3× activity expenditure.', 0, '0.01')
                    ->suffix('x'),

                TextInput::make('chemist_scheme')
                    ->label('Chemist scheme')
                    ->placeholder('e.g. 10+3, 10+2, 100+100')
                    ->helperText('Enter deal ratio as paid+free (e.g. 10+3, 10+2, 100+100, or 10 for no free strips).')
                    ->required()
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (ActivitySchemeCalculator::parseChemistScheme(is_scalar($value) ? (string) $value : null) === null) {
                            $fail('Enter scheme as paid+free (for example 10+3 or 100+100) with paid units greater than 0.');
                        }
                    })
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($livewire, $component) => $livewire->validateOnly($component->getStatePath())),

                $this->numericInput('boxes_count', 'No. of boxes', 'Total paid boxes billed under the activity.', 0, '1'),

                $this->numericInput('gst_percent', 'GST rate (%)', 'Enter 5% as 5. GST is excluded from sales KPI.', 0, '0.1')
                    ->maxValue(100)
                    ->suffix('%'),
                $this->numericInput('cost_per_strip', 'Cost per strip (₹)', 'Landed cost per strip; applied to paid + free strips.', 0, '0.01')
                    ->prefix('₹'),
                $this->numericInput('strips_per_box', 'Strips per box', 'Paid strips in 1 box; multiplied by No. of boxes.', 1, 1)
                    ->integer(),
            ]);
    }

    protected function calculationsSection(): Section
    {
        return Section::make('2. Automatic Calculations')
            ->columns(['default' => 1, 'sm' => 2])
            ->schema([
                TextEntry::make('paid_strips_total')
                    ->label('Paid strips')
                    ->state(fn (Get $get): string => $this->countValue($this->computed($get)['paid_strips_total']))
                    ->weight(FontWeight::SemiBold),

                TextEntry::make('free_strips_total')
                    ->label('Free strips')
                    ->state(fn (Get $get): string => $this->countValue($this->computed($get)['free_strips_total']))
                    ->weight(FontWeight::SemiBold),

                TextEntry::make('total_strips_supplied')
                    ->label('Total strips supplied')
                    ->state(fn (Get $get): string => $this->countValue($this->computed($get)['total_strips_supplied']))
                    ->weight(FontWeight::SemiBold),

                TextEntry::make('paid_boxes_total')
                    ->label('Paid boxes')
                    ->state(fn (Get $get): string => $this->countValue($this->computed($get)['paid_boxes_total']))
                    ->weight(FontWeight::SemiBold),

                TextEntry::make('taxable_sales')
                    ->label('Taxable sales / billing (₹)')
                    ->state(fn (Get $get): string => $this->money($this->computed($get)['taxable_sales']))
                    ->weight(FontWeight::Bold),

                TextEntry::make('gst_amount')
                    ->label('GST amount (₹)')
                    ->state(fn (Get $get): string => $this->money($this->computed($get)['gst_amount']))
                    ->weight(FontWeight::SemiBold),

                TextEntry::make('total_invoice_value')
                    ->label('Total invoice value incl. GST (₹)')
                    ->state(fn (Get $get): string => $this->money($this->computed($get)['total_invoice_value']))
                    ->weight(FontWeight::Bold),

                TextEntry::make('stock_cost')
                    ->label('Stock cost (₹)')
                    ->state(fn (Get $get): string => $this->money($this->computed($get)['stock_cost']))
                    ->weight(FontWeight::SemiBold),

                TextEntry::make('contribution_before_activity')
                    ->label('Contribution before activity (₹)')
                    ->state(fn (Get $get): string => $this->money($this->computed($get)['contribution_before_activity']))
                    ->weight(FontWeight::SemiBold)
                    ->color(fn (Get $get): string => $this->computed($get)['contribution_before_activity'] < 0 ? 'danger' : 'gray'),

                TextEntry::make('net_profit_after_activity')
                    ->label('Net profit after activity (₹)')
                    ->state(fn (Get $get): string => $this->money($this->computed($get)['net_profit_after_activity']))
                    ->weight(FontWeight::Bold)
                    ->color(fn (Get $get): string => $this->computed($get)['net_profit_after_activity'] < 0 ? 'danger' : 'success'),

                TextEntry::make('billing_multiple')
                    ->label('Billing multiple')
                    ->state(fn (Get $get): string => $this->multiple($this->computed($get)['billing_multiple']))
                    ->weight(FontWeight::SemiBold),

                TextEntry::make('net_profit_multiple')
                    ->label('Net profit multiple')
                    ->state(fn (Get $get): string => $this->multiple($this->computed($get)['net_profit_multiple']))
                    ->weight(FontWeight::SemiBold)
                    ->color(function (Get $get): string {
                        $value = $this->computed($get)['net_profit_multiple'];

                        return $value !== null && $value < 0 ? 'danger' : 'gray';
                    }),

                TextEntry::make('billing_kpi_achievement')
                    ->label('Billing KPI achievement')
                    ->state(fn (Get $get): string => $this->percentage($this->computed($get)['billing_kpi_achievement']))
                    ->weight(FontWeight::Bold)
                    ->color(function (Get $get): string {
                        $value = $this->computed($get)['billing_kpi_achievement'];
                        if ($value === null) {
                            return 'gray';
                        }

                        return $value >= 1.0 ? 'success' : 'warning';
                    }),

                TextEntry::make('required_taxable_sales')
                    ->label('Required taxable sales for target (₹)')
                    ->state(fn (Get $get): string => $this->money($this->computed($get)['required_taxable_sales']))
                    ->weight(FontWeight::SemiBold),

                TextEntry::make('additional_taxable_sales_needed')
                    ->label('Additional taxable sales needed (₹)')
                    ->state(fn (Get $get): string => $this->money($this->computed($get)['additional_taxable_sales_needed']))
                    ->weight(FontWeight::SemiBold),

                TextEntry::make('surplus_above_target')
                    ->label('Surplus above target (₹)')
                    ->state(fn (Get $get): string => $this->money($this->computed($get)['surplus_above_target']))
                    ->weight(FontWeight::Bold)
                    ->color('success')
                    ->visible(fn (Get $get): bool => $this->computed($get)['surplus_above_target'] > 0),
            ]);
    }

    protected function quickSummarySection(): Section
    {
        return Section::make('3. Quick Summary')
            ->columns(['default' => 1, 'sm' => 2])
            ->schema([
                TextEntry::make('summary_taxable_sales')
                    ->label('Taxable sales (ex-GST)')
                    ->state(fn (Get $get): string => $this->money($this->computed($get)['taxable_sales']))
                    ->size(TextSize::Large)
                    ->weight(FontWeight::Bold),

                TextEntry::make('summary_total_invoice_value')
                    ->label('Total invoice value (incl. GST)')
                    ->state(fn (Get $get): string => $this->money($this->computed($get)['total_invoice_value']))
                    ->size(TextSize::Large)
                    ->weight(FontWeight::Bold),

                TextEntry::make('summary_billing_multiple')
                    ->label('Billing multiple')
                    ->state(fn (Get $get): string => $this->multiple($this->computed($get)['billing_multiple']))
                    ->size(TextSize::Large)
                    ->weight(FontWeight::Bold),

                TextEntry::make('summary_net_profit')
                    ->label('Net profit')
                    ->state(fn (Get $get): string => $this->money($this->computed($get)['net_profit_after_activity']))
                    ->size(TextSize::Large)
                    ->weight(FontWeight::Bold)
                    ->color(fn (Get $get): string => $this->computed($get)['net_profit_after_activity'] < 0 ? 'danger' : 'success'),

                TextEntry::make('summary_net_profit_multiple')
                    ->label('Net profit multiple')
                    ->state(fn (Get $get): string => $this->multiple($this->computed($get)['net_profit_multiple']))
                    ->size(TextSize::Large)
                    ->weight(FontWeight::Bold)
                    ->color(function (Get $get): string {
                        $value = $this->computed($get)['net_profit_multiple'];

                        return $value !== null && $value < 0 ? 'danger' : 'gray';
                    }),
            ]);
    }

    protected function notesSection(): Section
    {
        return Section::make('4. Notes')
            ->schema([
                UnorderedList::make([
                    'Billing multiple = taxable sales before GST ÷ activity expenditure.',
                    'Net profit multiple = (taxable sales − cost of all supplied strips − activity expenditure) ÷ activity expenditure.',
                ])->columns(1),
            ]);
    }

    protected function numericInput(string $name, string $label, string $helperText, int|float $minValue, int|string $step): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->helperText($helperText)
            ->numeric()
            ->minValue($minValue)
            ->step($step)
            ->required()
            ->live(onBlur: true)
            ->afterStateUpdated(fn ($livewire, $component) => $livewire->validateOnly($component->getStatePath()));
    }

    /**
     * Compute derived calculator outputs from current schema state.
     *
     * @return array{
     *     paid_strips_total: float,
     *     free_strips_total: float,
     *     total_strips_supplied: float,
     *     paid_boxes_total: float|null,
     *     taxable_sales: float,
     *     gst_amount: float,
     *     total_invoice_value: float,
     *     stock_cost: float,
     *     contribution_before_activity: float,
     *     net_profit_after_activity: float,
     *     billing_multiple: float|null,
     *     net_profit_multiple: float|null,
     *     billing_kpi_achievement: float|null,
     *     required_taxable_sales: float,
     *     additional_taxable_sales_needed: float,
     *     surplus_above_target: float
     * }
     */
    protected function computed(Get $get): array
    {
        return ActivitySchemeCalculator::compute([
            'activity_expenditure' => $get('activity_expenditure'),
            'chemist_scheme' => $get('chemist_scheme'),
            'boxes_count' => $get('boxes_count'),
            'rate_per_strip' => $get('rate_per_strip'),
            'gst_percent' => $get('gst_percent'),
            'cost_per_strip' => $get('cost_per_strip'),
            'strips_per_box' => $get('strips_per_box'),
            'billing_kpi_target_multiple' => $get('billing_kpi_target_multiple'),
        ]);
    }

    protected function money(?float $value): string
    {
        if ($value === null) {
            return '—';
        }

        if (class_exists(NumberFormatter::class)) {
            $formatted = (new NumberFormatter('en_IN', NumberFormatter::CURRENCY))->formatCurrency($value, 'INR');
            if ($formatted !== false) {
                return $formatted;
            }
        }

        return ($value < 0 ? '-₹' : '₹').number_format(abs($value), 2);
    }

    protected function multiple(?float $value): string
    {
        if ($value === null) {
            return '—';
        }

        return number_format($value, 2).'x';
    }

    protected function percentage(?float $value): string
    {
        if ($value === null) {
            return '—';
        }

        return number_format($value * 100, 1).'%';
    }

    protected function countValue(?float $value): string
    {
        if ($value === null) {
            return '—';
        }

        if (abs($value - round($value)) < 0.0001) {
            return number_format((int) round($value), 0);
        }

        return rtrim(rtrim(number_format($value, 2), '0'), '.');
    }
}
