<?php

namespace App\Mail;

use App\Models\DataRequest;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Pemberitahuan ke tim support bahwa ada permintaan data baru dari formulir
class PermintaanDataMasuk extends Mailable
{
    public function __construct(public DataRequest $permintaan)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Permintaan data baru: ' . (DataRequest::JENIS[$this->permintaan->type] ?? $this->permintaan->type));
    }

    public function content(): Content
    {
        $p = $this->permintaan;
        $jenis = e(DataRequest::JENIS[$p->type] ?? $p->type);
        $nama = e($p->requester);
        $email = e((string) $p->requester_email);
        $cafe = e((string) ($p->cafe_name ?: '-'));
        $tenggat = e($p->due_at->format('d M Y'));
        $catatan = nl2br(e((string) $p->notes));
        $tautan = e(url('/admin/permintaan-data'));

        $html = <<<HTML
        <div style="font-family:system-ui,Segoe UI,Arial,sans-serif;max-width:520px;margin:0 auto;padding:24px;color:#111827">
            <h2 style="margin:0 0 12px">Permintaan data baru</h2>
            <p><b>Jenis:</b> {$jenis}<br><b>Pemohon:</b> {$nama} ({$email})<br><b>Cafe:</b> {$cafe}<br><b>Tenggat:</b> {$tenggat}</p>
            <p style="background:#f3f4f6;border-radius:10px;padding:12px">{$catatan}</p>
            <p>Verifikasi identitas pemohon dulu sebelum tindakan apa pun, terutama penghapusan data.</p>
            <p><a href="{$tautan}">Buka menu Permintaan Data</a></p>
        </div>
        HTML;

        return new Content(htmlString: $html);
    }
}
