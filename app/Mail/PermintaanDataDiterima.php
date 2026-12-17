<?php

namespace App\Mail;

use App\Models\DataRequest;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Konfirmasi ke pemohon bahwa permintaannya sudah diterima. Tidak menjanjikan tindakan sebelum verifikasi.
class PermintaanDataDiterima extends Mailable
{
    public function __construct(public DataRequest $permintaan)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Permintaan data Anda sudah kami terima');
    }

    public function content(): Content
    {
        $p = $this->permintaan;
        $nama = e($p->requester);
        $jenis = e(strtolower(DataRequest::JENIS[$p->type] ?? $p->type));
        $hari = DataRequest::TARGET_HARI_KERJA;
        $tenggat = e($p->due_at->format('d M Y'));

        $html = <<<HTML
        <div style="font-family:system-ui,Segoe UI,Arial,sans-serif;max-width:480px;margin:0 auto;padding:24px;color:#111827">
            <h2 style="margin:0 0 12px">Mawra POS</h2>
            <p>Halo {$nama},</p>
            <p>Kami menerima permintaan Anda ({$jenis}). Sebelum melakukan tindakan apa pun, kami akan menghubungi Anda di alamat email ini untuk memverifikasi identitas Anda.</p>
            <p>Kami berupaya menyelesaikannya dalam {$hari} hari kerja, paling lambat sekitar {$tenggat}.</p>
            <p style="color:#6b7280;font-size:13px">Bila Anda tidak mengajukan permintaan ini, abaikan email ini. Tidak ada data yang diubah atau dihapus tanpa verifikasi.</p>
        </div>
        HTML;

        return new Content(htmlString: $html);
    }
}
