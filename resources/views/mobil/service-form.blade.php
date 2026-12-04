@extends('layouts.app')

@php
    $edit = (bool) $service;
    $nama = $mobil->merek . ' ' . $mobil->model;
    $kembali = route($prefix . '.mobil.show', $mobil->id_mobil);
@endphp

@section('title', $edit ? 'Ubah Riwayat Service' : 'Tambah Riwayat Service')

@section('content')
    <a class="back-link" href="{{ $kembali }}">← Kembali ke detail mobil</a>
    <h1>{{ $edit ? 'Ubah riwayat service' : 'Tambah riwayat service' }}</h1>
    <p class="sub">{{ $nama }} · {{ $mobil->plat_nomor }}</p>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">Ada isian yang perlu diperbaiki. Periksa kolom bertanda merah.</div>
    @endif

    <form class="form-card" method="POST" novalidate
          action="{{ $edit ? route($prefix . '.mobil.service.update', [$mobil->id_mobil, $service->id_service]) : route($prefix . '.mobil.service.store', $mobil->id_mobil) }}">
        @csrf
        @if ($edit) @method('PUT') @endif

        <div class="form-grid">
            <x-input name="tanggal_service" label="Tanggal service" type="date" :value="$service?->tanggal_service?->format('Y-m-d')" max="{{ now()->toDateString() }}" required />
            <x-input name="jenis_service" label="Jenis service" :value="$service?->jenis_service" placeholder="Ganti oli, servis berkala, ganti ban" maxlength="100" required />
            <x-input name="bengkel" label="Bengkel" :value="$service?->bengkel" maxlength="100" />
            <x-input name="kilometer" label="Kilometer saat service" type="number" :value="$service?->kilometer" min="0" />
            <x-input name="biaya" label="Biaya (Rp)" type="number" :value="$service ? (int) $service->biaya : null" min="0" step="1000" required />
            <div class="full">
                <x-textarea name="deskripsi" label="Deskripsi" :value="$service?->deskripsi" maxlength="2000" />
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn">{{ $edit ? 'Simpan perubahan' : 'Simpan service' }}</button>
            <a class="btn btn-line" href="{{ $kembali }}">Batal</a>
        </div>
    </form>
@endsection
