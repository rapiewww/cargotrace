<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Shipment;
use App\Services\InvoiceService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class InvoiceApiController extends Controller
{
    public function __construct(
        protected InvoiceService $invoiceService,
        protected PaymentGatewayService $gatewayService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Invoice::class);

        $user = $request->user();
        $query = Invoice::with(['customer', 'freightQuote', 'shipment', 'transactions']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', strtoupper((string) $request->query('status')));
        }

        $invoices = $query->orderByDesc('created_at')->paginate(15);

        return response()->json([
            'status' => 'success',
            'data' => $invoices->items(),
            'meta' => [
                'current_page' => $invoices->currentPage(),
                'last_page' => $invoices->lastPage(),
                'total' => $invoices->total(),
            ],
        ]);
    }

    public function show(Invoice $invoice): JsonResponse
    {
        $this->authorize('view', $invoice);

        return response()->json([
            'status' => 'success',
            'data' => $invoice->load(['customer', 'freightQuote', 'shipment', 'transactions']),
        ]);
    }

    public function storeForShipment(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $validated = $request->validate([
            'currency_code' => ['nullable', Rule::in(['USD', 'EUR', 'IDR'])],
            'incoterms' => ['nullable', Rule::in(['FOB', 'CIF', 'EXW', 'DDP', 'CFR'])],
            'base_freight_amount' => ['nullable', 'numeric', 'min:1'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $invoice = $this->invoiceService->issueForShipment($shipment, $request->user(), $validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Commercial invoice issued for shipment.',
            'data' => $invoice,
        ], Response::HTTP_CREATED);
    }

    public function checkout(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('pay', $invoice);

        $validated = $request->validate([
            'gateway' => ['required', Rule::in(['STRIPE', 'MIDTRANS'])],
            'payment_method' => ['nullable', 'string', 'max:60'],
        ]);

        $transaction = $this->gatewayService->initiateCheckout(
            $invoice,
            $request->user(),
            $validated['gateway'],
            $validated['payment_method'] ?? null
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Checkout session initiated.',
            'data' => $transaction,
        ], Response::HTTP_CREATED);
    }
}
