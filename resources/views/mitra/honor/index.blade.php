@extends('layouts.app')

@section('title', 'Honor & Gaji')

@section('content')
    <div class="page-head">
        <div>
            <h1>Honor &amp; gaji</h1>
            <p>Catatan honor staff dan gaji supir per bulan.</p>
        </div>
        <a class="btn btn-inline" href="{{ route('mitra.honor.create') }}">+ Catat honor/gaji</a>
    </div>

    <form method="GET" action="{{ route('mitra.honor.index') }}" class="toolbar">
        <select name="bulan" aria-label="Filter bulan">
            <option value="0" @selected(! $bulan)>Semua bulan</option>
            @foreach (\App\Support\Format::daftarBulan() as $no => $nama)
                <option value="{{ $no }}" @selected($bulan === $no)>{{ $nama }}</option>
            @endforeach
        </select>
        <input type="number" name="tahun" value="{{ $tahun }}" min="2000" max="2100" aria-label="Tahun" style="width:100px">
        <select name="jenis" aria-label="Filter jenis">
            <option value="">Honor &amp; gaji</option>
            <option value="honor" @selected($jenis === 'honor')>Honor</option>
            <option value="gaji" @selected($jenis === 'gaji')>Gaji</option>
        </select>
        <select name="status" aria-label="Filter status">
            <option value="">Semua status</option>
            <option value="belum_dibayar" @selected($status === 'belum_dibayar')>Belum dibayar</option>
            <option value="dibayar" @selected($status === 'dibayar')>Dibayar</option>
        </select>
        <button type="submit" class="btn btn-green btn-sm">Tampilkan</button>
    </form>

    <div class="stats">
        <div class="stat"><div class="n">{{ \App\Support\Format::rupiah($ringkasan['total']) }}</div><div class="l">Total {{ $bulan ? \App\Support\Format::bulan($bulan) . ' ' : '' }}{{ $tahun }}</div></div>
        <div class="stat"><div class="n">{{ \App\Support\Format::rupiah($ringkasan['dibayar']) }}</div><div class="l">Sudah dibayar</div></div>
        <div class="stat"><div class="n">{{ \App\Support\Format::rupiah($ringkasan['belum']) }}</div><div class="l">Belum dibayar</div></div>
    </div>

    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Penerima</th><th>Jenis</th><th>Periode</th>
                    <th class="num">Pokok</th><th class="num">Tunjangan</th><th class="num">Potongan</th><th class="num">Total</th>
                    <th>Status</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($honor as $h)
                    <tr>
                        <td>
                            <strong>{{ $h->nama_penerima }}</strong>
                            <span class="sub">{{ $h->jenis_penerima === 'staff' ? 'Staff' : 'Supir' }}@if ($h->catatan) · {{ \Illuminate\Support\Str::limit($h->catatan, 40) }}@endif</span>
                        </td>
                        <td>{{ $h->jenis === 'honor' ? 'Honor' : 'Gaji' }}</td>
                        <td>{{ \App\Support\Format::bulan($h->periode_bulan) }} {{ $h->periode_tahun }}</td>
                        <td class="num">{{ \App\Support\Format::rupiah($h->gaji_pokok) }}</td>
                        <td class="num">{{ \App\Support\Format::rupiah($h->tunjangan) }}</td>
                        <td class="num">{{ \App\Support\Format::rupiah($h->potongan) }}</td>
                        <td class="num"><strong>{{ \App\Support\Format::rupiah($h->total) }}</strong></td>
                        <td>
                            @if ($h->sudahDibayar())
                                <span class="status s-lunas">Dibayar</span>
                                <span class="sub">{{ \App\Support\Format::tanggal($h->tanggal_bayar) }}</span>
                            @else
                                <span class="status s-menunggu">Belum dibayar</span>
                            @endif
                        </td>
                        <td>
                            <div class="actions">
                                @unless ($h->sudahDibayar())
                                    <form method="POST" action="{{ route('mitra.honor.bayar', $h->id_honor) }}"
                                          onsubmit="return confirm('Tandai honor/gaji {{ e($h->nama_penerima) }} sudah dibayar?')">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-green btn-sm">Tandai dibayar</button>
                                    </form>
                                @endunless
                                <a class="btn btn-line btn-sm" href="{{ route('mitra.honor.edit', $h->id_honor) }}">Ubah</a>
                                <form method="POST" action="{{ route('mitra.honor.destroy', $h->id_honor) }}"
                                      onsubmit="return confirm('Hapus catatan honor/gaji {{ e($h->nama_penerima) }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-row">Belum ada catatan honor/gaji untuk periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
