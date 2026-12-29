<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $showTrashed = $request->boolean('trashed');
        $query = Supplier::withCount(['supplierProducts', 'purchases'])->orderBy('name');

        if ($showTrashed) {
            $query->onlyTrashed();
        }

        $suppliers = $query->paginate(15)->withQueryString();

        return view('admin.suppliers.index', compact('suppliers', 'showTrashed'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone_number' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        Supplier::create($validated);

        return redirect()
            ->route('admin.suppliers.index')
            ->with('success', 'Supplier baru berhasil ditambahkan.');
    }

    public function edit(Supplier $supplier): View
    {
        $supplier->load(['supplierProducts.product.category', 'supplierProducts.product.brand']);
        $goodsProducts = Product::goods()->orderBy('name')->get();

        return view('admin.suppliers.edit', compact('supplier', 'goodsProducts'));
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone_number' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $supplier->update($validated);

        return redirect()
            ->route('admin.suppliers.edit', $supplier)
            ->with('success', 'Data supplier berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $name = $supplier->name;
        $supplier->delete();

        return redirect()
            ->route('admin.suppliers.index')
            ->with('success', "Supplier \"{$name}\" berhasil diarsipkan.");
    }

    public function restore(int $supplierId): RedirectResponse
    {
        $supplier = Supplier::onlyTrashed()->findOrFail($supplierId);
        $supplier->restore();

        return redirect()
            ->route('admin.suppliers.index')
            ->with('success', "Supplier \"{$supplier->name}\" berhasil dipulihkan.");
    }

    public function storeProduct(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,product_id'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'min_order' => ['required', 'integer', 'min:1'],
        ]);

        $product = Product::with('category')->findOrFail($validated['product_id']);
        if (! $product->isGoods()) {
            return back()->with('error', 'Katalog supplier hanya berlaku untuk produk barang (GOODS).');
        }

        SupplierProduct::updateOrCreate(
            [
                'supplier_id' => $supplier->supplier_id,
                'product_id' => $product->product_id,
            ],
            [
                'purchase_price' => $validated['purchase_price'],
                'min_order' => $validated['min_order'],
            ],
        );

        return redirect()
            ->route('admin.suppliers.edit', $supplier)
            ->with('success', "Harga beli {$product->name} berhasil disimpan untuk supplier {$supplier->name}.");
    }

    public function destroyProduct(Supplier $supplier, SupplierProduct $supplierProduct): RedirectResponse
    {
        if ($supplierProduct->supplier_id !== $supplier->supplier_id) {
            abort(404);
        }

        if ($supplierProduct->purchaseItems()->exists()) {
            return back()->with('error', 'Item katalog tidak dapat dihapus karena sudah tercatat pada PO pembelian historis.');
        }

        $supplierProduct->delete();

        return redirect()
            ->route('admin.suppliers.edit', $supplier)
            ->with('success', 'Produk berhasil dihapus dari katalog supplier.');
    }
}
