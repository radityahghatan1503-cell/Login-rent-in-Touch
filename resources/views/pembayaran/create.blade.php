@extends('layouts.app')

@section('title', 'Pembayaran Pesanan')

@section('content')

<a class="back-link"
   href="{{ route('pesanan.show', $p->kode_pemesanan) }}">
    ← Kembali ke detail pesanan
</a>

<div class="page-head">
    <div>
        <h1>Pembayaran Pesanan</h1>
        <p>{{ $p->kode_pemesanan }}</p>
    </div>

    <x-status :s="$p->status" />
</div>

@if ($errors->any())
    <div class="alert alert-error">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

<div class="card" style="padding:24px">

    <h2>Ringkasan Pesanan</h2>

    <p>
        <strong>Mobil:</strong>
        {{ $p->mobil->merek }}
        {{ $p->mobil->model }}
    </p>

    <p>
        <strong>Mitra:</strong>
        {{ $p->tenant->nama_rental }}
    </p>

    <p>
        <strong>Lama sewa:</strong>
        {{ $p->lama_sewa_hari }} hari
    </p>

    <hr style="margin:20px 0">

    <div class="sum-row">
        <span>Total biaya sewa</span>
        <strong>
            Rp {{ number_format($p->total_biaya, 0, ',', '.') }}
        </strong>
    </div>

    <div class="sum-row">
        <span>Sudah dibayar</span>
        <strong>
            Rp {{ number_format($dibayar, 0, ',', '.') }}
        </strong>
    </div>

    <div class="sum-row total">
        <span>Sisa tagihan</span>
        <strong>
            Rp {{ number_format($sisa, 0, ',', '.') }}
        </strong>
    </div>

</div>

<div class="card" style="padding:24px;margin-top:20px">

    @if ($pending)

        <h2>Menunggu Pembayaran</h2>

        <p>
            ID Transaksi:
            {{ $pending->gateway_order_id }}
        </p>

        <p>
            Jenis pembayaran:
            {{ strtoupper($pending->jenis) }}
        </p>

        <h2>
            Rp {{ number_format($pending->jumlah, 0, ',', '.') }}
        </h2>

        <p>
            Selesaikan transaksi atau cek status pembayaran
            apabila kamu sudah melakukan pembayaran.
        </p>

        @if ($pending->snap_token)
            <button type="button"
                    id="pay-button"
                    class="btn btn-primary">
                Lanjutkan Pembayaran
            </button>
        @endif

        <button type="button"
                id="check-button"
                class="btn btn-ghost"
                data-snap-token="{{ $pending->snap_token ?? '' }}"
                data-status-url="{{ route('pembayaran.status', ['id' => $p->id_pemesanan, 'paymentId' => $pending->id_pembayaran]) }}"
                data-csrf-token="{{ csrf_token() }}">
            Cek Status Pembayaran
        </button>

        <p id="payment-message"
           style="margin-top:15px"
           aria-live="polite"></p>

    @elseif ($sisa <= 0)

        <div class="alert alert-ok">
            Seluruh tagihan pesanan telah lunas.
        </div>

        <a href="{{ route('pesanan.show', $p->kode_pemesanan) }}"
           class="btn btn-primary">
            Kembali ke Pesanan
        </a>

    @else

        <h2>Pilih Jenis Pembayaran</h2>

        <form method="POST"
              action="{{ route('pembayaran.store', $p->id_pemesanan) }}">

            @csrf

            <div style="margin:20px 0">

                @if ($bolehDP)

                    <label style="display:block;margin-bottom:15px">

                        <input type="radio"
                               name="jenis"
                               value="dp"
                               checked>

                        Bayar DP ({{ $dpPersen }}%)

                        <strong>
                            Rp {{ number_format($nominalDP, 0, ',', '.') }}
                        </strong>

                    </label>

                @endif

                <label style="display:block;margin-bottom:15px">

                    <input type="radio"
                           name="jenis"
                           value="pelunasan"
                           {{ !$bolehDP ? 'checked' : '' }}>

                    Bayar penuh / pelunasan

                    <strong>
                        Rp {{ number_format($sisa, 0, ',', '.') }}
                    </strong>

                </label>

            </div>

            <hr>

            <h3>Metode Pembayaran</h3>

            <p>
                QRIS dan Virtual Account tersedia melalui Midtrans.
            </p>

            <p>
                <small>
                    Mode Sandbox — tidak menggunakan uang sungguhan.
                </small>
            </p>

            <button type="submit"
                    class="btn btn-primary">
                Bayar Sekarang
            </button>

        </form>

    @endif

</div>

@endsection

@if ($pending && $pending->gateway_order_id)

@push('scripts')

<script
    src="https://app.sandbox.midtrans.com/snap/snap.js"
    data-client-key="{{ config('midtrans.client_key') }}">
</script>

<script>

    const message = document.getElementById('payment-message');

    const payButton = document.getElementById('pay-button');

    const checkButton = document.getElementById('check-button');

    const snapToken = checkButton.dataset.snapToken || '';

    const statusUrl = checkButton.dataset.statusUrl || '';

    const csrfToken = checkButton.dataset.csrfToken || '';

    let checking = false;

    async function checkStatus() {

        if (checking) return;

        checking = true;
        checkButton.disabled = true;

        message.textContent = 'Memeriksa status pembayaran...';

        try {

            const response = await fetch(statusUrl, {

                method: 'POST',

                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }

            });

            const data = await response.json();

            if (!response.ok) {

                message.textContent = data.message
                    || 'Status belum dapat diperiksa.';

                return;

            }

            if (data.status === 'lunas') {

                message.textContent = 'Pembayaran berhasil!';

                window.location.reload();

            } else if (data.status === 'gagal') {

                message.textContent = 'Transaksi gagal atau kedaluwarsa.';

                window.location.reload();

            } else {

                message.textContent = 'Pembayaran masih menunggu.';

            }

        } catch (error) {

            message.textContent =
                'Gagal memeriksa status. Silakan coba kembali.';

        } finally {

            checking = false;
            checkButton.disabled = false;

        }

    }

    checkButton.addEventListener('click', checkStatus);

    if (payButton && snapToken) {

        payButton.addEventListener('click', function () {

            if (!window.snap) {

                message.textContent =
                    'Midtrans belum berhasil dimuat. Periksa koneksi internet.';

                return;

            }

            window.snap.pay(snapToken, {

                onSuccess: function (result) {
                    checkStatus();
                },

                onPending: function (result) {
                    checkStatus();
                },

                onError: function (result) {

                    message.textContent =
                        'Pembayaran belum berhasil.';

                    checkStatus();

                },

                onClose: function () {

                    message.textContent =
                        'Halaman pembayaran ditutup.';

                    checkStatus();

                }

            });

        });

    }

</script>

@endpush

@endif
