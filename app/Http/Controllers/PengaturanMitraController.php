<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MilikTenant;
use App\Models\Tenant;
use App\Support\Validasi;
use Illuminate\Http\Request;

/** Pengaturan layanan milik mitra (saat ini: biaya antar tetap). */
class PengaturanMitraController extends Controller
{
    use MilikTenant;

    public function edit()
    {
        $tenant = Tenant::findOrFail($this->idTenant());

        return view('mitra.pengaturan.edit', compact('tenant'));
    }

    public function update(Request $request)
    {
        $tenant = Tenant::findOrFail($this->idTenant());

        $data = $request->validate([
            'biaya_antar' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ], Validasi::pesan(), ['biaya_antar' => 'biaya antar']);

        $tenant->update(['biaya_antar' => $data['biaya_antar']]);

        return redirect()->route('mitra.pengaturan.edit')->with('success', 'Pengaturan layanan disimpan.');
    }
}
