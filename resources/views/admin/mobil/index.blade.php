@extends('layouts.app')

@section('title', 'Mobil Semua Mitra')

@section('content')
    <div class="page-head">
        <div>
            <h1>Mobil</h1>
            <p>Seluruh unit dari semua mitra rental.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.mobil.index') }}" class="toolbar">
        <input type="search" class="grow" name="q" value="{{ $cari }}" placeholder="Cari plat, merek, atau model" aria-label="Cari mobil">
        <select name="tenant" aria-label="Filter mitra">
            <option value="">Semua mitra</option>
            @foreach ($tenants as $id => $nama)
                <option value="{{ $id }}" @selected((string) $idTenant === (string) $id)>{{ $nama }}</option>
            @endforeach
        </select>
        <select name="status" aria-label="Filter status">
            <option value="">Semua status</option>
            @foreach (['tersedia', 'disewa', 'perawatan', 'nonaktif'] as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-green btn-sm">Cari</button>
    </form>

    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr><th>Unit</th><th>Plat</th><th>Mitra</th><th>Spesifikasi</th><th class="num">Harga / hari</th><th>Pajak</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($mobil as $m)
                    <tr class="{{ $m->status === 'nonaktif' ? 'is-muted' : '' }}">
                        <td>
                            <div class="unit-cell">
                                @if ($m->foto)
                                    <img class="thumb" src="{{ asset('storage/' . $m->foto) }}" alt="">
                                @else
                                    <span class="thumb-svg">@include('partials.car', ['m' => []])</span>
                                @endif
                                <div>
                                    <strong>{{ $m->merek }} {{ $m->model }}</strong>
                                    <span class="sub">{{ $m->tahun }} · {{ $m->kategori?->nama_kategori ?? '-' }}</span>
                                </div>
                            </div>
                        </td>
                        <td>{{ $m->plat_nomor }}</td>
                        <td>{{ $m->tenant?->nama_rental ?? '-' }}</td>
                        <td>{{ ucfirst($m->transmisi) }} · {{ ucfirst($m->bahan_bakar) }} · {{ $m->kapasitas_penumpang }} kursi{{ $m->cc ? ' · ' . number_format($m->cc, 0, ',', '.') . ' cc' : '' }}</td>
                        <td class="num">{{ \App\Support\Format::rupiah($m->harga_per_hari) }}</td>
                        <td>@include('mobil._pajak', ['tanggal' => $m->pajak_mobil])</td>
                        <td><x-status :s="$m->status" /></td>
                        <td><a class="btn btn-line btn-sm" href="{{ route('admin.mobil.show', $m->id_mobil) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-row">Tidak ada mobil yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $mobil->links('partials.pagination') }}
@endsection
