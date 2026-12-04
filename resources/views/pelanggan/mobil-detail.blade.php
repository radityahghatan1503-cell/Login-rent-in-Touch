@extends('layouts.app')

@section('title', $mobil->merek . ' ' . $mobil->model)

@section('content')
    @php
        $F = \App\Support\Format::class;
        $nama = $mobil->merek . ' ' . $mobil->model;
        $adaSopir = $supir->isNotEmpty();
        $total = $mobil->harga_per_hari * $lamaHari;
    @endphp

    <a class="back-link" href="{{ route('beranda', ['mulai' => $mulai, 'selesai' => $selesai]) }}">← Kembali ke pencarian</a>

    <div class="detail-grid">
        <div>
            <div class="hero-img">
                <span class="chip">{{ $mobil->tenant->nama_rental }}</span>
                @include('partials.car', ['m' => ['foto' => $mobil->foto, 'nama' => $nama]])
            </div>

            <h1>{{ $nama }}</h1>
            <p class="sub">{{ $mobil->kategori?->nama_kategori }} · {{ $mobil->tahun }}</p>

            <div class="card">
                <h2>Spesifikasi</h2>
                <dl class="dl">
                    <dt>Kategori</dt><dd>{{ $mobil->kategori?->nama_kategori ?? '-' }}</dd>
                    <dt>Tahun</dt><dd>{{ $mobil->tahun }}</dd>
                    <dt>Warna</dt><dd>{{ $mobil->warna ?: '-' }}</dd>
                    <dt>Transmisi</dt><dd>{{ ucfirst($mobil->transmisi) }}</dd>
                    <dt>Bahan bakar</dt><dd>{{ ucfirst($mobil->bahan_bakar) }}</dd>
                    <dt>Kapasitas</dt><dd>{{ $mobil->kapasitas_penumpang }} kursi</dd>
                </dl>
            </div>

            <div class="card">
                <h2>Layanan</h2>
                <p class="car-tags" style="min-height:0">
                    <span class="tag">Lepas kunci</span>
                    @if ($adaSopir) <span class="tag">Dengan sopir</span> @endif
                </p>
                @if ($adaSopir)
                    <div class="table-wrap" style="border:0">
                        <table class="tbl">
                            <thead><tr><th>Supir tersedia</th><th class="num">Tarif / hari</th></tr></thead>
                            <tbody>
                                @foreach ($supir as $s)
                                    <tr><td>{{ $s->nama_supir }}</td><td class="num">{{ $F::rupiah($s->tarif_per_hari) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p style="margin:0;color:var(--muted)">Mitra ini belum memiliki supir yang tersedia. Unit disewa lepas kunci.</p>
                @endif
            </div>

            <div class="card">
                <h2>Mitra rental</h2>
                <dl class="dl">
                    <dt>Nama</dt><dd>{{ $mobil->tenant->nama_rental }}</dd>
                    <dt>Alamat</dt><dd>{{ $mobil->tenant->alamat ?: '-' }}</dd>
                    <dt>Telepon</dt><dd>{{ $mobil->tenant->telepon ?: '-' }}</dd>
                </dl>
            </div>
        </div>

        <aside class="sticky">
            <div class="card">
                <p class="price-big">{{ $F::rupiah($mobil->harga_per_hari) }} <small>/ hari</small></p>

                <form method="GET" action="{{ route('mobil.detail', $mobil->id_mobil) }}" class="mini-form">
                    <div><label for="mulai">Mulai</label><input id="mulai" type="date" name="mulai" value="{{ $mulai }}" min="{{ now()->toDateString() }}"></div>
                    <div><label for="selesai">Selesai</label><input id="selesai" type="date" name="selesai" value="{{ $selesai }}" min="{{ $mulai }}"></div>
                    <button type="submit" class="btn btn-line btn-sm">Cek</button>
                </form>

                @if ($bentrok)
                    <div class="avail no" role="status">Sudah dipesan pada tanggal ini. Coba tanggal lain.</div>
                @else
                    <div class="avail ok" role="status">Tersedia pada tanggal ini</div>
                @endif

                <div class="sum-row"><span>{{ $F::rupiah($mobil->harga_per_hari) }} × {{ $lamaHari }} hari</span><span>{{ $F::rupiah($total) }}</span></div>
                @if ($adaSopir)
                    <div class="sum-row" id="row-sopir"><span id="row-sopir-label">Sopir (opsional)</span><span id="row-sopir-nilai">mulai {{ $F::rupiah($supir->first()->tarif_per_hari) }} / hari</span></div>
                @endif
                <div class="sum-row" id="row-antar" style="display:none"><span>Biaya antar</span><span id="row-antar-nilai"></span></div>
                <div class="sum-row total" id="ringkasan-total" data-mobil="{{ (int) $total }}" data-hari="{{ $lamaHari }}" data-antar="{{ (int) $mobil->tenant->biaya_antar }}">
                    <span id="total-label">Total sewa mobil</span><span id="total-nilai">{{ $F::rupiah($total) }}</span>
                </div>

                @if ($bentrok)
                    <button type="button" class="btn" style="margin-top:14px" disabled>Mobil tidak tersedia</button>
                @else
                    <form method="POST" action="{{ route('booking.store', $mobil->id_mobil) }}" enctype="multipart/form-data" class="booking-form" style="margin-top:16px">
                        @csrf
                        <h2>Ajukan pemesanan</h2>
                        <input type="hidden" name="tanggal_mulai" value="{{ $mulai }}">
                        <input type="hidden" name="tanggal_selesai" value="{{ $selesai }}">

                        <div class="field">
                            <label for="booking_nama">Nama lengkap sesuai identitas</label>
                            <input id="booking_nama" name="nama_lengkap" value="{{ old('nama_lengkap', auth()->user()->nama) }}" maxlength="100" required>
                            @error('nama_lengkap')<small class="error">{{ $message }}</small>@enderror
                        </div>
                        <div class="field">
                            <label for="booking_telepon">Nomor telepon</label>
                            <input id="booking_telepon" name="telepon" value="{{ old('telepon') }}" maxlength="20" required>
                            @error('telepon')<small class="error">{{ $message }}</small>@enderror
                        </div>
                        <div class="field">
                            <label for="booking_alamat">Alamat</label>
                            <textarea id="booking_alamat" name="alamat" rows="2">{{ old('alamat') }}</textarea>
                            @error('alamat')<small class="error">{{ $message }}</small>@enderror
                        </div>
                        <div class="field">
                            <label for="booking_supir">Pilihan layanan</label>
                            <select id="booking_supir" name="id_supir" data-sim-toggle>
                                <option value="">Lepas kunci</option>
                                @foreach ($supir as $s)
                                    <option value="{{ $s->id_supir }}" data-tarif="{{ (int) $s->tarif_per_hari }}" @selected(old('id_supir') == $s->id_supir)>
                                        Dengan sopir — {{ $s->nama_supir }} ({{ $F::rupiah($s->tarif_per_hari) }}/hari)
                                    </option>
                                @endforeach
                            </select>
                            @error('id_supir')<small class="error">{{ $message }}</small>@enderror
                        </div>
                        <div class="field">
                            <label for="booking_sim">Nomor SIM <span class="req-mark" data-sim-mark>{{ old('id_supir') ? '(opsional)' : '(wajib)' }}</span></label>
                            <input id="booking_sim" name="no_sim" value="{{ old('no_sim') }}" maxlength="30" @required(! old('id_supir'))>
                            <div class="hint" data-sim-hint>{{ old('id_supir') ? 'Boleh dikosongkan karena memakai sopir.' : 'Wajib diisi untuk sewa tanpa sopir (lepas kunci).' }}</div>
                            @error('no_sim')<small class="error">{{ $message }}</small>@enderror
                        </div>
                        <div class="field">
                            <label for="booking_ktp">Unggah KTP (JPG/PNG/PDF, maks. 5 MB)</label>
                            <input id="booking_ktp" type="file" name="foto_ktp" accept=".jpg,.jpeg,.png,.pdf" @required(! $punyaFotoKtp)>
                            @if ($punyaFotoKtp)<div class="hint">KTP Anda sudah tersimpan. Unggah lagi hanya jika ingin menggantinya.</div>@endif
                            @error('foto_ktp')<small class="error">{{ $message }}</small>@enderror
                        </div>
                        <div class="field">
                            <label for="booking_foto_sim">Unggah SIM (JPG/PNG/PDF, maks. 5 MB) <span class="req-mark" data-sim-mark>{{ old('id_supir') ? '(opsional)' : '(wajib)' }}</span></label>
                            <input id="booking_foto_sim" type="file" name="foto_sim" accept=".jpg,.jpeg,.png,.pdf" data-sim-file data-sim-saved="{{ $punyaFotoSim ? '1' : '0' }}" @required(! old('id_supir') && ! $punyaFotoSim)>
                            @if ($punyaFotoSim)<div class="hint">SIM Anda sudah tersimpan. Unggah lagi hanya jika ingin menggantinya.</div>@endif
                            @error('foto_sim')<small class="error">{{ $message }}</small>@enderror
                        </div>
                        <div class="field">
                            <label for="booking_metode">Metode pengambilan kendaraan</label>
                            <select id="booking_metode" name="metode_pengambilan" required>
                                <option value="ambil_di_rental" @selected(old('metode_pengambilan', 'ambil_di_rental') === 'ambil_di_rental')>Ambil di rental</option>
                                <option value="diantar" @selected(old('metode_pengambilan') === 'diantar')>
                                    Diantar ke alamat ({{ $mobil->tenant->biaya_antar > 0 ? $F::rupiah($mobil->tenant->biaya_antar) : 'gratis' }})
                                </option>
                            </select>
                            @error('metode_pengambilan')<small class="error">{{ $message }}</small>@enderror
                        </div>
                        <div class="field" id="wrap-ambil" @if (old('metode_pengambilan') === 'diantar') style="display:none" @endif>
                            <div class="hint">Ambil di: {{ $mobil->tenant->nama_rental }}, {{ $mobil->tenant->alamat ?: 'alamat rental belum diisi' }}</div>
                        </div>
                        <div class="field" id="wrap-antar" @if (old('metode_pengambilan') !== 'diantar') style="display:none" @endif>
                            <label for="booking_jemput">Alamat pengantaran <span class="req-mark">(wajib)</span></label>
                            <input id="booking_jemput" name="lokasi_jemput" value="{{ old('lokasi_jemput') }}" maxlength="255" @required(old('metode_pengambilan') === 'diantar')>
                            <div class="hint">Biaya antar {{ $mobil->tenant->biaya_antar > 0 ? $F::rupiah($mobil->tenant->biaya_antar) . ' (sekali per pesanan)' : 'gratis' }}.</div>
                            @error('lokasi_jemput')<small class="error">{{ $message }}</small>@enderror
                        </div>
                        <div class="field">
                            <label for="booking_kembali">Lokasi pengembalian</label>
                            <input id="booking_kembali" name="lokasi_kembali" value="{{ old('lokasi_kembali') }}" maxlength="255">
                            @error('lokasi_kembali')<small class="error">{{ $message }}</small>@enderror
                        </div>
                        <p class="hint">Dokumen identitas disimpan secara privat. Pengajuan akan berstatus menunggu konfirmasi mitra. Pembayaran dilakukan pada tahap berikutnya.</p>
                        <button type="submit" class="btn" style="width:100%">Kirim pengajuan booking</button>
                    </form>
                @endif
            </div>
        </aside>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var supir = document.getElementById('booking_supir');
    var metode = document.getElementById('booking_metode');
    if (!supir || !metode) return;

    var noSim = document.getElementById('booking_sim');
    var fotoSim = document.getElementById('booking_foto_sim');
    var marks = document.querySelectorAll('[data-sim-mark]');
    var hint = document.querySelector('[data-sim-hint]');
    var wrapAmbil = document.getElementById('wrap-ambil');
    var wrapAntar = document.getElementById('wrap-antar');
    var alamatAntar = document.getElementById('booking_jemput');
    var ringkasan = document.getElementById('ringkasan-total');
    var rupiah = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };

    // Dengan sopir: SIM opsional. Lepas kunci (tanpa sopir): SIM wajib.
    function aturSim() {
        var lepasKunci = supir.value === '';
        noSim.required = lepasKunci;
        fotoSim.required = lepasKunci && fotoSim.dataset.simSaved !== '1';
        marks.forEach(function (m) { m.textContent = lepasKunci ? '(wajib)' : '(opsional)'; });
        hint.textContent = lepasKunci
            ? 'Wajib diisi untuk sewa tanpa sopir (lepas kunci).'
            : 'Boleh dikosongkan karena memakai sopir.';
    }

    // Ambil di rental: tanpa alamat antar & tanpa biaya. Diantar: alamat wajib + biaya antar tetap.
    function aturPengambilan() {
        var diantar = metode.value === 'diantar';
        wrapAntar.style.display = diantar ? '' : 'none';
        wrapAmbil.style.display = diantar ? 'none' : '';
        alamatAntar.required = diantar;
    }

    // Perkiraan total: mobil + sopir (per hari) + biaya antar (sekali).
    function hitungTotal() {
        var hari = Number(ringkasan.dataset.hari);
        var total = Number(ringkasan.dataset.mobil);
        var opt = supir.options[supir.selectedIndex];
        var tarif = opt && opt.dataset.tarif ? Number(opt.dataset.tarif) : 0;
        var diantar = metode.value === 'diantar';
        var antar = diantar ? Number(ringkasan.dataset.antar) : 0;

        var rowSopir = document.getElementById('row-sopir');
        if (rowSopir && tarif > 0) {
            document.getElementById('row-sopir-label').textContent = 'Sopir × ' + hari + ' hari';
            document.getElementById('row-sopir-nilai').textContent = rupiah(tarif * hari);
        } else if (rowSopir) {
            document.getElementById('row-sopir-label').textContent = 'Sopir (opsional)';
            document.getElementById('row-sopir-nilai').textContent = rowSopir.dataset.awal;
        }

        document.getElementById('row-antar').style.display = diantar ? '' : 'none';
        document.getElementById('row-antar-nilai').textContent = antar > 0 ? rupiah(antar) : 'Gratis';

        var adaTambahan = tarif > 0 || diantar;
        document.getElementById('total-label').textContent = adaTambahan ? 'Perkiraan total' : 'Total sewa mobil';
        document.getElementById('total-nilai').textContent = rupiah(total + tarif * hari + antar);
    }

    var rowSopir = document.getElementById('row-sopir');
    if (rowSopir) rowSopir.dataset.awal = document.getElementById('row-sopir-nilai').textContent;

    supir.addEventListener('change', function () { aturSim(); hitungTotal(); });
    metode.addEventListener('change', function () { aturPengambilan(); hitungTotal(); });
    aturSim();
    aturPengambilan();
    hitungTotal();
})();
</script>
@endpush
