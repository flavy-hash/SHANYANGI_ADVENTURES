<?php

namespace Tests\Feature;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Invoices\Pages\CreateInvoice;
use App\Filament\Resources\Invoices\Pages\EditInvoice;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Quotes\Pages\EditQuote;
use App\Mail\InvoiceMail;
use App\Models\Invoice;
use App\Models\Quote;
use App\Models\User;
use App\Support\QuotePdf;
use Database\Seeders\ContentSeeder;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ContentSeeder::class);
        $this->actingAs(User::factory()->create());
    }

    protected function quote(array $overrides = []): Quote
    {
        return Quote::create([
            'customer_name' => 'Jane Traveller',
            'customer_email' => 'jane@example.com',
            'customer_country' => 'United Kingdom',
            'adults' => 2,
            'children' => 1,
            'travel_start' => now()->addMonths(3)->toDateString(),
            'travel_end' => now()->addMonths(3)->addDays(4)->toDateString(),
            'items' => [
                ['description' => 'Serengeti safari, per adult', 'quantity' => 2, 'unit_price' => 2000],
                ['description' => 'Serengeti safari, per child', 'quantity' => 1, 'unit_price' => 1000],
            ],
            'discount' => 250,
            'notes' => 'Includes park fees.',
            'status' => 'sent',
            ...$overrides,
        ]);
    }

    protected function invoice(array $overrides = []): Invoice
    {
        $invoice = Invoice::fromQuote($this->quote());
        $invoice->update($overrides);

        return $invoice;
    }

    public function test_quote_is_converted_to_an_invoice(): void
    {
        $quote = $this->quote();

        Livewire::test(EditQuote::class, ['record' => $quote->getRouteKey()])
            ->assertActionVisible('convertToInvoice')
            ->callAction('convertToInvoice')
            ->assertRedirect(InvoiceResource::getUrl('edit', ['record' => Invoice::sole()]));

        $invoice = Invoice::sole();
        $this->assertMatchesRegularExpression('/^INV-\d{4}-\d{6}$/', $invoice->reference);
        $this->assertSame($quote->id, $invoice->quote_id);
        $this->assertSame('draft', $invoice->status);
        $this->assertSame($quote->items, $invoice->items);
        $this->assertSame('Jane Traveller', $invoice->customer_name);
        $this->assertSame('Includes park fees.', $invoice->notes);
        $this->assertEquals(4750, $invoice->total);
        $this->assertEquals(4750, $invoice->balance);
        $this->assertTrue($invoice->issue_date->isToday());
        $this->assertNotNull($invoice->due_date);
        $this->assertSame('accepted', $quote->fresh()->status);

        // Only one invoice per quote: the button becomes a link to it.
        Livewire::test(EditQuote::class, ['record' => $quote->getRouteKey()])
            ->assertActionHidden('convertToInvoice')
            ->assertActionVisible('viewInvoice');
    }

    public function test_due_date_is_never_after_the_trip_starts(): void
    {
        $invoice = Invoice::fromQuote($this->quote(['travel_start' => now()->addDays(5)->toDateString(), 'travel_end' => null]));

        $this->assertTrue($invoice->due_date->isSameDay(now()->addDays(5)));
    }

    public function test_payments_update_the_balance_and_status(): void
    {
        $invoice = $this->invoice(['status' => 'sent']);

        Livewire::test(EditInvoice::class, ['record' => $invoice->getRouteKey()])
            ->callAction('recordPayment', ['amount' => 1900])
            ->assertHasNoFormErrors();

        $invoice->refresh();
        $this->assertSame('partially_paid', $invoice->status);
        $this->assertEquals(1900, $invoice->amount_paid);
        $this->assertEquals(2850, $invoice->balance);

        Livewire::test(EditInvoice::class, ['record' => $invoice->getRouteKey()])
            ->callAction('recordPayment', ['amount' => 2850]);

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertEquals(0, $invoice->balance);

        Livewire::test(EditInvoice::class, ['record' => $invoice->getRouteKey()])
            ->assertActionHidden('recordPayment');
    }

    public function test_invoice_pdf(): void
    {
        $invoice = $this->invoice(['amount_paid' => 1000, 'status' => 'partially_paid']);

        $html = view('pdf.quote', ['quote' => $invoice->fresh()])->render();
        $this->assertStringContainsString('INVOICE', $html);
        $this->assertStringContainsString($invoice->reference, $html);
        $this->assertStringContainsString($invoice->quote->reference, $html);
        $this->assertStringContainsString('Bill to', $html);
        $this->assertStringContainsString('Due date', $html);
        $this->assertStringContainsString('Amount paid', $html);
        $this->assertStringContainsString('Balance due', $html);
        $this->assertStringContainsString('$3,750.00', $html);
        $this->assertStringNotContainsString('QUOTATION', $html);
        $this->assertStringNotContainsString('>PAID<', $html);

        $invoice->update(['amount_paid' => 4750, 'status' => 'paid']);
        $this->assertStringContainsString('>PAID<', view('pdf.quote', ['quote' => $invoice->fresh()])->render());

        $this->assertStringStartsWith('%PDF', QuotePdf::output($invoice));

        // Quotes are unchanged.
        $quoteHtml = view('pdf.quote', ['quote' => $invoice->quote])->render();
        $this->assertStringContainsString('QUOTATION', $quoteHtml);
        $this->assertStringNotContainsString('Balance due', $quoteHtml);
    }

    public function test_admin_downloads_and_emails_an_invoice(): void
    {
        Mail::fake();
        $invoice = $this->invoice();

        Livewire::test(EditInvoice::class, ['record' => $invoice->getRouteKey()])
            ->callAction('pdf')
            ->assertFileDownloaded($invoice->pdfFilename());

        Livewire::test(EditInvoice::class, ['record' => $invoice->getRouteKey()])
            ->callAction('email');

        Mail::assertSent(InvoiceMail::class, fn ($mail) => $mail->hasTo('jane@example.com'));
        $this->assertSame('sent', $invoice->fresh()->status);
    }

    public function test_invoice_screens_and_overdue_badge(): void
    {
        $invoice = $this->invoice(['status' => 'sent', 'due_date' => now()->subDays(3)->toDateString()]);

        $this->assertTrue($invoice->fresh()->isOverdue());
        $this->assertSame('1', InvoiceResource::getNavigationBadge());

        $this->get(ListInvoices::getUrl())->assertOk()->assertSee($invoice->reference)->assertSee('Overdue');
        $this->get(CreateInvoice::getUrl())->assertOk();
        $this->get(EditInvoice::getUrl(['record' => $invoice]))->assertOk()->assertSee($invoice->reference);

        $invoice->update(['status' => 'paid']);
        $this->assertNull(InvoiceResource::getNavigationBadge());
    }

    public function test_admin_creates_an_invoice_directly(): void
    {
        Repeater::fake();

        Livewire::test(CreateInvoice::class)
            ->fillForm([
                'customer_name' => 'Sam Explorer',
                'customer_email' => 'sam@example.com',
                'adults' => 2,
                'children' => 0,
                'items' => [['description' => 'Kilimanjaro climb', 'quantity' => 2, 'unit_price' => 2500]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $invoice = Invoice::sole();
        $this->assertNull($invoice->quote_id);
        $this->assertEquals(5000, $invoice->total);
        $this->assertNotNull($invoice->due_date);
    }
}
