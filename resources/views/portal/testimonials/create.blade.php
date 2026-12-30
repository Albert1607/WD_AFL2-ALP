@extends(auth()->user()->portalLayout())

@section('title', 'Tulis Testimoni – ' . $sale->orderCode())

@section('content')
<div class="max-w-xl mx-auto glass-card p-6 sm:p-8 space-y-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <span class="text-xs uppercase tracking-widest text-brand-blue font-semibold">Ulasan Terverifikasi</span>
            <h1 class="text-xl font-bold text-white font-heading">Beri Testimoni untuk {{ $sale->orderCode() }}</h1>
        </div>
        <a href="{{ route('portal.orders.show', $sale) }}" class="text-xs text-slate-400 hover:text-white">← Kembali</a>
    </div>

    <div class="bg-white/5 border border-white/10 p-4 text-xs text-slate-300 space-y-1">
        <div class="font-semibold text-white">{{ $sale->vehicle?->displayLabel() ?? 'Pembelian Sparepart' }}</div>
        <div>Item: {{ $sale->items->map(fn ($i) => $i->product?->name)->filter()->implode(', ') }}</div>
    </div>

    <form method="POST" action="{{ route('portal.testimonials.store', $sale) }}" class="space-y-5">
        @csrf
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-2">Rating Kepuasan (1–5 Bintang)</label>
            <select name="rating" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2.5 text-sm text-white">
                @for($i = 5; $i >= 1; $i--)
                    <option value="{{ $i }}" {{ (int) old('rating', 5) === $i ? 'selected' : '' }}>{{ str_repeat('★', $i) }} — {{ $i }} Bintang</option>
                @endfor
            </select>
            @error('rating') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-300 mb-2">Ulasan Anda (Maks. 500 karakter)</label>
            <textarea name="comment" rows="4" maxlength="500" placeholder="Bagikan pengalaman kualitas servis, ketepatan waktu, dan transparansi biaya..." class="w-full bg-white/5 border border-white/15 px-3 py-2.5 text-sm text-white">{{ old('comment') }}</textarea>
            @error('comment') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-start gap-3 p-3 bg-white/5 border border-white/10 cursor-pointer select-none">
            <input type="checkbox" name="is_anonymous" value="1" {{ old('is_anonymous') ? 'checked' : '' }} class="mt-0.5 w-4 h-4 accent-brand-blue">
            <span class="text-xs text-slate-300 leading-relaxed">
                <strong class="text-white block">Tampilkan secara anonim</strong>
                Nama akun/perusahaan Anda akan disembunyikan menjadi "Pelanggan Terverifikasi (Anonim)" di halaman testimoni publik.
            </span>
        </label>

        <x-turnstile />

        <button type="submit" class="w-full bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold py-3 cursor-pointer">
            Kirim Testimoni Terverifikasi
        </button>
    </form>
</div>
@endsection
