<?php

namespace App\Filament\Resources\Invoices\Schemas;

use App\Filament\Resources\Quotes\QuoteResource;
use App\Filament\Resources\Quotes\Schemas\QuoteForm;
use App\Models\Invoice;
use App\Models\Quote;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

/**
 * Invoice form: the quote form's customer, trip and price-line sections, plus
 * issue/due dates, payments and the balance.
 */
class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                QuoteForm::customerSection(),
                Section::make('Invoice')
                    ->columnSpan(1)
                    ->schema([
                        TextEntry::make('reference')
                            ->state(fn (?Invoice $record) => $record?->reference ?? 'Assigned when saved')
                            ->weight('bold'),
                        TextEntry::make('from_quote')
                            ->label('From quote')
                            ->visible(fn (?Invoice $record) => $record?->quote !== null)
                            ->state(fn (?Invoice $record) => $record?->quote
                                ? new HtmlString('<a href="'.e(QuoteResource::getUrl('edit', ['record' => $record->quote])).'" class="underline">'.e($record->quote->reference).'</a>')
                                : null),
                        Select::make('status')
                            ->options(Invoice::STATUSES)
                            ->default('draft')
                            ->required(),
                        DatePicker::make('issue_date')
                            ->default(today())
                            ->native(false)
                            ->displayFormat('j M Y')
                            ->required(),
                        DatePicker::make('due_date')
                            ->default(today()->addDays((int) config('quotes.invoice_due_days')))
                            ->native(false)
                            ->displayFormat('j M Y')
                            ->afterOrEqual('issue_date'),
                        QuoteForm::bankToggle(),
                    ]),
                QuoteForm::tripSection(),
                Section::make('Totals')
                    ->columnSpan(1)
                    ->schema([
                        TextInput::make('discount')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->prefix(config('quotes.currency_symbol'))
                            ->live(onBlur: true),
                        TextInput::make('amount_paid')
                            ->label('Amount paid')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->prefix(config('quotes.currency_symbol'))
                            ->helperText('Or use "Record payment" at the top of the page.')
                            ->live(onBlur: true),
                        TextEntry::make('total_preview')
                            ->label('Total')
                            ->weight('bold')
                            ->state(fn (Get $get) => Quote::money(self::total($get))),
                        TextEntry::make('balance_preview')
                            ->label('Balance due')
                            ->weight('bold')
                            ->size('lg')
                            ->state(fn (Get $get) => Quote::money(max(0, self::total($get) - (float) $get('amount_paid')))),
                    ]),
                QuoteForm::itemsSection(),
                Textarea::make('notes')
                    ->rows(3)
                    ->helperText('Printed on the invoice.')
                    ->columnSpanFull(),
            ]);
    }

    protected static function total(Get $get): float
    {
        return max(0, QuoteForm::subtotal($get('items')) - (float) $get('discount'));
    }
}
