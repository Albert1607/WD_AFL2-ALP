<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StockLogChangeType;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockLog;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StockLogController extends Controller
{
    public function index(Request $request): View
    {
        $productId = $request->integer('product_id') ?: null;
        $changeType = $request->query('change_type');

        $query = StockLog::with(['product', 'user'])->latest('created_at')->latest('stock_log_id');

        if ($productId) {
            $query->where('product_id', $productId);
        }

        if (is_string($changeType) && StockLogChangeType::tryFrom(strtoupper($changeType))) {
            $query->where('change_type', StockLogChangeType::from(strtoupper($changeType)));
        }

        $logs = $query->paginate(20)->withQueryString();
        $goodsProducts = Product::goods()->orderBy('name')->get();

        return view('admin.stock-logs.index', [
            'logs' => $logs,
            'goodsProducts' => $goodsProducts,
            'changeTypes' => StockLogChangeType::cases(),
            'productId' => $productId,
            'changeType' => $changeType,
        ]);
    }

    public function storeAdjustment(Request $request, StockService $stockService): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,product_id'],
            'change_type' => ['required', Rule::in([StockLogChangeType::Opname->value, StockLogChangeType::Other->value])],
            'stock_after' => ['required', 'integer', 'min:0'],
            'notes' => ['required', 'string', 'max:500'],
        ], [
            'notes.required' => 'Catatan alasan opname / penyesuaian stok wajib diisi untuk jejak audit.',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        $stockService->adjustManually(
            product: $product,
            newQuantity: (int) $validated['stock_after'],
            changeType: StockLogChangeType::from($validated['change_type']),
            actor: $request->user(),
            notes: $validated['notes'],
        );

        return redirect()
            ->route('admin.stock-logs.index')
            ->with('success', "Penyesuaian stok {$product->name} berhasil dicatat ke audit stock_logs.");
    }
}
