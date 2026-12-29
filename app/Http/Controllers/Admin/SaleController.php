<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\SaleStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\PaymentService;
use App\Services\SaleService;
use App\Services\WhatsAppLinkBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';

        $query = Sale::with(['customer', 'cashier', 'vehicle.vehicleModel.brand', 'payments'])
            ->withCount('items')
            ->latest('created_at');

        if (is_string($status) && SaleStatus::tryFrom(strtoupper($status))) {
            $query->where('status', SaleStatus::from(strtoupper($status)));
        }

        if ($search !== '') {
            $numeric = (int) preg_replace('/\D+/', '', $search);
            $query->where(function ($q) use ($search, $numeric): void {
                if ($numeric > 0) {
                    $q->orWhere('sale_id', $numeric);
                }
                $q->orWhereHas('customer', fn ($u) => $u->withTrashed()->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('vehicle', fn ($v) => $v->withTrashed()->where('license_plate', 'like', "%{$search}%"));
            });
        }

        $sales = $query->paginate(15)->withQueryString();

        return view('admin.sales.index', [
            'sales' => $sales,
            'statuses' => SaleStatus::cases(),
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        $customers = User::customers()->with('vehicles.vehicleModel.brand')->orderBy('name')->get();
        $products = Product::with(['category', 'brand'])->orderBy('product_category_id')->orderBy('name')->get();

        return view('admin.sales.create', [
            'customers' => $customers,
            'products' => $products,
            'statuses' => [SaleStatus::Booking, SaleStatus::Queued, SaleStatus::InProgress, SaleStatus::Completed],
            'paymentTypes' => PaymentType::cases(),
            'paymentMethods' => PaymentMethod::cases(),
        ]);
    }

    public function store(Request $request, SaleService $saleService, WhatsAppLinkBuilder $whatsApp): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:users,user_id'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,vehicle_id'],
            'status' => ['required', Rule::enum(SaleStatus::class)],
            'service_mileage' => ['nullable', 'integer', 'min:0'],
            'complaint' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,product_id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'payment_type' => ['nullable', Rule::enum(PaymentType::class)],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'payment_amount' => ['nullable', 'numeric', 'min:1'],
            'payment_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $customer = User::findOrFail($validated['customer_id']);
        $vehicle = ! empty($validated['vehicle_id']) ? Vehicle::findOrFail($validated['vehicle_id']) : null;

        $initialPayment = null;
        if (! empty($validated['payment_amount']) && ! empty($validated['payment_type']) && ! empty($validated['payment_method'])) {
            $initialPayment = [
                'type' => PaymentType::from($validated['payment_type']),
                'method' => PaymentMethod::from($validated['payment_method']),
                'amount' => (float) $validated['payment_amount'],
                'notes' => $validated['payment_notes'] ?? null,
            ];
        }

        $sale = $saleService->createWalkInSale(
            admin: $request->user(),
            customer: $customer,
            vehicle: $vehicle,
            itemsInput: $validated['items'],
            initialStatus: SaleStatus::from($validated['status']),
            mileage: isset($validated['service_mileage']) ? (int) $validated['service_mileage'] : null,
            complaint: $validated['complaint'] ?? null,
            initialPayment: $initialPayment,
        );

        return redirect()
            ->route('admin.sales.show', $sale)
            ->with('success', "Transaksi {$sale->orderCode()} berhasil dicatat.")
            ->with('wa_redirect_url', $whatsApp->adminStatusUpdateUrl($sale));
    }

    public function show(Sale $sale, WhatsAppLinkBuilder $whatsApp): View
    {
        $sale->load(['customer', 'cashier', 'vehicle.vehicleModel.brand', 'items.product.category', 'payments.verifier', 'testimonial']);
        $products = Product::with(['category', 'brand'])->orderBy('product_category_id')->orderBy('name')->get();
        $waStatusUrl = $whatsApp->adminStatusUpdateUrl($sale);

        return view('admin.sales.show', [
            'sale' => $sale,
            'products' => $products,
            'statuses' => SaleStatus::cases(),
            'paymentTypes' => PaymentType::cases(),
            'paymentMethods' => PaymentMethod::cases(),
            'waStatusUrl' => $waStatusUrl,
        ]);
    }

    public function updateStatus(
        Request $request,
        Sale $sale,
        SaleService $saleService,
        WhatsAppLinkBuilder $whatsApp,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(SaleStatus::class)],
            'service_mileage' => ['nullable', 'integer', 'min:0'],
        ]);

        $updated = $saleService->updateStatus(
            sale: $sale,
            admin: $request->user(),
            newStatus: SaleStatus::from($validated['status']),
            mileage: isset($validated['service_mileage']) ? (int) $validated['service_mileage'] : null,
        );

        return redirect()
            ->route('admin.sales.show', $updated)
            ->with('success', "Status {$updated->orderCode()} diperbarui menjadi {$updated->status->label()}.")
            ->with('wa_redirect_url', $whatsApp->adminStatusUpdateUrl($updated));
    }

    public function addItems(Request $request, Sale $sale, SaleService $saleService): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,product_id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $saleService->addItemsToActiveSale($sale, $request->user(), [[
            'product_id' => (int) $validated['product_id'],
            'quantity' => (int) $validated['quantity'],
            'unit_price' => $validated['unit_price'] ?? null,
        ]]);

        return redirect()
            ->route('admin.sales.show', $sale)
            ->with('success', 'Item baru berhasil ditambahkan ke transaksi.');
    }

    public function storePayment(
        Request $request,
        Sale $sale,
        PaymentService $paymentService,
        WhatsAppLinkBuilder $whatsApp,
    ): RedirectResponse {
        $validated = $request->validate([
            'type' => ['required', Rule::enum(PaymentType::class)],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_proof' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = $paymentService->recordAdminPayment(
            sale: $sale,
            admin: $request->user(),
            type: PaymentType::from($validated['type']),
            method: PaymentMethod::from($validated['method']),
            amount: (float) $validated['amount'],
            proofFile: $request->file('payment_proof'),
            notes: $validated['notes'] ?? null,
        );

        $sale->refresh()->load(['customer', 'vehicle']);

        return redirect()
            ->route('admin.sales.show', $sale)
            ->with('success', "Pembayaran {$payment->type->label()} berhasil dicatat dan terverifikasi.")
            ->with('wa_redirect_url', $whatsApp->adminPaymentVerifiedUrl($sale, $payment));
    }
}
