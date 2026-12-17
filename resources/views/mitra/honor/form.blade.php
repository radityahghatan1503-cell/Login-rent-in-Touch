@extends('layouts.app')

@php
    $edit = (bool) $honor;
    $terpilih = old('penerima', $honor ? ($honor->jenis_penerima === 'staff' ? 'staff:' . $honor->id_user : 'supir:' . $honor->id_supir) : null);
@endphp

@section('title', $edit ? 'Ubah Honor/Gaji' : 'Catat Honor/Gaji')

@section('content')
    <a class="back-link" href="{{ route('mitra.honor.index') }}">← Kembali ke daftar honor &amp; gaji</a>
    <h1>{{ $edit ? 'Ubah honor/gaji' : 'Catat honor/gaji' }}</h1>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">Ada isian yang perlu diperbaiki. Periksa kolom bertanda merah.</div>
    @endif

    <form class="form-card" method="POST" novalidate
          action="{{ $edit ? route('mitra.honor.update', $honor->id_honor) : route('mitra.honor.store') }}">
        @csrf
        @if ($edit) @method('PUT') @endif

        <div class="form-grid">
            <div class="full">
                <div class="field @error('penerima') has-error @enderror">
                    <label for="penerima">Penerima</label>
                    <select id="penerima" name="penerima" required>
                        <option value="">Pilih staff atau supir</option>
                        @if ($staff->isNotEmpty())
                            <optgroup label="Staff">
                                @foreach ($staff as $u)
                                    <option value="staff:{{ $u->id_user }}" @selected($terpilih === 'staff:' . $u->id_user)>{{ $u->nama }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if ($supir->isNotEmpty())
                            <optgroup label="Supir">
                                @foreach ($supir as $s)
                                    <option value="supir:{{ $s->id_supir }}" @selected($terpilih === 'supir:' . $s->id_supir)>{{ $s->nama_supir }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                    @error('penerima') <div class="error-text">{{ $message }}</div> @enderror
                </div>
            </div>

            <x-select name="jenis" label="Jenis" :options="['gaji' => 'Gaji', 'honor' => 'Honor']" :value="$honor?->jenis ?? 'gaji'" />
            <div></div>

            <x-select name="periode_bulan" label="Bulan" :options="\App\Support\Format::daftarBulan()" :value="$honor?->periode_bulan ?? now()->month" />
            <x-input name="periode_tahun" label="Tahun" type="number" :value="$honor?->periode_tahun ?? now()->year" min="2000" max="2100" required />

            <x-input name="gaji_pokok" label="Gaji pokok / nominal honor (Rp)" type="number" :value="$honor ? (int) $honor->gaji_pokok : null" min="0" step="1000" required />
            <x-input name="tunjangan" label="Tunjangan / bonus (Rp)" type="number" :value="$honor ? (int) $honor->tunjangan : 0" min="0" step="1000" />
            <x-input name="potongan" label="Potongan (Rp)" type="number" :value="$honor ? (int) $honor->potongan : 0" min="0" step="1000"
                     hint="Total bersih = pokok + tunjangan − potongan, dihitung otomatis saat disimpan." />
            <div></div>

            <x-select name="status" label="Status pembayaran" :options="['belum_dibayar' => 'Belum dibayar', 'dibayar' => 'Dibayar']" :value="$honor?->status ?? 'belum_dibayar'" />
            <x-input name="tanggal_bayar" label="Tanggal bayar" type="date" :value="$honor?->tanggal_bayar?->format('Y-m-d')"
                     hint="Diisi jika status Dibayar. Kosong = hari ini." />

            <div class="full"><x-textarea name="catatan" label="Catatan (opsional)" :value="$honor?->catatan" maxlength="1000" /></div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn">{{ $edit ? 'Simpan perubahan' : 'Simpan' }}</button>
            <a class="btn btn-line" href="{{ route('mitra.honor.index') }}">Batal</a>
        </div>
    </form>
@endsection
