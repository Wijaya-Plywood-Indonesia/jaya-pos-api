<?php

namespace App\Http\Controllers;

use App\Mail\PermintaanDataDiterima;
use App\Mail\PermintaanDataMasuk;
use App\Models\DataRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Formulir publik permintaan hak data (hapus, salinan, perbaikan). Masuk ke menu Permintaan Data di panel.
class PermintaanDataController extends Controller
{
    public function show(): View
    {
        return view('data-request');
    }

    public function store(Request $request): RedirectResponse
    {
        // Jebakan bot: kolom tersembunyi terisi. Pura-pura berhasil supaya bot tidak mencoba lagi.
        if ($request->filled('website')) {
            return redirect()->route('permintaan-data')->with('ok', true);
        }

        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120'],
            'type' => ['required', Rule::in(array_keys(DataRequest::JENIS))],
            'cafe_name' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'confirm' => ['accepted'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar, contoh: nama@email.com.',
            'type.required' => 'Pilih jenis permintaan.',
            'type.in' => 'Jenis permintaan tidak dikenal.',
            'confirm.accepted' => 'Centang pernyataan di atas untuk melanjutkan.',
            'max' => 'Isian terlalu panjang.',
        ]);

        // Satu permintaan per email per jam, supaya formulir tidak dipakai untuk membanjiri email orang lain
        if (! Cache::add('data-request:' . sha1($data['email']), 1, 3600)) {
            return back()->withInput()->withErrors([
                'email' => 'Permintaan dari email ini baru saja kami terima. Tunggu konfirmasi dari kami, atau coba lagi dalam satu jam.',
            ]);
        }

        // Bila email pemohon sama dengan akun cafe, hubungkan otomatis. Identitas tetap harus diverifikasi manual.
        $akun = User::where('email', $data['email'])->whereNotNull('cafe_id')->with('cafe:id,name,slug')->first();
        $cafe = $akun?->cafe;

        $catatan = trim(($cafe ? '' : ($data['cafe_name'] ? "Cafe disebut pemohon: {$data['cafe_name']}\n\n" : '')) . ($data['notes'] ?? ''));

        $diterima = today();

        $permintaan = DataRequest::create([
            'cafe_id' => $cafe?->id,
            'cafe_name' => $cafe?->name ?? ($data['cafe_name'] ?: null),
            'cafe_slug' => $cafe?->slug,
            'type' => $data['type'],
            'requester' => trim($data['name']),
            'requester_email' => $data['email'],
            'status' => 'baru',
            'source' => 'form',
            'received_at' => $diterima->toDateString(),
            'due_at' => DataRequest::tambahHariKerja(Carbon::parse($diterima), DataRequest::TARGET_HARI_KERJA)->toDateString(),
            'notes' => $catatan !== '' ? $catatan : null,
        ]);

        // Email gagal terkirim tidak boleh menggagalkan permintaan: datanya sudah tersimpan di panel
        $tujuan = (string) config('jaya.contact_email');

        try {
            if ($tujuan !== '' && ! str_contains($tujuan, 'example.com')) {
                Mail::to($tujuan)->send(new PermintaanDataMasuk($permintaan));
            }

            Mail::to($data['email'])->send(new PermintaanDataDiterima($permintaan));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('permintaan-data')->with('ok', true);
    }
}
