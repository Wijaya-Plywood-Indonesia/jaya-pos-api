<?php

namespace App\Mail;

use App\Services\EmailCodeService;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class KodeEmail extends Mailable
{
    public function __construct(public string $code, public string $purpose)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->code . ($this->purpose === EmailCodeService::RESET
                ? ' adalah kode reset password Mawra POS'
                : ' adalah kode verifikasi Mawra POS'),
        );
    }

    public function content(): Content
    {
        $keperluan = $this->purpose === EmailCodeService::RESET
            ? 'mengganti password akunmu'
            : 'memverifikasi email pendaftaranmu';
        $menit = EmailCodeService::TTL_MINUTES;
        $kode = e($this->code);

        $html = <<<HTML
        <div style="font-family:system-ui,Segoe UI,Arial,sans-serif;max-width:480px;margin:0 auto;padding:24px;color:#111827">
            <h2 style="margin:0 0 12px">Mawra POS</h2>
            <p>Masukkan kode ini untuk {$keperluan}:</p>
            <p style="font-size:34px;font-weight:800;letter-spacing:8px;background:#f3f4f6;border-radius:12px;padding:16px;text-align:center;margin:18px 0">{$kode}</p>
            <p>Kode berlaku {$menit} menit dan hanya bisa dipakai sekali. Jangan berikan kode ini kepada siapa pun, termasuk yang mengaku dari Mawra POS.</p>
            <p style="color:#6b7280;font-size:13px">Bila kamu tidak meminta kode ini, abaikan saja email ini. Akunmu tetap aman.</p>
        </div>
        HTML;

        return new Content(htmlString: $html);
    }
}
