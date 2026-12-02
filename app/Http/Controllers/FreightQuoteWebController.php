<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\FreightQuote;
use App\Models\Location;
use App\Models\User;
use App\Services\FreightQuotationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FreightQuoteWebController extends Controller
{
    public function __construct(
        protected FreightQuotationService $quotationService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', FreightQuote::class);

        $user = Auth::user();
        $query = FreightQuote::with(['customer', 'originLocation', 'destinationLocation', 'carrier', 'invoice', 'shipment']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', strtoupper((string) $request->query('status')));
        }

        if ($request->filled('mode')) {
            $query->where('transport_mode', strtoupper((string) $request->query('mode')));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('quote_number', 'like', "%{$search}%")
                    ->orWhere('commodity_description', 'like', "%{$search}%");
            });
        }

        $quotes = $query->orderByDesc('created_at')->paginate(12)->withQueryString();

        $summaryBase = FreightQuote::query();
        if ($user->isCustomer()) {
            $summaryBase->where('customer_id', $user->id);
        }

        $stats = [
            'total' => (clone $summaryBase)->count(),
            'submitted' => (clone $summaryBase)->where('status', FreightQuote::STATUS_SUBMITTED)->count(),
            'approved' => (clone $summaryBase)->whereIn('status', [FreightQuote::STATUS_APPROVED, FreightQuote::STATUS_CONVERTED])->count(),
        ];

        return view('quotes.index', compact('quotes', 'stats', 'user'));
    }

    public function create(): View
    {
        $this->authorize('create', FreightQuote::class);

        $user = Auth::user();
        $locations = Location::orderBy('name')->get();
        $customers = in_array($user->role, ['admin', 'operator'], true)
            ? User::where('role', 'customer')->where('is_active', true)->orderBy('name')->get()
            : collect();

        return view('quotes.create', compact('locations', 'customers', 'user'));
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

        $estimate = $this->quotationService->calculateTariff($validated);

        return response()->json([
            'status' => 'success',
            'data' => $estimate,
        ]);
    }

    public function store(Request $request): RedirectResponse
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

        $validated['is_hazardous'] = $request->boolean('is_hazardous');
        $quote = $this->quotationService->submitQuote(Auth::user(), $validated);

        return redirect()->route('quotes.show', $quote)
            ->with('success', __('Freight quote :number submitted for operator review.', ['number' => $quote->quote_number]));
    }

    public function show(FreightQuote $quote): View
    {
        $this->authorize('view', $quote);

        $quote->load(['customer', 'originLocation', 'destinationLocation', 'carrier', 'reviewer', 'invoice.transactions', 'shipment']);
        $modeCarriers = Carrier::where('mode', strtoupper($quote->transport_mode))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('quotes.show', compact('quote', 'modeCarriers'));
    }

    public function approve(Request $request, FreightQuote $quote): RedirectResponse
    {
        $this->authorize('review', $quote);

        $validated = $request->validate([
            'carrier_id' => ['required', 'exists:carriers,id'],
            'incoterms' => ['required', Rule::in(['FOB', 'CIF', 'EXW', 'DDP', 'CFR'])],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'operator_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $invoice = $this->quotationService->approveQuote($quote, Auth::user(), $validated);

        return redirect()->route('invoices.show', $invoice)
            ->with('success', __('Quote approved and Commercial Invoice :number issued.', ['number' => $invoice->invoice_number]));
    }

    public function reject(Request $request, FreightQuote $quote): RedirectResponse
    {
        $this->authorize('review', $quote);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->quotationService->rejectQuote($quote, Auth::user(), $validated['rejection_reason']);

        return redirect()->route('quotes.show', $quote)
            ->with('success', __('Freight quote :number has been declined.', ['number' => $quote->quote_number]));
    }

    public function cancel(FreightQuote $quote): RedirectResponse
    {
        $this->authorize('cancel', $quote);

        $this->quotationService->cancelQuote($quote, Auth::user());

        return redirect()->route('quotes.show', $quote)
            ->with('success', __('Freight quote :number cancelled.', ['number' => $quote->quote_number]));
    }
}
