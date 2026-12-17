<x-filament-panels::page>
    <style>
        .ks-card { border: 1px solid rgba(128,128,128,.28); background: rgba(128,128,128,.07); border-radius: 14px; padding: 6px 18px; }
        .ks-row { display: flex; gap: 14px; align-items: flex-start; padding: 12px 0; border-bottom: 1px solid rgba(128,128,128,.2); font-size: 14px; }
        .ks-row:last-child { border-bottom: 0; }
        .ks-name { font-weight: 800; min-width: 190px; }
        .ks-detail { opacity: .8; line-height: 1.5; word-break: break-word; }
        .ks-badge { font-size: 12px; font-weight: 800; padding: 2px 10px; border-radius: 999px; white-space: nowrap; margin-top: 1px; }
        .ks-ok { background: rgba(22,163,74,.15); color: #15803d; }
        .ks-warn { background: rgba(217,119,6,.18); color: #b45309; }
        .ks-info { background: rgba(128,128,128,.2); }
        .ks-btn { font-size: 13px; font-weight: 700; padding: 8px 16px; border-radius: 10px; border: 1px solid rgba(128,128,128,.4); background: transparent; color: inherit; cursor: pointer; }
        .ks-note { font-size: 12.5px; opacity: .7; line-height: 1.5; margin-top: 12px; }
        @media (max-width: 640px) { .ks-row { flex-wrap: wrap; } .ks-name { min-width: 100%; } }
    </style>

    @php($rows = $this->pemeriksaan())
    @php($perhatian = collect($rows)->where('status', 'warn')->count())

    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap">
        <span class="ks-badge {{ $perhatian ? 'ks-warn' : 'ks-ok' }}" style="font-size:13px; padding:5px 14px">
            {{ $perhatian ? $perhatian . ' hal perlu perhatian' : 'Semua normal' }}
        </span>
        <button type="button" class="ks-btn" wire:click="segarkan">Muat ulang</button>
    </div>

    <div class="ks-card">
        @foreach ($rows as $r)
            <div class="ks-row">
                <div class="ks-name">{{ $r['nama'] }}</div>
                <span class="ks-badge ks-{{ $r['status'] }}">{{ ['ok' => 'Baik', 'warn' => 'Perhatian', 'info' => 'Info'][$r['status']] }}</span>
                <div class="ks-detail">{{ $r['detail'] }}</div>
            </div>
        @endforeach
    </div>

    <div class="ks-card" style="padding: 16px 18px">
        <b>Catat backup manual</b>
        <div class="ks-note" style="margin-top:6px">
            Backup otomatis JetBackup di hosting tidak bisa dibaca dari aplikasi. Setelah Anda mengunduh database dan menyimpannya di tempat terpisah dari server, klik tombol ini supaya tanggalnya tercatat dan peringatan di atas hilang.
        </div>
        <div style="margin-top:12px">
            <button type="button" class="ks-btn" wire:click="catatBackup" wire:confirm="Catat bahwa database sudah diunduh dan disimpan terpisah dari server?">Saya baru mengunduh backup</button>
        </div>
    </div>

    <div class="ks-note">
        Ukuran penyimpanan dan database disimpan sementara selama 15 menit. Pesan error diambil dari 256 KB terakhir file log, jadi error yang sangat lama tidak dihitung.
    </div>
</x-filament-panels::page>
