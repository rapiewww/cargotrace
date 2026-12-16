<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FreightQuote;
use App\Services\FreightQuotationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class FreightQuoteApiController extends Controller
{
    public function __construct(
        protected FreightQuotationService $quotationService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', FreightQuote::class);

        $user = $request->user();
        $query = FreightQuote::with(['customer', 'originLocation', 'destinationLocation', 'carrier', 'invoice', 'shipment']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', strtoupper((string) $request->query('status')));
        }

        if ($request->filled('transport_mode')) {
            $query->where('transport_mode', strtoupper((string) $request->query('transport_mode')));
        }

        $quotes = $query->orderByDesc('created_at')->paginate(15);

        return response()->json([
            'status' => 'success',
            'data' => $quotes->items(),
            'meta' => [
                'current_page' => $quotes->currentPage(),
                'last_page' => $quotes->lastPage(),
                'total' => $quotes->total(),
            ],
        ]);
    }

    public function estimate(Request $request): JsonResponse
    {
        $this->authorize('create', FreightQuote::class);

        $validated = $request->validate([
            'transport_mode' => ['required', Rule::in(['SEA', 'AIR', 'ROAD'])],
            'origin_location_id' => ['required', 'exists:locations,id'],
            'destination_location_id' => ['required', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type' => ['required', 'string', 'max:50'],
            'total_weight_kg' => ['required', 'numeric', 'min:1'],
            'total_volume_cbm' => ['required', 'numeric', 'min:0.01'],
            'declared_value' => ['nullable', 'numeric', 'min:0'],
            'currency_code' => ['required', Rule::in(['USD', 'EUR', 'IDR'])],
            'is_hazardous' => ['nullable', 'boolean'],
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $this->quotationService->calculateTariff($validated),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', FreightQuote::class);

        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:users,id'],
            'transport_mode' => ['required', Rule::in(['SEA', 'AIR', 'ROAD'])],
            'origin_location_id' => ['required', 'exists:locations,id'],
            'destination_location_id' => ['required', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type' => ['required', 'string', 'max:50'],
            'commodity_description' => ['required', 'string', 'max:255'],
            'hs_code' => ['nullable', 'string', 'max:30'],
            'packaging' => ['nullable', 'string', 'max:80'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'is_hazardous' => ['nullable', 'boolean'],
            'total_weight_kg' => ['required', 'numeric', 'min:1'],
            'total_volume_cbm' => ['required', 'numeric', 'min:0.01'],
            'declared_value' => ['nullable', 'numeric', 'min:0'],
            'currency_code' => ['required', Rule::in(['USD', 'EUR', 'IDR'])],
            'incoterms' => ['required', Rule::in(['FOB', 'CIF', 'EXW', 'DDP', 'CFR'])],
            'desired_departure_date' => ['required', 'date', 'after_or_equal:today'],
            'customer_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $quote = $this->quotationService->submitQuote($request->user(), $validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Freight quote submitted successfully.',
            'data' => $quote,
        ], Response::HTTP_CREATED);
    }

    public function show(FreightQuote $quote): JsonResponse
    {
        $this->authorize('view', $quote);

        return response()->json([
            'status' => 'success',
            'data' => $quote->load(['customer', 'originLocation', 'destinationLocation', 'carrier', 'invoice', 'shipment']),
        ]);
    }

    public function approve(Request $request, FreightQuote $quote): JsonResponse
    {
        $this->authorize('review', $quote);

        $validated = $request->validate([
            'carrier_id' => ['required', 'exists:carriers,id'],
            'incoterms' => ['required', Rule::in(['FOB', 'CIF', 'EXW', 'DDP', 'CFR'])],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'operator_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $approvedQuote = $this->quotationService->approveQuote($quote, $request->user(), $validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Freight quote estimate approved. No invoice or shipment was created.',
            'quote' => $approvedQuote->load(['customer', 'originLocation', 'destinationLocation', 'carrier']),
            'invoice' => null,
        ]);
    }

    public function reject(Request $request, FreightQuote $quote): JsonResponse
    {
        $this->authorize('review', $quote);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $rejected = $this->quotationService->rejectQuote($quote, $request->user(), $validated['rejection_reason']);

        return response()->json([
            'status' => 'success',
            'message' => 'Freight quote declined.',
            'data' => $rejected,
        ]);
    }
}
