<x-filament-panels::page>
    <style>
        .pd-card { border: 1px solid rgba(128,128,128,.28); background: rgba(128,128,128,.07); border-radius: 14px; padding: 18px; }
        .pd-tabs { display: flex; gap: 8px; margin: 0 0 12px; flex-wrap: wrap; align-items: center; }
        .pd-tab { font-size: 13px; font-weight: 700; padding: 6px 14px; border-radius: 999px; border: 1px solid rgba(128,128,128,.35); background: transparent; cursor: pointer; color: inherit; }
        .pd-tab.on { background: #d7263d; border-color: #d7263d; color: #fff; }
        table.pd { width: 100%; border-collapse: collapse; font-size: 14px; }
        table.pd th { text-align: left; font-size: 12.5px; opacity: .7; padding: 8px 10px; border-bottom: 1px solid rgba(128,128,128,.3); }
        table.pd td { padding: 10px; border-bottom: 1px solid rgba(128,128,128,.18); vertical-align: top; }
        table.pd tr:last-child td { border-bottom: 0; }
        .pd-badge { font-size: 12px; font-weight: 800; padding: 2px 10px; border-radius: 999px; display: inline-block; background: rgba(128,128,128,.2); }
        .pd-late { background: rgba(220,38,38,.15); color: #b91c1c; }
        .pd-done { background: rgba(22,163,74,.15); color: #15803d; }
        .pd-sub { font-size: 12.5px; opacity: .65; }
        .pd-scroll { overflow-x: auto; }
        .pd-warn { border-color: #dc2626; color: #b91c1c; background: rgba(220,38,38,.1); }
    </style>

    <form wire:submit="simpan">
        {{ $this->form }}
        <div style="margin-top:14px"><x-filament::button type="submit">Catat permintaan</x-filament::button></div>
    </form>

    <div class="pd-card">
        <div class="pd-tabs">
            <button type="button" class="pd-tab {{ $tampil === 'terbuka' ? 'on' : '' }}" wire:click="$set('tampil','terbuka')">Belum selesai</button>
            <button type="button" class="pd-tab {{ $tampil === 'selesai' ? 'on' : '' }}" wire:click="$set('tampil','selesai')">Selesai / ditolak</button>
            <button type="button" class="pd-tab {{ $tampil === 'semua' ? 'on' : '' }}" wire:click="$set('tampil','semua')">Semua</button>
            @if ($this->jumlahTerlambat() > 0)
                <span class="pd-badge pd-late">{{ $this->jumlahTerlambat() }} lewat tenggat</span>
            @endif
        </div>

        <div class="pd-scroll">
            <table class="pd">
                <thead><tr><th>Pemohon</th><th>Jenis</th><th>Cafe</th><th>Diterima</th><th>Tenggat</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($this->daftar() as $r)
                        <tr>
                            <td><b>{{ $r->requester }}</b>
                                @if ($r->requester_email)<div class="pd-sub"><a href="mailto:{{ $r->requester_email }}">{{ $r->requester_email }}</a></div>@endif
                                @if ($r->source === 'form')<span class="pd-badge">Formulir</span>@endif
                                @if ($r->notes)<div class="pd-sub" style="white-space:pre-line">{{ $r->notes }}</div>@endif</td>
                            <td>{{ \App\Models\DataRequest::JENIS[$r->type] ?? $r->type }}</td>
                            <td>{{ $r->cafe_name ?: '-' }}@if ($r->cafe_slug)<div class="pd-sub">{{ $r->cafe_slug }}</div>@endif</td>
                            <td style="white-space:nowrap">{{ $r->received_at->format('d M Y') }}</td>
                            <td style="white-space:nowrap">
                                {{ $r->due_at->format('d M Y') }}
                                @if ($r->terlambat())<div><span class="pd-badge pd-late">Lewat tenggat</span></div>@endif
                            </td>
                            <td>
                                <span class="pd-badge {{ $r->status === 'selesai' ? 'pd-done' : '' }}">{{ \App\Models\DataRequest::STATUS[$r->status] ?? $r->status }}</span>
                                @if ($r->completed_at)<div class="pd-sub">{{ $r->completed_at->format('d M Y') }}</div>@endif
                            </td>
                            <td style="white-space:nowrap">
                                @if ($r->status === 'baru')
                                    <button type="button" class="pd-tab" wire:click="ubahStatus({{ $r->id }}, 'diverifikasi')">Identitas terverifikasi</button>
                                @endif
                                @if ($r->terbuka())
                                    <button type="button" class="pd-tab" wire:click="ubahStatus({{ $r->id }}, 'selesai')" wire:confirm="Tandai selesai? Pastikan pemohon sudah diberi tahu.">Selesai</button>
                                    <button type="button" class="pd-tab" wire:click="ubahStatus({{ $r->id }}, 'ditolak')" wire:confirm="Tolak permintaan ini? Alasannya harus disampaikan ke pemohon.">Tolak</button>
                                @else
                                    <button type="button" class="pd-tab" wire:click="ubahStatus({{ $r->id }}, 'baru')">Buka lagi</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="opacity:.65">Tidak ada permintaan pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pd-sub" style="margin-top:12px; line-height:1.5">
            Tenggat dihitung 45 hari kerja (Senin sampai Jumat) dari tanggal diterima, tanpa memperhitungkan hari libur nasional.
            Untuk permintaan hapus data: verifikasi identitas pemohon dulu, lalu buka Detail Cafe terkait, nonaktifkan cafe, dan pakai tombol "Hapus data cafe".
            Permintaan hapus yang terkait cafe tersebut otomatis ditandai selesai. Kabari pemohon setelah selesai, dan sampaikan bahwa salinan di backup hosting hilang sesuai masa retensi enam bulan.
        </div>
    </div>
</x-filament-panels::page>
