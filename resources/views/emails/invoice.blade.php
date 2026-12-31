Dear {!! $invoice->customer_name !!},

Thank you for booking with Shanyangi Adventures.

Please find attached invoice {!! $invoice->reference !!}@if ($invoice->package) for the {!! $invoice->package->title !!}@endif.

Total: {!! \App\Models\Quote::money($invoice->total) !!}
@if ((float) $invoice->amount_paid > 0)
Paid so far: {!! \App\Models\Quote::money($invoice->amount_paid) !!}
@endif
Balance due: {!! \App\Models\Quote::money($invoice->balance) !!}
@if ($invoice->due_date)
Due date: {!! $invoice->due_date->format('j F Y') !!}
@endif

The payment details are on the invoice. Please quote {!! $invoice->reference !!} with your payment. If you have any questions, simply reply to this email.

Kind regards,
The Shanyangi Adventures team
{!! rtrim(config('app.url'), '/') !!}
