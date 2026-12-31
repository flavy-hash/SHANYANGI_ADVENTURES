<?php

namespace App\Filament\Resources\Invoices\Tables;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use App\Models\Quote;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InvoicesTable
{
    public const STATUS_COLORS = [
        'draft' => 'gray',
        'sent' => 'info',
        'partially_paid' => 'warning',
        'paid' => 'success',
        'cancelled' => 'danger',
    ];

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (\Illuminate\Database\Eloquent\Builder $query) => $query->with(['quote']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')
                    ->searchable()
                    ->weight('bold')
                    ->fontFamily('mono')
                    ->description(fn (Invoice $record) => $record->quote?->reference ? 'From '.$record->quote->reference : null),
                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable()
                    ->description(fn (Invoice $record) => $record->customer_email),
                TextColumn::make('total')
                    ->state(fn (Invoice $record) => Quote::money($record->total)),
                TextColumn::make('balance')
                    ->label('Balance due')
                    ->state(fn (Invoice $record) => Quote::money($record->balance))
                    ->weight('bold'),
                TextColumn::make('status')
                    ->formatStateUsing(fn (string $state) => Invoice::STATUSES[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state) => self::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('due_date')
                    ->label('Due')
                    ->date('j M Y')
                    ->sortable()
                    ->color(fn (Invoice $record) => $record->isOverdue() ? 'danger' : null)
                    ->description(fn (Invoice $record) => $record->isOverdue() ? 'Overdue' : null),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->date('j M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(Invoice::STATUSES),
                Filter::make('overdue')
                    ->label('Overdue')
                    ->query(fn (Builder $query) => $query
                        ->whereDate('due_date', '<', today())
                        ->whereIn('status', ['sent', 'partially_paid'])),
            ])
            ->recordActions([
                InvoiceResource::downloadAction()->iconButton()->tooltip('Download PDF'),
                ActionGroup::make([
                    EditAction::make(),
                    InvoiceResource::recordPaymentAction(),
                    InvoiceResource::emailAction(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No invoices yet')
            ->emptyStateDescription('Open a quote and choose "Convert to invoice", or create one here.');
    }
}
