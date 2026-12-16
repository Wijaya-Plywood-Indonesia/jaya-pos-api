<x-filament-panels::page>
    <style>
        .pp-card { border: 1px solid rgba(128,128,128,.28); background: rgba(128,128,128,.07); border-radius: 14px; padding: 18px; }
        .pp-sum { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
        .pp-chip { border: 1px solid rgba(128,128,128,.3); border-radius: 999px; padding: 5px 14px; font-size: 13px; font-weight: 700; }
        .pp-tabs { display: flex; gap: 8px; margin: 0 0 12px; flex-wrap: wrap; }
        .pp-tab { font-size: 13px; font-weight: 700; padding: 6px 14px; border-radius: 999px; border: 1px solid rgba(128,128,128,.35); background: transparent; cursor: pointer; color: inherit; }
        .pp-tab.on { background: #d7263d; border-color: #d7263d; color: #fff; }
        table.pp { width: 100%; border-collapse: collapse; font-size: 14px; }
        table.pp th { text-align: left; font-size: 12.5px; opacity: .7; padding: 8px 10px; border-bottom: 1px solid rgba(128,128,128,.3); }
        table.pp td { padding: 10px; border-bottom: 1px solid rgba(128,128,128,.18); }
        table.pp tr:last-child td { border-bottom: 0; }
        .pp-badge { font-size: 12px; font-weight: 800; padding: 2px 10px; border-radius: 999px; display: inline-block; }
        .pp-baru { background: rgba(22,163,74,.15); color: #15803d; }
        .pp-lama { background: rgba(217,119,6,.18); color: #b45309; }
        .pp-belum { background: rgba(128,128,128,.2); }
        .pp-note { font-size: 12.5px; opacity: .65; margin-top: 12px; }
        .pp-scroll { overflow-x: auto; }
    </style>

    @php($rows = $this->devices())
    <div class="pp-card">
        <div class="pp-sum">
            <span class="pp-chip">Versi terbaru: {{ $this->latest() ?: '-' }}</span>
            @foreach ($this->perVersi() as $versi => $jumlah)
                <span class="pp-chip">{{ $versi === 'belum' ? 'Belum tercatat' : $versi }}: {{ $jumlah }}</span>
            @endforeach
        </div>

        <div class="pp-tabs">
            <button type="button" class="pp-tab {{ $tampil === 'semua' ? 'on' : '' }}" wire:click="$set('tampil','semua')">Semua</button>
            <button type="button" class="pp-tab {{ $tampil === 'lama' ? 'on' : '' }}" wire:click="$set('tampil','lama')">Versi lama</button>
            <button type="button" class="pp-tab {{ $tampil === 'belum' ? 'on' : '' }}" wire:click="$set('tampil','belum')">Belum tercatat</button>
        </div>

        <div class="pp-scroll">
            <table class="pp">
                <thead>
                    <tr><th>Cafe</th><th>Akun</th><th>Perangkat</th><th>Versi</th><th>Terakhir aktif</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td><strong>{{ $r->cafe }}</strong></td>
                            <td>{{ $r->user_name }}</td>
                            <td>
                                @if ($renameId === $r->id)
                                    <form wire:submit="saveRename" style="display:flex;gap:6px;align-items:center">
                                        <input type="text" wire:model="renameValue" maxlength="60" placeholder="{{ $r->device }}" autofocus
                                               style="border:1px solid rgba(128,128,128,.4);border-radius:8px;padding:5px 8px;font-size:13px;background:transparent;color:inherit;min-width:140px">
                                        <button type="submit" class="pp-tab on">Simpan</button>
                                        <button type="button" class="pp-tab" wire:click="cancelRename">Batal</button>
                                    </form>
                                @else
                                    <b>{{ $r->label ?: $r->device }}</b>
                                    @if ($r->label)
                                        <div style="font-size:12px;opacity:.6">{{ $r->device }}</div>
                                    @endif
                                @endif
                            </td>
                            <td>
                                @if ($r->status === 'belum')
                                    <span class="pp-badge pp-belum">Belum tercatat</span>
                                @else
                                    <span class="pp-badge {{ $r->status === 'lama' ? 'pp-lama' : 'pp-baru' }}">{{ $r->app_version }}</span>
                                @endif
                            </td>
                            <td>{{ $r->last_used_at ? \Illuminate\Support\Carbon::parse($r->last_used_at)->format('d M Y H:i') : 'Belum pernah' }}</td>
                            <td style="white-space:nowrap">
                                <button type="button" class="pp-tab" wire:click="startRename({{ $r->id }})">Beri nama</button>
                                <button type="button" class="pp-tab"
                                        wire:click="revoke({{ $r->id }})"
                                        wire:confirm="Keluarkan tablet ini dari {{ $r->cafe }}? Tablet akan diminta masuk lagi dengan PIN.">Keluarkan</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="opacity:.65">Tidak ada perangkat pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pp-note">Versi tercatat saat tablet memakai aplikasi 1.1.4 atau yang lebih baru. Tablet dengan versi lebih lama tampil sebagai "Belum tercatat" sampai diperbarui. Sesi yang sudah kedaluwarsa tidak dihitung, dan HP yang sama hanya tampil satu baris. "Keluarkan" menghapus semua sesi akun itu di perangkat tersebut, dan perubahan tercatat di Log Aktivitas.</div>
    </div>
</x-filament-panels::page>
