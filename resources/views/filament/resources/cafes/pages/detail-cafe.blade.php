<x-filament-panels::page>
    @php($r = $this->ringkas())
    <style>
        .dc-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; }
        .dc-card { border: 1px solid rgba(128,128,128,.28); background: rgba(128,128,128,.07); border-radius: 14px; padding: 16px 18px; }
        .dc-card .l { font-size: 12.5px; opacity: .65; }
        .dc-card .v { font-size: 17px; font-weight: 800; margin-top: 2px; word-break: break-word; }
        .dc-box { border: 1px solid rgba(128,128,128,.28); background: rgba(128,128,128,.07); border-radius: 14px; padding: 18px; margin-top: 14px; }
        .dc-box h3 { margin: 0 0 10px; font-size: 15px; font-weight: 800; }
        .dc-row { display: flex; gap: 12px; justify-content: space-between; padding: 9px 0; border-bottom: 1px solid rgba(128,128,128,.2); font-size: 14px; }
        .dc-row:last-child { border-bottom: 0; }
        .dc-row small { display: block; opacity: .65; font-size: 12.5px; }
        .dc-row .r { text-align: right; white-space: nowrap; font-size: 12.5px; opacity: .8; }
        .dc-empty { font-size: 13.5px; opacity: .65; }
        .dc-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 14px; }
        .dc-btn { font-size: 13.5px; font-weight: 700; padding: 9px 18px; border-radius: 10px; border: 1px solid rgba(128,128,128,.4); background: transparent; color: inherit; cursor: pointer; text-decoration: none; }
        .dc-btn.danger { border-color: rgba(220,38,38,.55); color: #dc2626; }
        .dc-btn.ok { border-color: rgba(22,163,74,.6); color: #15803d; }
        .dc-note-in { width: 100%; border: 1px solid rgba(128,128,128,.4); border-radius: 10px; padding: 9px 11px; font-size: 14px; background: transparent; color: inherit; resize: vertical; }
        .dc-note { padding: 10px 0; border-bottom: 1px solid rgba(128,128,128,.2); font-size: 14px; }
        .dc-note:last-child { border-bottom: 0; }
        .dc-note .m { font-size: 12.5px; opacity: .65; margin-top: 3px; display: flex; gap: 10px; align-items: center; }
        .dc-note .x { background: none; border: 0; color: #dc2626; cursor: pointer; font-size: 12.5px; padding: 0; }
        .dc-pill { font-size: 12px; font-weight: 800; padding: 2px 10px; border-radius: 999px; background: rgba(128,128,128,.2); }
    </style>

    <div class="dc-actions">
        <a class="dc-btn" href="{{ \App\Filament\Resources\Cafes\CafeResource::getUrl('index') }}">Kembali ke daftar</a>
        <a class="dc-btn" href="{{ \App\Filament\Resources\Cafes\CafeResource::getUrl('edit', ['record' => $record]) }}">Ubah data cafe</a>
        @if ($record->is_active)
            <button type="button" class="dc-btn danger" wire:click="toggleActive" wire:confirm="Nonaktifkan cafe ini? Login web dan aplikasi akan diblokir, dan semua tablet dikeluarkan.">Nonaktifkan cafe</button>
        @else
            <button type="button" class="dc-btn ok" wire:click="toggleActive" wire:confirm="Aktifkan kembali cafe ini?">Aktifkan cafe</button>
        @endif
    </div>

    <div class="dc-grid">
        <div class="dc-card"><div class="l">Status</div><div class="v">{{ $record->is_active ? 'Aktif' : 'Nonaktif' }}</div></div>
        <div class="dc-card"><div class="l">Terdaftar</div><div class="v">{{ $record->created_at->format('d M Y') }}</div><div class="l">{{ $r['cara'] }}</div></div>
        <div class="dc-card"><div class="l">Owner</div><div class="v" style="font-size:15px">{{ $r['owner'] ?? '-' }}</div><div class="l">{{ $r['terverifikasi'] }}</div></div>
        <div class="dc-card"><div class="l">Setuju syarat dan privasi</div><div class="v" style="font-size:15px">{{ $r['syarat'] }}</div></div>
        <div class="dc-card"><div class="l">Outlet</div><div class="v">{{ $r['outlet'] }}</div></div>
        <div class="dc-card"><div class="l">Transaksi</div><div class="v">{{ $r['transaksi'] }}</div><div class="l">terakhir: {{ $r['transaksiTerakhir'] ? \Illuminate\Support\Carbon::parse($r['transaksiTerakhir'])->format('d M Y H:i') : 'belum pernah' }}</div></div>
    </div>

    <div class="dc-box">
        <h3>Catatan internal</h3>
        <form wire:submit="tambahCatatan">
            <textarea class="dc-note-in" rows="2" maxlength="1000" wire:model="catatanBaru" placeholder="Contoh: sudah dihubungi lewat WhatsApp, minta dibantu setup printer."></textarea>
            <div style="margin:8px 0 6px"><button type="submit" class="dc-btn">Simpan catatan</button></div>
        </form>
        @forelse ($this->catatan() as $n)
            <div class="dc-note">
                <div style="white-space:pre-line">{{ $n->body }}</div>
                <div class="m">
                    <span>{{ $n->created_at->format('d M Y H:i') }} · {{ $n->author?->name ?? 'akun dihapus' }}</span>
                    <button type="button" class="x" wire:click="hapusCatatan({{ $n->id }})" wire:confirm="Hapus catatan ini?">Hapus</button>
                </div>
            </div>
        @empty
            <div class="dc-empty">Belum ada catatan. Catatan ini hanya terlihat oleh super admin.</div>
        @endforelse
    </div>

    <div class="dc-box">
        <h3>Pengguna</h3>
        @forelse ($this->pengguna() as $u)
            <div class="dc-row">
                <div>{{ $u->name }}<small>{{ $u->email ?: 'tanpa email (kasir PIN)' }}</small></div>
                <div class="r">@foreach ($u->roles as $role)<span class="dc-pill">{{ $role->name }}</span> @endforeach</div>
            </div>
        @empty
            <div class="dc-empty">Belum ada pengguna.</div>
        @endforelse
    </div>

    <div class="dc-box">
        <h3>Perangkat</h3>
        @forelse ($this->perangkat() as $d)
            <div class="dc-row">
                <div>{{ $d->device }}<small>{{ $d->user_name }}</small></div>
                <div class="r">{{ $d->app_version ? 'v' . $d->app_version : 'versi belum tercatat' }}<br>{{ $d->last_used_at ? \Illuminate\Support\Carbon::parse($d->last_used_at)->format('d M Y H:i') : 'belum pernah dipakai' }}</div>
            </div>
        @empty
            <div class="dc-empty">Belum ada tablet yang masuk.</div>
        @endforelse
    </div>

    <div class="dc-box">
        <h3>Aktivitas terakhir</h3>
        @forelse ($this->aktivitas() as $a)
            <div class="dc-row">
                <div>{{ $a->description }}<small>{{ $a->pelaku ?: 'sistem' }}</small></div>
                <div class="r">{{ \Illuminate\Support\Carbon::parse($a->created_at)->format('d M Y H:i') }}</div>
            </div>
        @empty
            <div class="dc-empty">Belum ada catatan aktivitas untuk cafe ini.</div>
        @endforelse
    </div>
</x-filament-panels::page>
