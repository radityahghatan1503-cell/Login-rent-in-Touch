@extends('layouts.app')

@section('title', 'Pengaturan Layanan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Pengaturan layanan</h1>
            <p>Atur layanan pengambilan kendaraan untuk {{ $tenant->nama_rental }}.</p>
        </div>
    </div>

    <form class="form-card" method="POST" action="{{ route('mitra.pengaturan.update') }}" novalidate>
        @csrf @method('PUT')

        <div class="field">
            <label>Lokasi ambil di rental</label>
            <div>{{ $tenant->alamat ?: 'Alamat rental belum diisi. Hubungi admin platform untuk melengkapinya.' }}</div>
            <div class="hint">Pelanggan yang memilih "Ambil di rental" akan diarahkan ke alamat ini.</div>
        </div>

        <x-input name="biaya_antar" type="number" label="Biaya antar (Rp, tetap per pesanan)"
                 :value="(int) $tenant->biaya_antar" min="0" max="99999999" step="1000" required
                 hint="Dikenakan sekali per pesanan jika pelanggan memilih diantar. Isi 0 jika antar gratis." />

        <div class="form-actions">
            <button type="submit" class="btn">Simpan pengaturan</button>
        </div>
    </form>
@endsection
