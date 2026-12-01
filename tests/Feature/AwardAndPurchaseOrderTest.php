<?php

use App\Enums\PrStatus;
use App\Enums\QuoteStatus;
use App\Enums\RfqStatus;
use App\Jobs\SendPurchaseOrder;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use App\Models\User;
use App\Models\Vendor;
use App\Services\AwardService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

test('awarding a closed RFQ atomically updates quotes, creates PO, queues PDF email job, and requires justification for non-lowest bids', function () {
    Queue::fake();

    $rfq = Rfq::factory()->closed()->withQuotes(3)->create();
    $officer = User::factory()->procurementOfficer($rfq->organization)->create();

    $quotesSorted = $rfq->quotes()->orderBy('total')->get();
    $lowestQuote = $quotesSorted->first();
    $higherQuote = $quotesSorted->last();

    // Non-lowest quote without justification is rejected
    $this->actingAs($officer, 'web')
        ->post(route('rfqs.award', $rfq), [
            'rfq_quote_id' => $higherQuote->id,
        ])
        ->assertSessionHasErrors(['award_justification']);

    // Award lowest quote cleanly
    $this->actingAs($officer, 'web')
        ->post(route('rfqs.award', $rfq), [
            'rfq_quote_id' => $lowestQuote->id,
        ])
        ->assertRedirect();

    expect($rfq->fresh()->status)->toBe(RfqStatus::AWARDED);
    expect($rfq->purchaseRequisition->fresh()->status)->toBe(PrStatus::PO_CREATED);
    expect($lowestQuote->fresh()->status)->toBe(QuoteStatus::AWARDED);
    expect($higherQuote->fresh()->status)->toBe(QuoteStatus::LOST);

    $po = PurchaseOrder::where('rfq_id', $rfq->id)->firstOrFail();
    expect((float) $po->total)->toBe((float) $lowestQuote->total);
    expect($po->items()->count())->toBe($lowestQuote->items()->count());

    Queue::assertPushed(SendPurchaseOrder::class, fn (SendPurchaseOrder $job) => $job->purchaseOrder->id === $po->id);

    // Signed PDF download works for awarded vendor & officer, blocks other vendor
    $signedPdfUrl = URL::signedRoute('files.po-pdf', ['purchaseOrder' => $po->id]);
    $this->actingAs($lowestQuote->vendor, 'vendor')->get($signedPdfUrl)->assertOk();
    $this->actingAs($higherQuote->vendor, 'vendor')->get($signedPdfUrl)->assertForbidden();
});

test('single-bid award requires written justification and failed award transaction rolls back atomically', function () {
    Queue::fake();

    $rfq = Rfq::factory()->closed()->withQuotes(1)->create();
    $officer = User::factory()->procurementOfficer($rfq->organization)->create();
    $singleQuote = $rfq->quotes()->firstOrFail();

    expect(fn () => app(AwardService::class)->award($rfq, $singleQuote, $officer, null))
        ->toThrow(ValidationException::class);

    // Simulate forced DB failure during PO creation using event listener
    PurchaseOrder::creating(function () {
        throw new RuntimeException('Simulated database failure');
    });

    try {
        app(AwardService::class)->award($rfq, $singleQuote, $officer, 'Single qualified local supplier.');
        $this->fail('Expected exception was not thrown.');
    } catch (RuntimeException) {
        // Expected rollback
    } finally {
        PurchaseOrder::flushEventListeners();
    }

    expect($rfq->fresh()->status)->toBe(RfqStatus::CLOSED);
    expect($singleQuote->fresh()->status)->toBe(QuoteStatus::SUBMITTED);
    expect(PurchaseOrder::where('rfq_id', $rfq->id)->count())->toBe(0);
    Queue::assertNothingPushed();
});
