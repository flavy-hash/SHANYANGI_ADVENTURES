<?php

namespace App\Filament\Resources\Invoices;

use App\Filament\Resources\Invoices\Pages\CreateInvoice;
use App\Filament\Resources\Invoices\Pages\EditInvoice;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Schemas\InvoiceForm;
use App\Filament\Resources\Invoices\Tables\InvoicesTable;
use App\Mail\InvoiceMail;
use App\Models\Invoice;
use App\Models\Quote;
use App\Support\QuotePdf;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;
use UnitEnum;

/**
 * Invoices with PDF download, email and payments. Usually made from a quote
 * (Quotes → Convert to invoice).
 */
class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|UnitEnum|null $navigationGroup = 'Bookings';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function form(Schema $schema): Schema
    {
        return InvoiceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InvoicesTable::configure($table);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['reference', 'customer_name', 'customer_email'];
    }

    /** Unpaid invoices past their due date, as a red badge in the menu. */
    public static function getNavigationBadge(): ?string
    {
        $overdue = Invoice::query()
            ->whereDate('due_date', '<', today())
            ->whereIn('status', ['sent', 'partially_paid'])
            ->count();

        return $overdue > 0 ? (string) $overdue : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Overdue invoices';
    }

    public static function downloadAction(): Action
    {
        return Action::make('pdf')
            ->label('PDF')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->action(fn (Invoice $record) => response()->streamDownload(
                function () use ($record) {
                    echo QuotePdf::output($record);
                },
                $record->pdfFilename(),
                ['Content-Type' => 'application/pdf'],
            ));
    }

    public static function emailAction(): Action
    {
        return Action::make('email')
            ->label('Email to customer')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->requiresConfirmation()
            ->modalDescription(fn (Invoice $record) => 'Sends the invoice PDF to '.$record->customer_email.' and marks it as sent.')
            ->action(function (Invoice $record) {
                try {
                    Mail::to($record->customer_email, $record->customer_name)->send(new InvoiceMail($record));
                } catch (Throwable $e) {
                    Log::error('Invoice email failed', ['invoice' => $record->reference, 'error' => $e->getMessage()]);
                    Notification::make()->title('Email could not be sent')->body('Check the mail settings in .env. You can still download the PDF and send it yourself.')->danger()->send();

                    return;
                }

                if ($record->status === 'draft') {
                    $record->update(['status' => 'sent']);
                }

                Notification::make()->title('Invoice sent to '.$record->customer_email)->success()->send();
            });
    }

    public static function recordPaymentAction(): Action
    {
        return Action::make('recordPayment')
            ->label('Record payment')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (Invoice $record) => $record->status !== 'cancelled' && $record->balance > 0)
            ->modalDescription(fn (Invoice $record) => 'Balance due: '.Quote::money($record->balance).'. The status changes to "Partially paid" or "Paid".')
            ->schema([
                TextInput::make('amount')
                    ->label('Amount received')
                    ->numeric()
                    ->required()
                    ->minValue(0.01)
                    ->prefix(config('quotes.currency_symbol'))
                    ->default(fn (Invoice $record) => $record->balance),
            ])
            ->action(function (Invoice $record, array $data, $livewire) {
                $record->recordPayment((float) $data['amount']);

                Notification::make()
                    ->title('Payment of '.Quote::money($data['amount']).' recorded')
                    ->body($record->balance > 0 ? 'Balance due: '.Quote::money($record->balance) : 'The invoice is fully paid.')
                    ->success()
                    ->send();

                // Refresh the form on the edit page so the totals show the payment.
                if (method_exists($livewire, 'refreshFormData')) {
                    $livewire->refreshFormData(['amount_paid', 'status']);
                }
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
            'create' => CreateInvoice::route('/create'),
            'edit' => EditInvoice::route('/{record}/edit'),
        ];
    }
}
