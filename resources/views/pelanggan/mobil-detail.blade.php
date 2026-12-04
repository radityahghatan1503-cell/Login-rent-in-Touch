@extends('layouts.app')

@section('title', $mobil->merek . ' ' . $mobil->model)

@section('content')
    <style>
        /* Form modernization */
        .booking-form {
            margin-top: 24px;
            border-top: 1px solid var(--line);
            padding-top: 24px;
        }
        
        .booking-form h2 {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--ink);
        }
        
        .booking-form .field {
            margin-bottom: 20px;
        }
        
        .booking-form label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: none;
            letter-spacing: normal;
            color: var(--muted);
            margin-bottom: 8px;
        }
        
        .booking-form input:not([type="file"]), 
        .booking-form textarea, 
        .booking-form select {
            width: 100%;
            padding: 10px 14px;
            font-size: 0.95rem;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            background-color: #fff;
            color: var(--ink);
            transition: all 0.2s ease;
        }
        
        .booking-form input:focus, 
        .booking-form textarea:focus, 
        .booking-form select:focus {
            outline: none;
            border-color: var(--green-800);
            box-shadow: 0 0 0 3px rgba(29, 90, 74, 0.15);
        }

        /* File Upload Custom Style */
        .file-upload-wrapper {
            position: relative;
            width: 100%;
            min-height: 100px;
        }

        .file-input {
            position: absolute;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
            z-index: 10;
        }

        .file-upload-design {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            border: 2px dashed #D1D5DB;
            border-radius: 8px;
            background-color: #F9FAFB;
            transition: all 0.2s ease;
            text-align: center;
        }

        .file-input:hover + .file-upload-design {
            border-color: var(--green-800);
            background-color: #F3F4F6;
        }

        .file-upload-design .icon {
            font-size: 24px;
            margin-bottom: 8px;
            display: block;
        }

        .file-upload-design p {
            margin: 0;
            font-size: 0.85rem;
            color: #6B7280;
        }

        .file-upload-design .file-name {
            margin-top: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--green-800);
            display: none;
            word-break: break-all;
        }

        .booking-form .hint {
            font-size: 0.8rem;
            color: #6B7280;
            line-height: 1.5;
            margin: 20px 0;
            background: #F3F4F6;
            padding: 12px;
            border-radius: 8px;
            border-left: 4px solid var(--orange);
        }

        .booking-form .btn {
            margin-top: 8px;
            padding: 14px;
            border-radius: 8px;
            font-weight: 700;
        }
    </style>
    @php
        $F = \App\Support\Format::class;
        $nama = $mobil->merek . ' ' . $mobil->model;
        $adaSopir = $supir->isNotEmpty();
        $total = $mobil->harga_per_hari * $lamaHari;
        $dp = $mobil->nominalDp($total);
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
                <div class="sum-row total"><span>Total sewa mobil</span><span>{{ $F::rupiah($total) }}</span></div>
                @if ($dp !== null)
                    <div class="sum-row"><span>DP ({{ $mobil->dp_persen }}%)</span><span>{{ $F::rupiah($dp) }}</span></div>
                @endif

                @if ($bentrok)
                    <button type="button" class="btn" style="margin-top:14px" disabled>Mobil tidak tersedia</button>
                @else
                    <form method="POST" action="{{ route('booking.store', $mobil->id_mobil) }}" enctype="multipart/form-data" class="booking-form">
                        @csrf
                        <h2>Ajukan pemesanan</h2>
                        <input type="hidden" name="tanggal_mulai" value="{{ $mulai }}">
                        <input type="hidden" name="tanggal_selesai" value="{{ $selesai }}">

                        <div class="field">
                            <label for="booking_nama">Nama Lengkap Sesuai Identitas</label>
                            <input id="booking_nama" name="nama_lengkap" value="{{ old('nama_lengkap', auth()->user()->nama) }}" maxlength="100" placeholder="Contoh: Budi Santoso" required>
                            @error('nama_lengkap')<small class="error">{{ $message }}</small>@enderror
                        </div>

                        <div class="field">
<<<<<<< HEAD
                            <label for="booking_telepon">Nomor telepon</label>
                            <input id="booking_telepon" name="telepon" value="{{ old('telepon') }}" maxlength="20" required>
=======
                            <label for="booking_nik">NIK (16 digit)</label>
                            <input id="booking_nik" name="nik" value="{{ old('nik') }}" inputmode="numeric" maxlength="16" minlength="16" placeholder="Masukkan 16 digit NIK" required>
                            @error('nik')<small class="error">{{ $message }}</small>@enderror
                        </div>

                        <div class="field">
                            <label for="booking_telepon">Nomor Telepon</label>
                            <input id="booking_telepon" name="telepon" value="{{ old('telepon') }}" maxlength="20" placeholder="Contoh: 081234567890" required>
>>>>>>> origin/fitur/mobil-service-dp
                            @error('telepon')<small class="error">{{ $message }}</small>@enderror
                        </div>

                        <div class="field">
                            <label for="booking_alamat">Alamat Lengkap</label>
                            <textarea id="booking_alamat" name="alamat" rows="3" placeholder="Masukkan alamat lengkap domisili saat ini">{{ old('alamat') }}</textarea>
                            @error('alamat')<small class="error">{{ $message }}</small>@enderror
                        </div>

                        <div class="field">
