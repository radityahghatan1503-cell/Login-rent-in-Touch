@extends('layouts.app')

@section('title', 'Pesanan ' . $p->kode_pemesanan)

@php
    $label = ['dikonfirmasi' => 'Terima pesanan', 'berjalan' => 'Mulai sewa (serah terima unit)', 'selesai' => 'Selesaikan sewa', 'dibatalkan' => $p->status === 'menunggu' ? 'Tolak pengajuan' : 'Batalkan pesanan'];
@endphp

@section('content')
    <a class="back-link" href="{{ route('mitra.pemesanan.index') }}">← Kembali ke daftar pemesanan</a>

    <div class="page-head">
        <div>
            <h1>{{ $p->kode_pemesanan }}</h1>
            <p>Dipesan {{ \App\Support\Format::tanggal($p->tanggal_pesan, true) }}</p>
        </div>
        <x-status :s="$p->status" />
    </div>

    @if ($alur)
        <div class="card">
            <h2>Ubah status</h2>
            <div class="actions">
                @foreach ($alur as $next)
                    <form method="POST" action="{{ route('mitra.pemesanan.status', $p->id_pemesanan) }}"
                          @if ($next === 'dibatalkan') onsubmit="return confirm('Batalkan pesanan ini?')" @endif>
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="{{ $next }}">
                        @if ($next === 'selesai')
                            <div class="field">
                                <label for="kondisi_mobil">Kondisi mobil saat dikembalikan</label>
                                <select id="kondisi_mobil" name="kondisi_mobil" required>
                                    <option value="">Pilih kondisi…</option>
                                    @foreach (\App\Models\Pengembalian::KONDISI as $nilai => $nama)
                                        <option value="{{ $nilai }}" @selected(old('kondisi_mobil') === $nilai)>{{ $nama }}</option>
                                    @endforeach
                                </select>
                                @error('kondisi_mobil')<small class="error">{{ $message }}</small>@enderror
                            </div>
                            <div class="field">
                                <label for="catatan_kondisi">Catatan kondisi (opsional)</label>
                                <textarea id="catatan_kondisi" name="catatan_kondisi" rows="2" maxlength="2000" placeholder="Mis. lecet di bumper belakang">{{ old('catatan_kondisi') }}</textarea>
                                @error('catatan_kondisi')<small class="error">{{ $message }}</small>@enderror
                            </div>
                        @endif
                        @if ($next === 'dibatalkan')
                            <label for="alasan_penolakan">Alasan penolakan/pembatalan</label>
                            <textarea id="alasan_penolakan" name="alasan_penolakan" rows="2" maxlength="2000" required>{{ old('alasan_penolakan') }}</textarea>
                            @error('alasan_penolakan')<small class="error">{{ $message }}</small>@enderror
                        @endif
                        <button type="submit" class="btn btn-sm {{ $next === 'dibatalkan' ? 'btn-danger' : 'btn-green' }}">{{ $label[$next] }}</button>
                    </form>
                @endforeach
            </div>
        </div>
    @endif

    @include('pesanan._detail', ['p' => $p, 'mitra' => true])
@endsection
