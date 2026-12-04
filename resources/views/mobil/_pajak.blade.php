{{-- Tanggal jatuh tempo pajak + penanda kalau sudah lewat / segera jatuh tempo (<= 30 hari). --}}
@if ($tanggal)
    @php
        $selisih = now()->startOfDay()->diffInDays($tanggal->copy()->startOfDay(), false);
    @endphp
    {{ \App\Support\Format::tanggal($tanggal) }}
    @if ($selisih < 0)
        <span class="status s-dibatalkan">Lewat</span>
    @elseif ($selisih <= 30)
        <span class="status s-menunggu">{{ $selisih }} hari lagi</span>
    @endif
@else
    -
@endif
