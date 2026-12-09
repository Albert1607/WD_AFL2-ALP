@php
    $isEdit = isset($layanan);
    $hargaDefault = $isEdit ? (string) (float) $layanan->harga_mulai : '';
@endphp

@if($errors->any())
    <div class="border border-red-500/40 bg-red-500/10 p-4 text-sm text-red-300 flex flex-col gap-2" role="alert">
        <p class="font-semibold text-red-200">Terdapat kesalahan pada data yang dikirim:</p>
        <ul class="list-disc list-inside flex flex-col gap-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    {{-- Kategori Layanan --}}
    <div class="flex flex-col gap-2">
        <label for="kategori_id" class="text-sm font-medium text-slate-200">
            Kategori Layanan <span class="text-red-400">*</span>
        </label>
        <select
            id="kategori_id"
            name="kategori_id"
            required
            aria-invalid="{{ $errors->has('kategori_id') ? 'true' : 'false' }}"
            @error('kategori_id') aria-describedby="kategori_id-error" @enderror
            class="w-full bg-[#12161D] border {{ $errors->has('kategori_id') ? 'border-red-500/70' : 'border-white/15' }} px-4 py-3 text-sm text-white focus:border-brand-blue focus:outline-none transition-colors"
        >
            <option value="">-- Pilih Kategori --</option>
            @foreach($categories as $kategori)
                <option
                    value="{{ $kategori->id }}"
                    @selected((string) old('kategori_id', $layanan->kategori_id ?? '') === (string) $kategori->id)
                >
                    {{ $kategori->nama_kategori }}
                </option>
            @endforeach
        </select>
        @error('kategori_id')
            <p id="kategori_id-error" class="text-xs text-red-400">{{ $message }}</p>
        @enderror
    </div>

    {{-- Nama Layanan --}}
    <div class="flex flex-col gap-2">
        <label for="nama_layanan" class="text-sm font-medium text-slate-200">
            Nama Layanan <span class="text-red-400">*</span>
        </label>
        <input
            id="nama_layanan"
            type="text"
            name="nama_layanan"
            value="{{ old('nama_layanan', $layanan->nama_layanan ?? '') }}"
            required
            maxlength="255"
            placeholder="Contoh: Ganti Oli Mesin (Oil Service)"
            aria-invalid="{{ $errors->has('nama_layanan') ? 'true' : 'false' }}"
            @error('nama_layanan') aria-describedby="nama_layanan-error" @enderror
            class="w-full bg-white/5 border {{ $errors->has('nama_layanan') ? 'border-red-500/70' : 'border-white/15' }} px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none transition-colors"
        >
        @error('nama_layanan')
            <p id="nama_layanan-error" class="text-xs text-red-400">{{ $message }}</p>
        @enderror
    </div>

    {{-- Slug --}}
    <div class="flex flex-col gap-2">
        <label for="slug" class="text-sm font-medium text-slate-200">
            Slug URL <span class="text-xs text-slate-500 font-normal">(opsional)</span>
        </label>
        <input
            id="slug"
            type="text"
            name="slug"
            value="{{ old('slug', $layanan->slug ?? '') }}"
            maxlength="255"
            placeholder="contoh: ganti-oli-mesin"
            aria-invalid="{{ $errors->has('slug') ? 'true' : 'false' }}"
            @error('slug') aria-describedby="slug-error" @enderror
            class="w-full bg-white/5 border {{ $errors->has('slug') ? 'border-red-500/70' : 'border-white/15' }} px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none transition-colors"
        >
        <p class="text-xs text-slate-500">
            Kosongkan untuk membuat slug otomatis dari nama layanan. Gunakan huruf kecil, angka, dan tanda hubung (-).
        </p>
        @error('slug')
            <p id="slug-error" class="text-xs text-red-400">{{ $message }}</p>
        @enderror
    </div>

    {{-- Harga Mulai --}}
    <div class="flex flex-col gap-2">
        <label for="harga_mulai" class="text-sm font-medium text-slate-200">
            Harga Mulai (Rp) <span class="text-red-400">*</span>
        </label>
        <input
            id="harga_mulai"
            type="number"
            name="harga_mulai"
            value="{{ old('harga_mulai', $hargaDefault) }}"
            required
            min="0"
            max="99999999.99"
            step="0.01"
            placeholder="Contoh: 150000"
            aria-invalid="{{ $errors->has('harga_mulai') ? 'true' : 'false' }}"
            @error('harga_mulai') aria-describedby="harga_mulai-error" @enderror
            class="w-full bg-white/5 border {{ $errors->has('harga_mulai') ? 'border-red-500/70' : 'border-white/15' }} px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none transition-colors"
        >
        @error('harga_mulai')
            <p id="harga_mulai-error" class="text-xs text-red-400">{{ $message }}</p>
        @enderror
    </div>

    {{-- Estimasi Durasi --}}
    <div class="flex flex-col gap-2 md:col-span-2">
        <label for="estimasi_durasi" class="text-sm font-medium text-slate-200">
            Estimasi Durasi <span class="text-red-400">*</span>
        </label>
        <input
            id="estimasi_durasi"
            type="text"
            name="estimasi_durasi"
            value="{{ old('estimasi_durasi', $layanan->estimasi_durasi ?? '') }}"
            required
            maxlength="100"
            placeholder="Contoh: 30–45 menit"
            aria-invalid="{{ $errors->has('estimasi_durasi') ? 'true' : 'false' }}"
            @error('estimasi_durasi') aria-describedby="estimasi_durasi-error" @enderror
            class="w-full bg-white/5 border {{ $errors->has('estimasi_durasi') ? 'border-red-500/70' : 'border-white/15' }} px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none transition-colors"
        >
        @error('estimasi_durasi')
            <p id="estimasi_durasi-error" class="text-xs text-red-400">{{ $message }}</p>
        @enderror
    </div>

    {{-- Deskripsi --}}
    <div class="flex flex-col gap-2 md:col-span-2">
        <label for="deskripsi" class="text-sm font-medium text-slate-200">
            Deskripsi Layanan <span class="text-red-400">*</span>
        </label>
        <textarea
            id="deskripsi"
            name="deskripsi"
            rows="5"
            required
            maxlength="5000"
            placeholder="Jelaskan detail pengerjaan, manfaat, dan suku cadang yang termasuk dalam layanan ini..."
            aria-invalid="{{ $errors->has('deskripsi') ? 'true' : 'false' }}"
            @error('deskripsi') aria-describedby="deskripsi-error" @enderror
            class="w-full bg-white/5 border {{ $errors->has('deskripsi') ? 'border-red-500/70' : 'border-white/15' }} px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none transition-colors resize-y"
        >{{ old('deskripsi', $layanan->deskripsi ?? '') }}</textarea>
        @error('deskripsi')
            <p id="deskripsi-error" class="text-xs text-red-400">{{ $message }}</p>
        @enderror
    </div>

    {{-- Gambar --}}
    <div class="flex flex-col gap-3 md:col-span-2">
        <label for="gambar" class="text-sm font-medium text-slate-200">
            Foto Layanan <span class="text-xs text-slate-500 font-normal">(opsional, JPG/PNG/WEBP maks. 2 MB)</span>
        </label>

        @if($isEdit)
            <div class="flex items-center gap-4 p-3 bg-white/4 border border-white/10">
                <img
                    src="{{ $layanan->gambarUrl() }}"
                    alt="Foto saat ini untuk {{ $layanan->nama_layanan }}"
                    class="w-24 h-16 object-cover shrink-0 border border-white/10"
                >
                <div class="text-xs text-slate-400 flex flex-col gap-1">
                    <span class="text-slate-200 font-medium">Foto saat ini</span>
                    <span>Unggah file baru di bawah jika ingin mengganti foto layanan ini.</span>
                </div>
            </div>
        @endif

        <input
            id="gambar"
            type="file"
            name="gambar"
            accept="image/jpeg,image/png,image/webp"
            aria-invalid="{{ $errors->has('gambar') ? 'true' : 'false' }}"
            @error('gambar') aria-describedby="gambar-error" @enderror
            class="w-full bg-white/5 border {{ $errors->has('gambar') ? 'border-red-500/70' : 'border-white/15' }} px-4 py-2.5 text-sm text-slate-300 file:mr-4 file:py-2 file:px-4 file:border-0 file:text-xs file:font-semibold file:bg-brand-blue file:text-white hover:file:bg-blue-700 cursor-pointer"
        >
        @error('gambar')
            <p id="gambar-error" class="text-xs text-red-400">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-white/10">
    <a
        href="{{ $isEdit ? route('layanan.show', $layanan) : route('layanan.index') }}"
        class="px-5 py-3 text-sm font-semibold text-slate-300 glass-card hover:bg-white/12 transition-colors"
    >
        Batal
    </a>
    <button
        type="submit"
        class="px-6 py-3 text-sm font-semibold text-white bg-brand-blue hover:bg-blue-700 transition-colors shadow-lg shadow-blue-900/40 cursor-pointer"
    >
        {{ $submitLabel }}
    </button>
</div>
