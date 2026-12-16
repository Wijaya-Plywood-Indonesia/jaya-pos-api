<x-filament-panels::page>
    <style>
        .va-card { border: 1px solid rgba(128,128,128,.28); background: rgba(128,128,128,.07); border-radius: 14px; padding: 16px 18px; }
        .va-sum { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
        .va-chip { border: 1px solid rgba(128,128,128,.3); border-radius: 999px; padding: 5px 14px; font-size: 13px; font-weight: 700; }
        .va-warn { border-color: #d97706; color: #b45309; background: rgba(217,119,6,.12); }
        .va-note { font-size: 12.5px; opacity: .7; margin-top: 12px; line-height: 1.5; }
    </style>

    <div class="va-sum">
        <span class="va-chip">Tablet aktif: {{ $this->totalTablet() }}</span>
        <span class="va-chip {{ $this->terkunci() > 0 ? 'va-warn' : '' }}">Akan terkunci dengan versi minimum ini: {{ $this->terkunci() }}</span>
        @if ($this->belumTercatat() > 0)
            <span class="va-chip">Versi belum tercatat: {{ $this->belumTercatat() }}</span>
        @endif
    </div>

    <form wire:submit="save">
        {{ $this->form }}

        <div style="margin-top: 16px">
            <x-filament::button type="submit">Simpan</x-filament::button>
        </div>
    </form>

    <div class="va-card">
        <b>Cara memakai</b>
        <div class="va-note">
            Setelah mengunggah versi baru ke Play Store atau tempat APK, isi <b>Versi terbaru</b>. Tablet yang lebih lama akan menampilkan pop up "Perlu pembaruan" yang masih bisa dilewati.
            Isi <b>Versi minimum</b> hanya bila versi lama harus dihentikan (misalnya ada bug serius). Tablet di bawah versi itu tidak bisa dipakai sampai diperbarui,
            jadi cek angka "Akan terkunci" di atas sebelum menyimpan. Mengosongkan kolom berarti kembali memakai nilai di file .env server.
            Setiap perubahan versi tercatat di Log Aktivitas.
        </div>
    </div>
</x-filament-panels::page>
