<x-filament-panels::page>
    <style>
        .lg-card { border: 1px solid rgba(128,128,128,.28); background: rgba(128,128,128,.07); border-radius: 14px; padding: 18px; }
        .lg-tabs { display: flex; gap: 8px; margin: 0 0 12px; flex-wrap: wrap; }
        .lg-tab { font-size: 13px; font-weight: 700; padding: 6px 14px; border-radius: 999px; border: 1px solid rgba(128,128,128,.35); background: transparent; cursor: pointer; color: inherit; }
        .lg-tab.on { background: #d7263d; border-color: #d7263d; color: #fff; }
        table.lg { width: 100%; border-collapse: collapse; font-size: 14px; }
        table.lg th { text-align: left; font-size: 12.5px; opacity: .7; padding: 8px 10px; border-bottom: 1px solid rgba(128,128,128,.3); }
        table.lg td { padding: 10px; border-bottom: 1px solid rgba(128,128,128,.18); vertical-align: top; }
        table.lg tr:last-child td { border-bottom: 0; }
        .lg-badge { font-size: 12px; font-weight: 800; padding: 2px 10px; border-radius: 999px; display: inline-block; white-space: nowrap; }
        .lg-login { background: rgba(128,128,128,.2); }
        .lg-gagal { background: rgba(220,38,38,.15); color: #b91c1c; }
        .lg-cafe { background: rgba(22,163,74,.15); color: #15803d; }
        .lg-detail { font-size: 13px; opacity: .75; }
        .lg-note { font-size: 12.5px; opacity: .65; margin-top: 12px; }
        .lg-scroll { overflow-x: auto; }
        .lg-filter { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; margin: 0 0 14px; }
        .lg-filter label { font-size: 12px; font-weight: 700; opacity: .75; display: block; margin-bottom: 3px; }
        .lg-filter input, .lg-filter select { border: 1px solid rgba(128,128,128,.4); border-radius: 8px; padding: 6px 9px; font-size: 13px; background: transparent; color: inherit; }
        .lg-filter select option { color: #111; }
    </style>

    <div class="lg-card">
        <div class="lg-tabs">
            <button type="button" class="lg-tab {{ $tampil === 'semua' ? 'on' : '' }}" wire:click="$set('tampil','semua')">Semua</button>
            <button type="button" class="lg-tab {{ $tampil === 'login' ? 'on' : '' }}" wire:click="$set('tampil','login')">Login</button>
            <button type="button" class="lg-tab {{ $tampil === 'login-gagal' ? 'on' : '' }}" wire:click="$set('tampil','login-gagal')">Login gagal</button>
            <button type="button" class="lg-tab {{ $tampil === 'cafe' ? 'on' : '' }}" wire:click="$set('tampil','cafe')">Cafe</button>
            <button type="button" class="lg-tab {{ $tampil === 'aplikasi' ? 'on' : '' }}" wire:click="$set('tampil','aplikasi')">Aplikasi</button>
        </div>

        <div class="lg-filter">
            <div>
                <label>Cafe</label>
                <select wire:model.live="cafeId">
                    <option value="">Semua cafe</option>
                    @foreach ($this->daftarCafe() as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Dari tanggal</label>
                <input type="date" wire:model.live="dari">
            </div>
            <div>
                <label>Sampai tanggal</label>
                <input type="date" wire:model.live="sampai">
            </div>
            <div>
                <label>Cari</label>
                <input type="text" wire:model.live.debounce.500ms="cari" placeholder="nama, email, IP..." maxlength="80">
            </div>
            <button type="button" class="lg-tab" wire:click="resetFilter">Reset</button>
            <button type="button" class="lg-tab" wire:click="ekspor">Ekspor CSV</button>
        </div>

        @php($semua = $this->entries())
        @php($tampilkan = $semua->take($this->batas))

        <div class="lg-scroll">
            <table class="lg">
                <thead><tr><th>Waktu</th><th>Jenis</th><th>Kejadian</th><th>Keterangan</th></tr></thead>
                <tbody>
                    @forelse ($tampilkan as $e)
                        <tr>
                            <td style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($e->created_at)->format('d M Y H:i') }}</td>
                            <td>
                                @if ($e->log_name === 'login-gagal')
                                    <span class="lg-badge lg-gagal">Login gagal</span>
                                @elseif ($e->log_name === 'cafe')
                                    <span class="lg-badge lg-cafe">Cafe</span>
                                @elseif ($e->log_name === 'aplikasi')
                                    <span class="lg-badge lg-cafe">Aplikasi</span>
                                @else
                                    <span class="lg-badge lg-login">Login</span>
                                @endif
                            </td>
                            <td>{{ $e->description }}</td>
                            <td class="lg-detail">{{ $e->detail ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="opacity:.65">Belum ada catatan. Catatan mulai terisi setelah file ini dipasang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($semua->count() > $this->batas && $this->batas < 5000)
            <div style="margin-top:12px">
                <button type="button" class="lg-tab" wire:click="lagi">Tampilkan lebih banyak</button>
            </div>
        @endif

        <div class="lg-note">Menampilkan {{ $tampilkan->count() }} catatan terbaru sesuai filter. Ekspor CSV memuat paling banyak 5.000 baris. Login gagal tidak punya pelaku, jadi tidak muncul bila filter cafe dipakai. Login gagal dicatat paling banyak sekali per menit untuk email dan IP yang sama, dan catatan lama dihapus otomatis (lihat perintah activity:prune).</div>
    </div>
</x-filament-panels::page>
