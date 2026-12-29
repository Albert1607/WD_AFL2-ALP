@extends('layouts.admin')

@section('title', 'Moderasi Testimoni – Admin KPM')

@section('content')
<div>
    <h1 class="text-2xl font-bold text-white font-heading">Moderasi Testimoni Terverifikasi</h1>
    <p class="text-sm text-slate-400">Semua ulasan terhubung ke 1 transaksi selesai (maksimal 1 testimoni per order).</p>
</div>

<div class="glass-card overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
            <tr>
                <th class="px-4 py-3">Order &amp; Tanggal</th>
                <th class="px-4 py-3">Pelanggan</th>
                <th class="px-4 py-3">Mode</th>
                <th class="px-4 py-3">Rating &amp; Komentar</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-white/8">
            @forelse($testimonials as $testimonial)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-semibold text-white">{{ $testimonial->sale?->orderCode() }}</div>
                        <div class="text-xs text-slate-500">{{ $testimonial->created_at?->format('d M Y H:i') }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="text-white font-medium">{{ $testimonial->sale?->customer?->name }}</div>
                        <div class="text-xs text-slate-500">{{ $testimonial->displayVehicleName() }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 text-[10px] font-semibold uppercase border {{ $testimonial->is_anonymous ? 'border-amber-500/40 bg-amber-500/15 text-amber-300' : 'border-emerald-500/40 bg-emerald-500/15 text-emerald-300' }}">
                            {{ $testimonial->is_anonymous ? 'ANONIM' : 'PUBLIK' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 max-w-md">
                        <div class="text-amber-400 text-xs font-bold">{{ str_repeat('★', $testimonial->rating) }} ({{ $testimonial->rating }}/5)</div>
                        <p class="text-xs text-slate-300 mt-1">{{ $testimonial->comment }}</p>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <form method="POST" action="{{ route('admin.testimonials.destroy', $testimonial) }}" onsubmit="return confirm('Hapus testimoni ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs text-red-400 hover:underline cursor-pointer">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada testimoni.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($testimonials->hasPages())
        <div class="p-4 border-t border-white/8">{{ $testimonials->links('vendor.pagination.dark') }}</div>
    @endif
</div>
@endsection
