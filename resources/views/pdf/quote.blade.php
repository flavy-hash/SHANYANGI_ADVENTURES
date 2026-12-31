@php
    /** @var \App\Models\Quote|\App\Models\Invoice $quote  The document: a quotation or an invoice (same fields). */
    use App\Models\Quote;

    $isInvoice = $quote instanceof \App\Models\Invoice;
    $docName = $isInvoice ? 'Invoice' : 'Quotation';

    $site = config('site');
    $website = preg_replace('#^https?://#', '', rtrim(config('app.url'), '/'));
    $items = $quote->items ?? [];
    $nights = $quote->travel_start && $quote->travel_end ? $quote->travel_start->diffInDays($quote->travel_end) : null;

    // Logo (resources/pdf/logo.png, from public/images/logo/shanyangi-logo.png), embedded so the PDF needs no web request.
    $logo = 'data:image/png;base64,'.base64_encode(file_get_contents(resource_path('pdf/logo.png')));

    // Bank accounts from Admin → Site settings → Bank details (App\Support\BankDetails).
    $bankAccounts = $quote->show_bank_details ? \App\Support\BankDetails::accounts() : [];
    $bankNote = \App\Support\BankDetails::note();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $docName }} {{ $quote->reference }}</title>
    <style>
        /* Cinzel (resources/pdf/fonts, SIL Open Font License) for titles and labels, like the website. */
        @font-face { font-family: 'Cinzel'; font-style: normal; font-weight: normal; src: url('{{ str_replace('\\', '/', resource_path('pdf/fonts/Cinzel-Regular.ttf')) }}') format('truetype'); }
        @font-face { font-family: 'Cinzel'; font-style: normal; font-weight: bold; src: url('{{ str_replace('\\', '/', resource_path('pdf/fonts/Cinzel-Bold.ttf')) }}') format('truetype'); }

        @page { margin: 34px 40px 70px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5px; color: #2b1b0b; line-height: 1.5; }
        h1, h2, h3, p { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .muted { color: #7a6754; }
        .green { color: #6a4211; }

        .header td { vertical-align: top; }
        .company { font-size: 9.5px; line-height: 1.55; margin-top: 6px; }
        .doc-title { font-family: 'Cinzel', serif; font-size: 23px; font-weight: bold; color: #3a2307; text-align: right; letter-spacing: 1.5px; }
        .meta { margin-top: 6px; }
        .meta td { text-align: right; padding: 1px 0; font-size: 10px; }
        .meta td.label { color: #7a6754; padding-right: 10px; }
        .rule { height: 3px; background: #6a4211; margin: 16px 0 18px; }

        .boxes td.box { width: 50%; vertical-align: top; background: #fcf8f0; border-radius: 6px; padding: 12px 14px; }
        .boxes td.gap { width: 14px; }
        .box-title { font-family: 'Cinzel', serif; font-size: 9px; font-weight: bold; letter-spacing: 1.2px; text-transform: uppercase; color: #9a5800; margin-bottom: 6px; }
        .kv td { padding: 2px 0; vertical-align: top; }
        .kv td.k { color: #7a6754; width: 38%; }
        .kv td.v { font-weight: bold; color: #3a2307; }

        .items { margin-top: 20px; }
        .items th { font-family: 'Cinzel', serif; background: #3a2307; color: #fff; font-size: 9px; letter-spacing: 1px; text-transform: uppercase; text-align: left; padding: 8px 10px; }
        .items th.num, .items td.num { text-align: right; }
        .items td { padding: 9px 10px; border-bottom: 1px solid #e6dfcf; vertical-align: top; }
        .items tr.alt td { background: #fbf8f2; }

        .totals { width: 46%; margin-left: 54%; margin-top: 12px; }
        .totals td { padding: 5px 10px; }
        .totals td.num { text-align: right; }
        .totals tr.grand td { font-family: 'Cinzel', serif; background: #6a4211; color: #fff; font-size: 13px; font-weight: bold; padding: 10px; }

        .notes { margin-top: 22px; padding: 12px 14px; border-left: 3px solid #f6a623; background: #fbf8f2; }
        .payment { margin-top: 18px; border: 1px solid #ecdcc0; border-radius: 6px; padding: 12px 14px; background: #fbf5ea; page-break-inside: avoid; }
        .payment .box-title { color: #6a4211; }
        .bank td.account { vertical-align: top; padding: 4px 14px 4px 0; }
        .bank .kv td { padding: 1px 0; font-size: 9.5px; }
        .bank .kv td.k { width: 42%; }
        .payment-ref { margin-top: 8px; font-size: 9.5px; }
        .payment-note { margin-top: 4px; font-size: 9px; color: #7a6754; }
        .terms { margin-top: 18px; font-size: 9px; color: #7a6754; }
        .terms ol { margin: 4px 0 0; padding-left: 16px; }
        .totals tr.paid td { color: #2f6b3f; }
        .stamp { margin-top: 8px; text-align: right; }
        .stamp span { display: inline-block; border: 2px solid #2f6b3f; color: #2f6b3f; font-family: 'Cinzel', serif; font-weight: bold; font-size: 14px; letter-spacing: 3px; padding: 3px 12px; border-radius: 4px; }
        .stamp.cancelled span { border-color: #b42318; color: #b42318; }
        .footer { position: fixed; bottom: -44px; left: 0; right: 0; font-size: 8.5px; color: #7a6754; text-align: center; border-top: 1px solid #e6dfcf; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="footer">
        {{ config('app.name') === 'Laravel' ? 'Shanyangi Adventures' : config('app.name') }} · {{ $website }}@if ($site['email']) · {{ $site['email'] }}@endif @if ($site['phone']) · {{ $site['phone'] }}@endif
        · {{ $docName }} {{ $quote->reference }}
    </div>

    {{-- Header: company + document details --}}
    <table class="header">
        <tr>
            <td style="width: 55%;">
                <img src="{{ $logo }}" style="width: 194px; height: 70px;" alt="Shanyangi Adventures &amp; Safaris">
                <div class="company muted">
                    Tanzania safaris, Kilimanjaro climbs &amp; Zanzibar escapes<br>
                    @if ($site['address']){{ $site['address'] }}<br>@endif
                    @if ($site['email']){{ $site['email'] }}@endif @if ($site['email'] && $site['phone']) · @endif @if ($site['phone']){{ $site['phone'] }}@endif
                    @if ($site['email'] || $site['phone'])<br>@endif
                    {{ $website }}
                </div>
            </td>
            <td style="width: 45%;">
                <div class="doc-title">{{ strtoupper($docName) }}</div>
                <table class="meta">
                    @if ($isInvoice)
                        <tr><td class="label">Invoice no.</td><td><strong>{{ $quote->reference }}</strong></td></tr>
                        <tr><td class="label">Issue date</td><td>{{ ($quote->issue_date ?? $quote->created_at->timezone(config('site.timezone')))->format('j F Y') }}</td></tr>
                        @if ($quote->due_date)
                            <tr><td class="label">Due date</td><td><strong>{{ $quote->due_date->format('j F Y') }}</strong></td></tr>
                        @endif
                        @if ($quote->quote?->reference)
                            <tr><td class="label">Quotation</td><td>{{ $quote->quote->reference }}</td></tr>
                        @endif
                    @else
                        <tr><td class="label">Reference</td><td><strong>{{ $quote->reference }}</strong></td></tr>
                        <tr><td class="label">Date</td><td>{{ $quote->created_at->timezone(config('site.timezone'))->format('j F Y') }}</td></tr>
                        @if ($quote->valid_until)
                            <tr><td class="label">Valid until</td><td>{{ $quote->valid_until->format('j F Y') }}</td></tr>
                        @endif
                    @endif
                </table>
                @if ($isInvoice && in_array($quote->status, ['paid', 'cancelled'], true))
                    <div @class(['stamp', 'cancelled' => $quote->status === 'cancelled'])><span>{{ strtoupper(\App\Models\Invoice::STATUSES[$quote->status]) }}</span></div>
                @endif
            </td>
        </tr>
    </table>

    <div class="rule"></div>

    {{-- Customer + trip --}}
    <table class="boxes">
        <tr>
            <td class="box">
                <div class="box-title">{{ $isInvoice ? 'Bill to' : 'Prepared for' }}</div>
                <table class="kv">
                    <tr><td class="k">Name</td><td class="v">{{ $quote->customer_name }}</td></tr>
                    <tr><td class="k">Email</td><td class="v">{{ $quote->customer_email }}</td></tr>
                    @if ($quote->customer_phone)<tr><td class="k">Phone</td><td class="v">{{ $quote->customer_phone }}</td></tr>@endif
                    @if ($quote->customer_country)<tr><td class="k">Country</td><td class="v">{{ $quote->customer_country }}</td></tr>@endif
                </table>
            </td>
            <td class="gap"></td>
            <td class="box">
                <div class="box-title">Your trip</div>
                <table class="kv">
                    <tr><td class="k">Package</td><td class="v">{{ $quote->package?->title ?? 'Tailor-made journey' }}</td></tr>
                    <tr>
                        <td class="k">Travellers</td>
                        <td class="v">{{ $quote->adults }} {{ str('adult')->plural($quote->adults) }}@if ($quote->children), {{ $quote->children }} {{ $quote->children === 1 ? 'child' : 'children' }}@endif</td>
                    </tr>
                    <tr>
                        <td class="k">Travel dates</td>
                        <td class="v">
                            @if ($quote->travel_start)
                                {{ $quote->travel_start->format('j M Y') }}@if ($quote->travel_end) – {{ $quote->travel_end->format('j M Y') }}@endif
                            @else
                                To be confirmed
                            @endif
                        </td>
                    </tr>
                    @if ($nights)<tr><td class="k">Duration</td><td class="v">{{ $nights + 1 }} days · {{ $nights }} {{ str('night')->plural($nights) }}</td></tr>@endif
                </table>
            </td>
        </tr>
    </table>

    {{-- Itemised costs --}}
    <table class="items">
        <thead>
            <tr>
                <th style="width: 6%;">#</th>
                <th>Description</th>
                <th class="num" style="width: 10%;">Qty</th>
                <th class="num" style="width: 17%;">Unit price</th>
                <th class="num" style="width: 17%;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $i => $item)
                <tr @class(['alt' => $i % 2 === 1])>
                    <td class="muted">{{ $i + 1 }}</td>
                    <td>{{ $item['description'] ?? '' }}</td>
                    <td class="num">{{ rtrim(rtrim(number_format((float) ($item['quantity'] ?? 0), 2), '0'), '.') }}</td>
                    <td class="num">{{ Quote::money($item['unit_price'] ?? 0) }}</td>
                    <td class="num">{{ Quote::money(Quote::lineTotal($item)) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No items.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals">
        <tr><td class="muted">Subtotal</td><td class="num">{{ Quote::money($quote->subtotal) }}</td></tr>
        @if ((float) $quote->discount > 0)
            <tr><td class="muted">Discount</td><td class="num">− {{ Quote::money($quote->discount) }}</td></tr>
        @endif
        @if ($isInvoice)
            <tr><td><strong>Total</strong></td><td class="num"><strong>{{ Quote::money($quote->total) }}</strong></td></tr>
            @if ((float) $quote->amount_paid > 0)
                <tr class="paid"><td>Amount paid</td><td class="num">− {{ Quote::money($quote->amount_paid) }}</td></tr>
            @endif
            <tr class="grand"><td>Balance due</td><td class="num">{{ Quote::money($quote->balance) }}</td></tr>
        @else
            <tr class="grand"><td>Total</td><td class="num">{{ Quote::money($quote->total) }}</td></tr>
        @endif
    </table>

    @if ($quote->notes)
        <div class="notes">
            <div class="box-title">Notes</div>
            {!! nl2br(e($quote->notes)) !!}
        </div>
    @endif

    @if ($bankAccounts)
        <div class="payment">
            <div class="box-title">Payment details</div>
            <table class="bank">
                @foreach (array_chunk($bankAccounts, 2) as $row)
                    <tr>
                        @foreach ($row as $account)
                            <td class="account" style="width: 50%;">
                                <table class="kv">
                                    @foreach (\App\Support\BankDetails::FIELDS as $field => $label)
                                        @if (filled($account[$field] ?? null))
                                            <tr><td class="k">{{ $label }}</td><td class="v">{{ $account[$field] }}</td></tr>
                                        @endif
                                    @endforeach
                                </table>
                            </td>
                        @endforeach
                        @if (count($row) === 1)<td style="width: 50%;"></td>@endif
                    </tr>
                @endforeach
            </table>
            <p class="payment-ref">Payment reference: <strong>{{ $quote->reference }}</strong></p>
            @if ($bankNote)
                <p class="payment-note">{{ $bankNote }}</p>
            @endif
        </div>
    @endif

    <div class="terms">
        <strong class="green">Terms</strong>
        <ol>
            @foreach (config($isInvoice ? 'quotes.invoice_terms' : 'quotes.terms') as $term)
                <li>{{ $term }}</li>
            @endforeach
        </ol>
        @if ($isInvoice)
            <p style="margin-top: 10px;">Thank you for booking with Shanyangi Adventures. For any question about this invoice, simply reply to our email quoting {{ $quote->reference }}.</p>
        @else
            <p style="margin-top: 10px;">Thank you for considering Shanyangi Adventures. To accept this quotation or ask a question, simply reply to our email quoting reference {{ $quote->reference }}.</p>
        @endif
    </div>
</body>
</html>
