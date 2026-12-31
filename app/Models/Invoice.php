<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An invoice, usually made from an accepted quote (admin: Quotes → Convert to invoice).
 * Same price lines as a quote: [{description, quantity, unit_price}]. Totals are calculated.
 */
class Invoice extends Model
{
    public const STATUSES = [
        'draft' => 'Draft',
        'sent' => 'Sent',
        'partially_paid' => 'Partially paid',
        'paid' => 'Paid',
        'cancelled' => 'Cancelled',
    ];

    protected $fillable = [
        'reference', 'quote_id', 'status', 'package_id', 'trip_request_id',
        'customer_name', 'customer_email', 'customer_phone', 'customer_country',
        'adults', 'children', 'travel_start', 'travel_end', 'items', 'discount', 'amount_paid',
        'issue_date', 'due_date', 'notes', 'show_bank_details',
    ];

    protected $attributes = [
        'status' => 'draft',
        'discount' => 0,
        'amount_paid' => 0,
        'show_bank_details' => true,
    ];

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'discount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'travel_start' => 'date',
            'travel_end' => 'date',
            'issue_date' => 'date',
            'due_date' => 'date',
            'show_bank_details' => 'boolean',
        ];
    }

    /**
     * Reference like "INV-2026-000042", derived from the id once the invoice exists.
     */
    protected static function booted(): void
    {
        static::created(function (Invoice $invoice) {
            if (! $invoice->reference) {
                $invoice->forceFill(['reference' => sprintf('INV-%s-%06d', $invoice->created_at->format('Y'), $invoice->id)])->saveQuietly();
            }
        });
    }

    /**
     * A new invoice with the quote's customer, trip, price lines and notes.
     * Due date: config('quotes.invoice_due_days') from today, or the trip start if that is sooner.
     */
    public static function fromQuote(Quote $quote): self
    {
        $due = now()->addDays((int) config('quotes.invoice_due_days'))->startOfDay();
        if ($quote->travel_start && $quote->travel_start->isFuture() && $quote->travel_start->lt($due)) {
            $due = $quote->travel_start->copy();
        }

        return self::create([
            'quote_id' => $quote->id,
            'package_id' => $quote->package_id,
            'trip_request_id' => $quote->trip_request_id,
            'customer_name' => $quote->customer_name,
            'customer_email' => $quote->customer_email,
            'customer_phone' => $quote->customer_phone,
            'customer_country' => $quote->customer_country,
            'adults' => $quote->adults,
            'children' => $quote->children,
            'travel_start' => $quote->travel_start,
            'travel_end' => $quote->travel_end,
            'items' => $quote->items ?? [],
            'discount' => $quote->discount,
            'notes' => $quote->notes,
            'show_bank_details' => $quote->show_bank_details,
            'issue_date' => today(),
            'due_date' => $due,
        ]);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function tripRequest(): BelongsTo
    {
        return $this->belongsTo(TripRequest::class);
    }

    protected function subtotal(): Attribute
    {
        return Attribute::get(fn () => round(collect($this->items ?? [])->sum(fn (array $item) => Quote::lineTotal($item)), 2));
    }

    protected function total(): Attribute
    {
        return Attribute::get(fn () => max(0, round($this->subtotal - (float) $this->discount, 2)));
    }

    protected function balance(): Attribute
    {
        return Attribute::get(fn () => max(0, round($this->total - (float) $this->amount_paid, 2)));
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && $this->due_date->isBefore(today())
            && ! in_array($this->status, ['paid', 'cancelled', 'draft'], true)
            && $this->balance > 0;
    }

    /**
     * Adds a payment and moves the status to "Partially paid" or "Paid".
     */
    public function recordPayment(float $amount): void
    {
        $this->amount_paid = round((float) $this->amount_paid + $amount, 2);
        $this->status = $this->balance <= 0 ? 'paid' : 'partially_paid';
        $this->save();
    }

    public function pdfFilename(): string
    {
        return 'Invoice-'.($this->reference ?? 'draft').'.pdf';
    }
}
