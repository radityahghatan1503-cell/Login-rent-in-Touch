<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class PembayaranController extends Controller
{
    private function konfigurasiMidtrans()
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = false;
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

   private function milikSaya()
    {
        /** @var User|null $user */
        $user = auth()->user();

        abort_unless(
            $user && $user->role === 'pelanggan',
            403
        );

        return Pemesanan::query()
            ->whereHas('pelanggan', function ($query) use ($user) {
                $query->where('id_user', $user->id_user);
            });
    }

    private function ringkasan($p)
    {
        $dibayar = $p->pembayaran()
            ->where('id_tenant', $p->id_tenant)
            ->where('status', 'lunas')
            ->whereIn('jenis', ['dp', 'pelunasan'])
            ->sum('jumlah');

        $sisa = max(0, round($p->total_biaya - $dibayar, 2));

        $dpPersen = (int) ($p->mobil->dp_persen ?? 0);

        $nominalDP = round(
            $p->total_biaya * $dpPersen / 100
        );

        $bolehDP = $p->status === 'dikonfirmasi'
            && $dpPersen > 0
            && $dpPersen < 100
            && $dibayar == 0
            && $nominalDP > 0
            && $nominalDP < $sisa;

        $pending = $p->pembayaran()
            ->where('id_tenant', $p->id_tenant)
            ->where('status', 'menunggu')
            ->latest('id_pembayaran')
            ->first();

        return compact(
            'dibayar',
            'sisa',
            'dpPersen',
            'nominalDP',
            'bolehDP',
            'pending'
        );
    }

    public function create($id)
    {
        $p = $this->milikSaya()
            ->with(['mobil', 'tenant', 'pembayaran'])
            ->findOrFail($id);

        $data = $this->ringkasan($p);

        if (!in_array($p->status, ['dikonfirmasi', 'berjalan'])
            && !$data['pending']) {
            return back()->with(
                'error',
                'Pesanan belum dapat dibayar.'
            );
        }

        return view(
            'pembayaran.create',
            array_merge(['p' => $p], $data)
        );
    }

    public function store(Request $request, $id)
    {
        $request->validate([
            'jenis' => 'required|in:dp,pelunasan',
        ]);

        $this->konfigurasiMidtrans();

        try {
            DB::transaction(function () use ($request, $id) {

                $p = $this->milikSaya()
                    ->lockForUpdate()
                    ->findOrFail($id);

                $p->load(['mobil', 'pelanggan']);

                if (!in_array($p->status, ['dikonfirmasi', 'berjalan'])) {
                    throw ValidationException::withMessages([
                        'jenis' => 'Pesanan belum dapat dibayar.',
                    ]);
                }

                $data = $this->ringkasan($p);

                if ($data['pending']) {
                    throw ValidationException::withMessages([
                        'jenis' => 'Selesaikan pembayaran sebelumnya.',
                    ]);
                }

                if ($data['sisa'] <= 0) {
                    throw ValidationException::withMessages([
                        'jenis' => 'Pesanan sudah lunas.',
                    ]);
                }

                if ($request->jenis === 'dp') {

                    if (!$data['bolehDP']) {
                        throw ValidationException::withMessages([
                            'jenis' => 'DP tidak tersedia.',
                        ]);
                    }

                    $jumlah = $data['nominalDP'];

                } else {

                    $jumlah = $data['sisa'];

                }

                if ($jumlah != floor($jumlah)) {
                    throw ValidationException::withMessages([
                        'jenis' => 'Nominal harus dalam rupiah bulat.',
                    ]);
                }

                $jumlah = (int) $jumlah;

                $orderId = 'RIT-' . Str::uuid();

                $params = [
                    'transaction_details' => [
                        'order_id' => $orderId,
                        'gross_amount' => $jumlah,
                    ],

                    'customer_details' => [
                        'first_name' => $p->pelanggan->nama_lengkap,
                        'email' => auth()->user()->email,
                    ],

                    'enabled_payments' => [
                        'gopay',
                        'qris',
                        'bca_va',
                        'bni_va',
                        'bri_va',
                    ],
                ];

                $snapToken = Snap::getSnapToken($params);

                Pembayaran::create([
                    'id_tenant' => $p->id_tenant,
                    'id_pemesanan' => $p->id_pemesanan,
                    'jenis' => $request->jenis,
                    'metode' => 'transfer',
                    'jumlah' => $jumlah,
                    'tanggal_bayar' => now(),
                    'status' => 'menunggu',
                    'gateway_order_id' => $orderId,
                    'snap_token' => $snapToken,
                    'transaction_status' => 'created',
                ]);

            });

        } catch (ValidationException $e) {

            throw $e;

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {

            throw $e;

        } catch (\Throwable $e) {

            return back()->with(
                'error',
                'Gagal membuat transaksi Midtrans.'
            );
        }

        return redirect()
            ->route('pembayaran.create', $id)
            ->with('success', 'Transaksi berhasil dibuat.');
    }

    public function checkStatus($id, $paymentId)
    {
        $this->konfigurasiMidtrans();

        return DB::transaction(function () use ($id, $paymentId) {

            $p = $this->milikSaya()
                ->lockForUpdate()
                ->findOrFail($id);

            $bayar = $p->pembayaran()
                ->where('id_tenant', $p->id_tenant)
                ->whereNotNull('gateway_order_id')
                ->lockForUpdate()
                ->findOrFail($paymentId);

            if ($bayar->status !== 'menunggu') {
                return response()->json([
                    'status' => $bayar->status,
                    'message' => 'Transaksi sudah diproses.',
                ]);
            }

            try {

                /** @var object $result */
                $result = Transaction::status(
                    $bayar->gateway_order_id
                );

            } catch (\Throwable $e) {

                return response()->json([
                    'status' => 'menunggu',
                    'message' => 'Status belum tersedia atau API tidak dapat diakses.',
                ], 503);
            }

            if (
                ($result->order_id ?? null) !== $bayar->gateway_order_id
                || !isset($result->gross_amount)
                || round((float) $result->gross_amount, 2)
                    !== round((float) $bayar->jumlah, 2)
            ) {
                return response()->json([
                    'message' => 'Data transaksi tidak sesuai.',
                ], 409);
            }

            $transactionStatus = $result->transaction_status;

            $paymentType = $result->payment_type ?? null;

            $bayar->transaction_status = $transactionStatus;

            $bayar->transaction_id =
                $result->transaction_id ?? null;

            $bayar->payment_type = $paymentType;

            if (in_array($paymentType, ['qris', 'gopay'])) {

                $bayar->metode = 'e-wallet';

            } elseif ($paymentType === 'bank_transfer') {

                $bayar->metode = 'transfer';

            }

            if ($transactionStatus === 'settlement') {

                $bayar->status = 'lunas';
                $bayar->paid_at = now();
                $bayar->tanggal_bayar = now();

            } elseif (in_array(
                $transactionStatus,
                ['expire', 'cancel', 'deny', 'failure']
            )) {

                $bayar->status = 'gagal';

            }

            $bayar->save();

            return response()->json([
                'status' => $bayar->status,
                'transaction_status' => $transactionStatus,
                'message' => 'Status pembayaran diperbarui.',
            ]);

        });
    }
}
