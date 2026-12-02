<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\Shipment;
use App\Services\InvoiceService;
use App\Services\PaymentGatewayService;
use App\Support\CommercialPdfBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoiceWebController extends Controller
{
    public function __construct(
        protected InvoiceService $invoiceService,
        protected PaymentGatewayService $gatewayService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Invoice::class);

        $user = Auth::user();
        $query = Invoice::with(['customer', 'freightQuote', 'shipment', 'transactions']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', strtoupper((string) $request->query('status')));
        }

        if ($request->filled('currency')) {
            $query->where('currency_code', strtoupper((string) $request->query('currency')));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('receipt_number', 'like', "%{$search}%");
            });
        }

        $invoices = $query->orderByDesc('created_at')->paginate(12)->withQueryString();

        $summaryBase = Invoice::query();
        if ($user->isCustomer()) {
            $summaryBase->where('customer_id', $user->id);
        }

        $stats = [
            'issued_count' => (clone $summaryBase)->where('status', Invoice::STATUS_ISSUED)->count(),
            'paid_count' => (clone $summaryBase)->where('status', Invoice::STATUS_PAID)->count(),
            'paid_usd' => (float) (clone $summaryBase)->where('status', Invoice::STATUS_PAID)->sum('usd_equivalent_amount'),
            'outstanding_usd' => (float) (clone $summaryBase)->where('status', Invoice::STATUS_ISSUED)->sum('usd_equivalent_amount'),
        ];

        return view('invoices.index', compact('invoices', 'stats', 'user'));
    }

    public function storeForShipment(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('create', Invoice::class);

        $validated = $request->validate([
            'currency_code' => ['nullable', Rule::in(['USD', 'EUR', 'IDR'])],
            'incoterms' => ['nullable', Rule::in(['FOB', 'CIF', 'EXW', 'DDP', 'CFR'])],
            'base_freight_amount' => ['nullable', 'numeric', 'min:1'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $invoice = $this->invoiceService->issueForShipment($shipment, Auth::user(), $validated);

        return redirect()->route('invoices.show', $invoice)
            ->with('success', __('Commercial Invoice :number issued for shipment :tracking.', [
                'number' => $invoice->invoice_number,
                'tracking' => $shipment->tracking_number,
            ]));
    }

    public function show(Invoice $invoice): View
    {
        $this->authorize('view', $invoice);

        $invoice->load([
            'customer',
            'issuer',
            'freightQuote.originLocation',
            'freightQuote.destinationLocation',
            'freightQuote.carrier',
            'shipment.originLocation',
            'shipment.destinationLocation',
            'shipment.carrier',
            'transactions',
        ]);

        $stripePreview = $this->gatewayService->resolveSettlementAmount($invoice, PaymentTransaction::GATEWAY_STRIPE);
        $midtransPreview = $this->gatewayService->resolveSettlementAmount($invoice, PaymentTransaction::GATEWAY_MIDTRANS);

        return view('invoices.show', compact('invoice', 'stripePreview', 'midtransPreview'));
    }

    public function cancel(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('cancel', $invoice);

        $this->invoiceService->cancelInvoice($invoice, Auth::user(), $request->input('notes'));

        return redirect()->route('invoices.show', $invoice)
            ->with('success', __('Invoice :number has been cancelled.', ['number' => $invoice->invoice_number]));
    }

    public function checkout(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('pay', $invoice);

        $validated = $request->validate([
            'gateway' => ['required', Rule::in(['STRIPE', 'MIDTRANS'])],
            'payment_method' => ['nullable', 'string', 'max:60'],
        ]);

        $transaction = $this->gatewayService->initiateCheckout(
            $invoice,
            Auth::user(),
            $validated['gateway'],
            $validated['payment_method'] ?? null
        );

        if ($transaction->gateway_mode === PaymentTransaction::MODE_LIVE_SANDBOX_API && $transaction->checkout_url) {
            return redirect()->away($transaction->checkout_url);
        }

        return redirect()->route('payments.sandbox', $transaction);
    }

    public function sandbox(PaymentTransaction $transaction): View|RedirectResponse
    {
        $invoice = $transaction->invoice()->with(['customer', 'freightQuote', 'shipment'])->firstOrFail();
        $this->authorize('view', $invoice);

        if ($invoice->status === Invoice::STATUS_PAID) {
            return redirect()->route('invoices.show', $invoice)
                ->with('success', __('Invoice :number is already settled.', ['number' => $invoice->invoice_number]));
        }

        return view('payments.sandbox', compact('transaction', 'invoice'));
    }

    public function completeSandbox(Request $request, PaymentTransaction $transaction): RedirectResponse
    {
        $invoice = $transaction->invoice()->firstOrFail();
        $this->authorize('pay', $invoice);

        $validated = $request->validate([
            'outcome' => ['required', Rule::in(['succeed', 'fail'])],
            'payment_method_type' => ['nullable', 'string', 'max:60'],
        ]);

        if ($validated['outcome'] === 'fail') {
            $this->gatewayService->markFailed($transaction, [
                'simulated' => true,
                'reason' => 'Customer declined or cancelled authorization in sandbox.',
            ]);

            return redirect()->route('invoices.show', $invoice)
                ->with('error', __('Payment authorization was declined in sandbox. You may retry checkout.'));
        }

        $method = $validated['payment_method_type'] ?? ($transaction->gateway === PaymentTransaction::GATEWAY_MIDTRANS ? 'bca_va' : 'card');
        $gatewayTxId = ($transaction->gateway === PaymentTransaction::GATEWAY_MIDTRANS ? 'MID-SBX-' : 'pi_sbx_').strtoupper(substr(md5($transaction->transaction_reference), 0, 12));

        // Verify cryptographic signature identically to live webhook flow
        if ($transaction->gateway === PaymentTransaction::GATEWAY_MIDTRANS) {
            $gross = (string) ((int) round((float) $transaction->settlement_amount));
            $signingKey = $this->gatewayService->getMidtransSigningKey();
            $payload = [
                'order_id' => $transaction->transaction_reference,
                'status_code' => '200',
                'gross_amount' => $gross,
                'transaction_status' => 'settlement',
                'transaction_id' => $gatewayTxId,
                'payment_type' => $method,
                'signature_key' => hash('sha512', $transaction->transaction_reference.'200'.$gross.$signingKey),
            ];
            $verified = $this->gatewayService->verifyMidtransSignature($payload, $signingKey);
        } else {
            $payload = [
                'id' => 'evt_sbx_'.substr(md5($transaction->transaction_reference), 0, 12),
                'type' => 'checkout.session.completed',
                'data' => [
                    'object' => [
                        'id' => $transaction->gateway_session_id,
                        'payment_intent' => $gatewayTxId,
                        'payment_status' => 'paid',
                        'metadata' => [
                            'transaction_reference' => $transaction->transaction_reference,
                        ],
                    ],
                ],
            ];
            $raw = (string) json_encode($payload);
            $ts = time();
            $secret = $this->gatewayService->getStripeWebhookSecret();
            $sig = "t={$ts},v1=".hash_hmac('sha256', "{$ts}.{$raw}", $secret);
            $verified = $this->gatewayService->verifyStripeSignature($raw, $sig, $secret);
        }

        if (! $verified) {
            abort(401, 'Sandbox signature verification failed.');
        }

        $settledInvoice = $this->gatewayService->settleSuccess($transaction, $payload, $gatewayTxId, $method, true);

        return redirect()->route('invoices.show', $settledInvoice)
            ->with('success', __('Payment verified and settled via :gateway. Receipt :receipt issued.', [
                'gateway' => $transaction->gateway,
                'receipt' => $settledInvoice->receipt_number,
            ]));
    }

    public function handleReturn(PaymentTransaction $transaction): RedirectResponse
    {
        $invoice = $transaction->invoice()->firstOrFail();
        $this->authorize('view', $invoice);

        $this->gatewayService->syncLiveTransactionStatus($transaction);
        $invoice->refresh();

        if ($invoice->status === Invoice::STATUS_PAID) {
            return redirect()->route('invoices.show', $invoice)
                ->with('success', __('Payment confirmed for invoice :number.', ['number' => $invoice->invoice_number]));
        }

        return redirect()->route('invoices.show', $invoice)
            ->with('error', __('Payment is still pending confirmation from gateway.'));
    }

    public function downloadPdf(Invoice $invoice): HttpResponse
    {
        $this->authorize('view', $invoice);

        $binary = CommercialPdfBuilder::build($invoice, false);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$invoice->invoice_number}.pdf\"",
        ]);
    }

    public function downloadReceiptPdf(Invoice $invoice): HttpResponse
    {
        $this->authorize('view', $invoice);

        if ($invoice->status !== Invoice::STATUS_PAID) {
            abort(404, 'Official receipt is only available for paid invoices.');
        }

        $binary = CommercialPdfBuilder::build($invoice, true);
        $filename = ($invoice->receipt_number ?? $invoice->invoice_number).'.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
