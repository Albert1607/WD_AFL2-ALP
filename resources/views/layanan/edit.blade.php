@extends('layouts.app')

@section('title', 'Edit ' . $layanan->nama_layanan . ' – Admin ' . config('bengkel.name'))

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16 flex flex-col gap-8">

    {{-- Top bar: Breadcrumb + Logout --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <nav class="flex items-center gap-2 text-sm text-slate-500" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-white transition-colors">Beranda</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <a href="{{ route('layanan.index') }}" class="hover:text-white transition-colors">Layanan</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <a href="{{ route('layanan.show', $layanan) }}" class="hover:text-white transition-colors">{{ $layanan->nama_layanan }}</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <span class="text-slate-300">Edit</span>
        </nav>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="text-xs font-semibold text-slate-400 hover:text-white border border-white/15 px-3 py-1.5 hover:bg-white/10 transition-colors cursor-pointer"
            >
                Keluar ({{ auth()->user()->name }})
            </button>
        </form>
    </div>

    {{-- Page header --}}
    <div class="flex flex-col gap-2">
        <span class="text-xs font-semibold uppercase tracking-widest text-brand-blue">Admin Layanan</span>
        <h1 class="text-3xl font-bold text-white font-heading">Perbarui Layanan</h1>
        <p class="text-sm text-slate-400">
            Ubah informasi layanan <span class="text-slate-200 font-medium">{{ $layanan->nama_layanan }}</span> sesuai kebutuhan.
        </p>
    </div>

    {{-- Form card --}}
    <div class="glass-card p-6 sm:p-8">
        <form
            method="POST"
            action="{{ route('admin.layanan.update', $layanan) }}"
            enctype="multipart/form-data"
            class="flex flex-col gap-6"
            novalidate
        >
            @csrf
            @method('PUT')

            @include('layanan._form', ['submitLabel' => 'Perbarui Layanan'])
        </form>
    </div>
</div>
@endsection
