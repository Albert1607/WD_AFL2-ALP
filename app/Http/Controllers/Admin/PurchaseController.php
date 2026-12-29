<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PurchaseDeliveryStatus;
use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseOrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');

        $query = Purchase::with(['supplier', 'user'])
            ->withCount('items')
            ->latest('created_at');

        if (is_string($status) && PurchaseDeliveryStatus::tryFrom(strtoupper($status))) {
            $query->where('delivery_status', PurchaseDeliveryStatus::from(strtoupper($status)));
        }

        $purchases = $query->paginate(15)->withQueryString();

        return view('admin.purchases.index', [
            'purchases' => $purchases,
            'statuses' => PurchaseDeliveryStatus::cases(),
            'status' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        $suppliers = Supplier::with(['supplierProducts.product'])->orderBy('name')->get();
        $selectedSupplierId = $request->integer('supplier_id') ?: ($suppliers->first()?->supplier_id);
        $preselectedProductId = $request->integer('product_id') ?: null;

        return view('admin.purchases.create', compact('suppliers', 'selectedSupplierId', 'preselectedProductId'));
    }

    public function store(Request $request, PurchaseOrderService $poService): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,supplier_id'],
            'total_paid' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.supplier_product_id' => ['required', 'integer', 'exists:supplier_products,supplier_product_id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.purchase_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $supplier = Supplier::findOrFail($validated['supplier_id']);

        $purchase = $poService->createPurchaseOrder(
            admin: $request->user(),
            supplier: $supplier,
            itemsInput: $validated['items'],
            totalPaid: (float) ($validated['total_paid'] ?? 0),
        );

        return redirect()
            ->route('admin.purchases.show', $purchase)
            ->with('success', "PO {$purchase->poCode()} berhasil dibuat ke {$supplier->name}.");
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load(['supplier', 'user', 'items.supplierProduct.product']);

        return view('admin.purchases.show', [
            'purchase' => $purchase,
            'statuses' => PurchaseDeliveryStatus::cases(),
        ]);
    }

    public function update(Request $request, Purchase $purchase, PurchaseOrderService $poService): RedirectResponse
    {
        $validated = $request->validate([
            'delivery_status' => ['required', Rule::enum(PurchaseDeliveryStatus::class)],
            'total_paid' => ['required', 'numeric', 'min:0'],
        ]);

        $updated = $poService->updatePurchase(
            purchase: $purchase,
            admin: $request->user(),
            newStatus: PurchaseDeliveryStatus::from($validated['delivery_status']),
            newTotalPaid: (float) $validated['total_paid'],
        );

        $msg = $updated->delivery_status === PurchaseDeliveryStatus::Received
            ? "PO {$updated->poCode()} berstatus RECEIVED — stok barang otomatis bertambah dan tercatat pada stock_logs!"
            : "PO {$updated->poCode()} berhasil diperbarui.";

        return redirect()
            ->route('admin.purchases.show', $updated)
            ->with('success', $msg);
    }
}
