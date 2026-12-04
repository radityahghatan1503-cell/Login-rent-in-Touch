@extends('layouts.app')

@section('title', $mobil->merek . ' ' . $mobil->model)

@section('content')
    @php
        $F = \App\Support\Format::class;
        $nama = $mobil->merek . ' ' . $mobil->model;
        $daftar = route($prefix . '.mobil.index');
        $totalService = $service->sum('biaya');
    @endphp

    <a class="back-link" href="{{ $daftar }}">← Kembali ke daftar mobil</a>

    <div class="page-head">
        <div>
            <h1>{{ $nama }}</h1>
            <p>{{ $mobil->plat_nomor }} · {{ $mobil->kategori?->nama_kategori ?? '-' }}@if ($prefix === 'admin') · {{ $mobil->tenant?->nama_rental }}@endif</p>
        </div>
        <div class="actions">
            <x-status :s="$mobil->status" />
            @if ($prefix === 'mitra')
                <a class="btn btn-line btn-sm" href="{{ route('mitra.mobil.edit', $mobil->id_mobil) }}">Ubah</a>
            @endif
        </div>
    </div>

    <div class="card">
        <h2>Keterangan mobil</h2>
        @if ($mobil->foto)
            <img class="preview-foto" src="{{ asset('storage/' . $mobil->foto) }}" alt="Foto {{ $nama }}">
        @endif
        <dl class="dl">
            <dt>Merek / model</dt><dd>{{ $nama }}</dd>
            <dt>Plat nomor</dt><dd>{{ $mobil->plat_nomor }}</dd>
            <dt>Kategori</dt><dd>{{ $mobil->kategori?->nama_kategori ?? '-' }}</dd>
            <dt>Tahun</dt><dd>{{ $mobil->tahun }}</dd>
            <dt>Warna</dt><dd>{{ $mobil->warna ?: '-' }}</dd>
            <dt>Transmisi</dt><dd>{{ ucfirst($mobil->transmisi) }}</dd>
            <dt>Bahan bakar</dt><dd>{{ ucfirst($mobil->bahan_bakar) }}</dd>
            <dt>Kapasitas</dt><dd>{{ $mobil->kapasitas_penumpang }} kursi</dd>
            <dt>Kapasitas mesin</dt><dd>{{ $mobil->cc ? number_format($mobil->cc, 0, ',', '.') . ' cc' : '-' }}</dd>
            <dt>Jatuh tempo pajak</dt><dd>@include('mobil._pajak', ['tanggal' => $mobil->pajak_mobil])</dd>
            <dt>Harga mobil</dt><dd>{{ $mobil->harga_mobil !== null ? $F::rupiah($mobil->harga_mobil) : '-' }}</dd>
            <dt>Harga sewa / hari</dt><dd>{{ $F::rupiah($mobil->harga_per_hari) }}</dd>
            <dt>DP</dt><dd>{{ $mobil->dp_persen !== null ? $mobil->dp_persen . '% dari total sewa' : '-' }}</dd>
            @if ($prefix === 'admin')
                <dt>Mitra</dt><dd>{{ $mobil->tenant?->nama_rental ?? '-' }}</dd>
            @endif
        </dl>
    </div>

    <div class="page-head">
        <div>
            <h2 class="section-title" style="margin-top:0">Riwayat service</h2>
            <p>{{ $service->count() }} catatan · total biaya {{ $F::rupiah($totalService) }}</p>
        </div>
        <a class="btn btn-inline" href="{{ route($prefix . '.mobil.service.create', $mobil->id_mobil) }}">+ Tambah service</a>
    </div>

    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr><th>Tanggal</th><th>Jenis service</th><th>Bengkel</th><th class="num">Kilometer</th><th class="num">Biaya</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($service as $s)
                    <tr>
                        <td>{{ $F::tanggal($s->tanggal_service) }}</td>
                        <td>
                            <strong>{{ $s->jenis_service }}</strong>
                            @if ($s->deskripsi)<span class="sub">{{ $s->deskripsi }}</span>@endif
                        </td>
                        <td>{{ $s->bengkel ?: '-' }}</td>
                        <td class="num">{{ $s->kilometer !== null ? number_format($s->kilometer, 0, ',', '.') . ' km' : '-' }}</td>
                        <td class="num">{{ $F::rupiah($s->biaya) }}</td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-line btn-sm" href="{{ route($prefix . '.mobil.service.edit', [$mobil->id_mobil, $s->id_service]) }}">Ubah</a>
                                <form method="POST" action="{{ route($prefix . '.mobil.service.destroy', [$mobil->id_mobil, $s->id_service]) }}"
                                      onsubmit="return confirm('Hapus catatan service ini? Data yang dihapus tidak bisa dikembalikan.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">Belum ada riwayat service untuk mobil ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
