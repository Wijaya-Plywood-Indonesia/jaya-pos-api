<?php

namespace App\Services;

use App\Mail\KodeEmail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

// Kode 6 angka lewat email untuk verifikasi pendaftaran dan reset password.
// Kode disimpan sebagai hash, berlaku 15 menit, dan salah 5 kali berarti kode itu mati.
class EmailCodeService
{
    public const VERIFY = 'verify';

    public const RESET = 'reset';

    public const TTL_MINUTES = 15;

    public const MAX_ATTEMPTS = 5;

    // Jeda minta kode baru. Bila kode sebelumnya sudah dihabiskan percobaannya, jedanya lebih panjang
    // supaya kode 6 angka tidak bisa ditebak dengan terus meminta kode baru.
    public const COOLDOWN_SECONDS = 60;

    public const LOCK_SECONDS = 900;

    /**
     * Buat dan kirim kode baru.
     *
     * @return int 0 bila terkirim, selain itu sisa detik yang harus ditunggu
     */
    public function issue(string $email, string $purpose): int
    {
        $email = $this->normalize($email);
        $row = DB::table('email_codes')->where('email', $email)->where('purpose', $purpose)->first();

        if ($row) {
            $wait = $row->attempts >= self::MAX_ATTEMPTS ? self::LOCK_SECONDS : self::COOLDOWN_SECONDS;
            $until = Carbon::parse($row->last_sent_at)->addSeconds($wait);

            if ($until->isFuture()) {
                return max(1, $until->timestamp - now()->timestamp);
            }
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('email_codes')->updateOrInsert(
            ['email' => $email, 'purpose' => $purpose],
            [
                'code_hash' => $this->hash($code, $email, $purpose),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::TTL_MINUTES),
                'last_sent_at' => now(),
                'updated_at' => now(),
                'created_at' => $row->created_at ?? now(),
            ],
        );

        Mail::to($email)->send(new KodeEmail($code, $purpose));

        return 0;
    }

    /** Memeriksa kode. Bila benar, kode langsung dihapus (sekali pakai). */
    public function check(string $email, string $purpose, string $code): bool
    {
        $email = $this->normalize($email);

        // Ambil dan tambah hitungan percobaan dalam satu UPDATE, supaya permintaan paralel tidak lolos
        $claimed = DB::table('email_codes')
            ->where('email', $email)
            ->where('purpose', $purpose)
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->where('expires_at', '>', now())
            ->increment('attempts');

        if (! $claimed) {
            return false;
        }

        $row = DB::table('email_codes')->where('email', $email)->where('purpose', $purpose)->first();

        if (! $row || ! hash_equals($row->code_hash, $this->hash(trim($code), $email, $purpose))) {
            return false;
        }

        DB::table('email_codes')->where('id', $row->id)->delete();

        return true;
    }

    private function normalize(string $email): string
    {
        return strtolower(trim($email));
    }

    private function hash(string $code, string $email, string $purpose): string
    {
        return hash_hmac('sha256', $code, config('app.key') . '|' . $email . '|' . $purpose);
    }
}
