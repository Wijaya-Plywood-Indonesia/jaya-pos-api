<x-filament-panels::page>
    <style>
        .pd-card { border: 1px solid rgba(128,128,128,.28); background: rgba(128,128,128,.07); border-radius: 14px; padding: 18px; }
        .pd-tabs { display: flex; gap: 8px; margin: 0 0 14px; flex-wrap: wrap; align-items: center; }
        .pd-tab { font-size: 13px; font-weight: 700; padding: 6px 14px; border-radius: 999px; border: 1px solid rgba(128,128,128,.35); background: transparent; cursor: pointer; color: inherit; }
        .pd-tab.on { background: #d7263d; border-color: #d7263d; color: #fff; }
        table.pd { width: 100%; border-collapse: collapse; font-size: 14px; }
        table.pd th { text-align: left; font-size: 12.5px; opacity: .7; padding: 8px 12px; border-bottom: 1px solid rgba(128,128,128,.3); white-space: nowrap; }
        table.pd td { padding: 16px 12px; border-bottom: 1px solid rgba(128,128,128,.18); vertical-align: top; }
        table.pd tr:last-child td { border-bottom: 0; }
        .pd-who { min-width: 190px; }
        .pd-who .n { font-weight: 800; font-size: 15px; }
        .pd-who .e { margin-top: 3px; font-size: 13px; }
        .pd-who .tag { margin-top: 8px; }
        .pd-who .memo { margin-top: 10px; padding: 8px 10px; border-radius: 8px; background: rgba(128,128,128,.12); font-size: 13px; line-height: 1.45; white-space: pre-line; }
        .pd-badge { font-size: 12px; font-weight: 800; padding: 2px 10px; border-radius: 999px; display: inline-block; background: rgba(128,128,128,.2); }
        .pd-src { background: rgba(37,99,235,.15); color: #1d4ed8; }
        .pd-late { background: rgba(220,38,38,.15); color: #b91c1c; }
        .pd-done { background: rgba(22,163,74,.15); color: #15803d; }
        .pd-prog { background: rgba(37,99,235,.15); color: #1d4ed8; }
        .pd-no { background: rgba(128,128,128,.25); }
        .pd-sub { font-size: 12.5px; opacity: .65; margin-top: 3px; }
        .pd-scroll { overflow-x: auto; }
        .pd-acts { display: flex; flex-direction: column; gap: 8px; align-items: stretch; min-width: 170px; }
        .pd-btn { font-size: 13px; font-weight: 700; padding: 7px 14px; border-radius: 10px; border: 1px solid transparent; cursor: pointer; color: #fff; text-align: center; }
        .pd-btn.blue { background: #2563eb; }
        .pd-btn.green { background: #16a34a; }
        .pd-btn.red { background: #dc2626; }
        .pd-btn.gray { background: #6b7280; }
        .pd-btn:hover { filter: brightness(1.08); }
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
                            <td class="pd-who">
                                <div class="n">{{ $r->requester }}</div>
                                @if ($r->requester_email)<div class="e"><a href="mailto:{{ $r->requester_email }}">{{ $r->requester_email }}</a></div>@endif
                                @if ($r->source === 'form')<div class="tag"><span class="pd-badge pd-src">Dari formulir</span></div>@endif
                                @if ($r->notes)<div class="memo">{{ $r->notes }}</div>@endif
                            </td>
                            <td>{{ \App\Models\DataRequest::JENIS[$r->type] ?? $r->type }}</td>
                            <td>{{ $r->cafe_name ?: '-' }}@if ($r->cafe_slug)<div class="pd-sub">{{ $r->cafe_slug }}</div>@endif</td>
                            <td style="white-space:nowrap">{{ $r->received_at->format('d M Y') }}</td>
                            <td style="white-space:nowrap">
                                {{ $r->due_at->format('d M Y') }}
                                @if ($r->terlambat())<div><span class="pd-badge pd-late">Lewat tenggat</span></div>@endif
                            </td>
                            <td>
                                <span class="pd-badge {{ ['selesai' => 'pd-done', 'diverifikasi' => 'pd-prog', 'ditolak' => 'pd-no'][$r->status] ?? '' }}">{{ \App\Models\DataRequest::STATUS[$r->status] ?? $r->status }}</span>
                                @if ($r->completed_at)<div class="pd-sub">{{ $r->completed_at->format('d M Y') }}</div>@endif
                            </td>
                            <td>
                                <div class="pd-acts">
                                    @if ($r->status === 'baru')
                                        <button type="button" class="pd-btn blue" wire:click="ubahStatus({{ $r->id }}, 'diverifikasi')">Identitas terverifikasi</button>
                                    @endif
                                    @if ($r->terbuka())
                                        <button type="button" class="pd-btn green" wire:click="ubahStatus({{ $r->id }}, 'selesai')" wire:confirm="Tandai selesai? Pastikan pemohon sudah diberi tahu.">Selesai</button>
                                        <button type="button" class="pd-btn red" wire:click="ubahStatus({{ $r->id }}, 'ditolak')" wire:confirm="Tolak permintaan ini? Alasannya harus disampaikan ke pemohon.">Tolak</button>
                                    @else
                                        <button type="button" class="pd-btn gray" wire:click="ubahStatus({{ $r->id }}, 'baru')">Buka lagi</button>
                                    @endif
                                </div>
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