<<<<<<< HEAD
                            <label for="booking_supir">Pilihan layanan</label>
                            <select id="booking_supir" name="id_supir" data-sim-toggle>
                                <option value="">Lepas kunci</option>
                                @foreach ($supir as $s)
                                    <option value="{{ $s->id_supir }}" data-tarif="{{ (int) $s->tarif_per_hari }}" @selected(old('id_supir') == $s->id_supir)>
                                        Dengan sopir — {{ $s->nama_supir }} ({{ $F::rupiah($s->tarif_per_hari) }}/hari)
=======
                            <label for="booking_sim">Nomor SIM</label>
                            <input id="booking_sim" name="no_sim" value="{{ old('no_sim') }}" maxlength="30" placeholder="Masukkan nomor SIM aktif" required>
                            @error('no_sim')<small class="error">{{ $message }}</small>@enderror
                        </div>

                        <div class="field">
                            <label>Unggah KTP</label>
                            <div class="file-upload-wrapper">
                                <input id="booking_ktp" type="file" name="foto_ktp" accept=".jpg,.jpeg,.png,.pdf" class="file-input" required>
                                <div class="file-upload-design">
                                    <span class="icon">🪪</span>
                                    <p>Tarik file KTP ke sini atau klik untuk mengunggah</p>
                                    <span class="file-name"></span>
                                </div>
                            </div>
                            <small class="hint" style="background:none;padding:0;border:0;margin-top:4px">Format: JPG, PNG, PDF (Maks. 5MB)</small>
                            @error('foto_ktp')<small class="error">{{ $message }}</small>@enderror
                        </div>

                        <div class="field">
                            <label>Unggah SIM</label>
                            <div class="file-upload-wrapper">
                                <input id="booking_foto_sim" type="file" name="foto_sim" accept=".jpg,.jpeg,.png,.pdf" class="file-input" required>
                                <div class="file-upload-design">
                                    <span class="icon">🪪</span>
                                    <p>Tarik file SIM ke sini atau klik untuk mengunggah</p>
                                    <span class="file-name"></span>
                                </div>
                            </div>
                            <small class="hint" style="background:none;padding:0;border:0;margin-top:4px">Format: JPG, PNG, PDF (Maks. 5MB)</small>
                            @error('foto_sim')<small class="error">{{ $message }}</small>@enderror
                        </div>

                        <div class="field">
                            <label for="booking_supir">Pilihan Layanan</label>
                            <select id="booking_supir" name="id_supir">
                                <option value="">Lepas Kunci (Tanpa Sopir)</option>
                                @foreach ($supir as $s)
                                    <option value="{{ $s->id_supir }}" @selected(old('id_supir') == $s->id_supir)>
                                        Dengan Sopir — {{ $s->nama_supir }} ({{ $F::rupiah($s->tarif_per_hari) }}/hari)
>>>>>>> origin/fitur/mobil-service-dp
                                    </option>
                                @endforeach
                            </select>
                            @error('id_supir')<small class="error">{{ $message }}</small>@enderror
                        </div>

                        <div class="field">
<<<<<<< HEAD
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
=======
                            <label for="booking_jemput">Lokasi Penjemputan</label>
                            <input id="booking_jemput" name="lokasi_jemput" value="{{ old('lokasi_jemput') }}" maxlength="255" placeholder="Alamat atau nama tempat penjemputan">
>>>>>>> origin/fitur/mobil-service-dp
                            @error('lokasi_jemput')<small class="error">{{ $message }}</small>@enderror
                        </div>

                        <div class="field">
                            <label for="booking_kembali">Lokasi Pengembalian</label>
                            <input id="booking_kembali" name="lokasi_kembali" value="{{ old('lokasi_kembali') }}" maxlength="255" placeholder="Alamat atau nama tempat pengembalian">
                            @error('lokasi_kembali')<small class="error">{{ $message }}</small>@enderror
                        </div>

                        <div class="hint">
                            <strong>Informasi:</strong> Dokumen identitas Anda disimpan secara privat. Pengajuan akan berstatus menunggu konfirmasi mitra. Pembayaran dilakukan pada tahap berikutnya.
                        </div>

                        <button type="submit" class="btn" style="width:100%">Kirim Pengajuan Booking</button>
                    </form>
                @endif
            </div>
        </aside>
    </div>
    <script>
        document.querySelectorAll('.file-input').forEach(input => {
            input.addEventListener('change', e => {
                const fileName = e.target.files[0]?.name;
                const design = e.target.nextElementSibling;
                const nameDisplay = design.querySelector('.file-name');
                const textDisplay = design.querySelector('p');
                if (fileName) {
                    nameDisplay.textContent = fileName;
                    nameDisplay.style.display = 'block';
                    textDisplay.style.display = 'none';
                    design.style.borderColor = 'var(--green-800)';
                    design.style.backgroundColor = '#f0fdf4';
                }
            });
        });
    </script>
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
