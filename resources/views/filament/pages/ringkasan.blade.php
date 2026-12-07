<x-filament-panels::page>
    @php($s = $this->stats())
    <style>
        .rk-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; }
        .rk-card { border: 1px solid rgba(128,128,128,.28); background: rgba(128,128,128,.07); border-radius: 14px; padding: 16px 18px; }
        .rk-card .n { font-size: 30px; font-weight: 800; line-height: 1.1; }
        .rk-card .l { font-size: 13.5px; font-weight: 700; margin-top: 4px; }
        .rk-card .d { font-size: 12.5px; opacity: .65; margin-top: 2px; }
        .rk-card.warn .n { color: #d97706; }
        .rk-two { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 14px; margin-top: 14px; }
        .rk-box { border: 1px solid rgba(128,128,128,.28); background: rgba(128,128,128,.07); border-radius: 14px; padding: 18px; }
        .rk-box h3 { margin: 0 0 4px; font-size: 15px; font-weight: 800; }
        .rk-box p.sub { margin: 0 0 12px; font-size: 13px; opacity: .7; }
        .rk-row { display: flex; gap: 12px; justify-content: space-between; padding: 9px 0; border-bottom: 1px solid rgba(128,128,128,.2); font-size: 14px; }
        .rk-row:last-child { border-bottom: 0; }
        .rk-row small { display: block; opacity: .65; font-size: 12.5px; }
        .rk-row .r { text-align: right; white-space: nowrap; font-size: 12.5px; opacity: .8; }
        .rk-empty { font-size: 13.5px; opacity: .65; }
    </style>

    <div class="rk-grid">
        <div class="rk-card"><div class="n">{{ $s['cafe'] }}</div><div class="l">Total cafe</div><div class="d">{{ $s['aktif'] }} aktif, {{ $s['nonaktif'] }} nonaktif</div></div>
        <div class="rk-card"><div class="n">{{ $s['baru7'] }}</div><div class="l">Cafe baru</div><div class="d">7 hari terakhir</div></div>
        <div class="rk-card"><div class="n">{{ $s['dipakai7'] }}</div><div class="l">Cafe dipakai</div><div class="d">ada transaksi 7 hari terakhir</div></div>
        <div class="rk-card {{ $s['belumPernah'] > 0 ? 'warn' : '' }}"><div class="n">{{ $s['belumPernah'] }}</div><div class="l">Belum pernah transaksi</div><div class="d">terdaftar tapi belum dipakai</div></div>
        <div class="rk-card"><div class="n">{{ $s['transaksiHariIni'] }}</div><div class="l">Transaksi hari ini</div><div class="d">{{ $s['transaksi7'] }} dalam 7 hari</div></div>
        <div class="rk-card"><div class="n">{{ $s['perangkat'] }}</div><div class="l">Perangkat masuk</div><div class="d">sesi tablet yang aktif</div></div>
        <div class="rk-card {{ $s['belumVerifikasi'] > 0 ? 'warn' : '' }}"><div class="n">{{ $s['belumVerifikasi'] }}</div><div class="l">Email belum diverifikasi</div><div class="d">daftar sendiri, belum memasukkan kode</div></div>
    </div>

    <div class="rk-two">
        <div class="rk-box">
            <h3>Perlu dihubungi</h3>
            <p class="sub">Daftar lebih dari 7 hari lalu, tetapi belum pernah ada transaksi.</p>
            @forelse ($this->perluDihubungi() as $c)
                <div class="rk-row">
                    <div>{{ $c->name }}<small>{{ $c->owner?->email ?? '-' }}</small></div>
                    <div class="r">daftar {{ $c->created_at->format('d M Y') }}</div>
                </div>
            @empty
                <div class="rk-empty">Tidak ada. Semua cafe yang aktif sudah pernah dipakai.</div>
            @endforelse
        </div>

        <div class="rk-box">
            <h3>Pendaftar terbaru</h3>
            <p class="sub">Delapan cafe yang paling baru mendaftar.</p>
            @forelse ($this->terbaru() as $c)
                <div class="rk-row">
                    <div>{{ $c->name }}<small>{{ $c->owner?->email ?? '-' }}</small></div>
                    <div class="r">{{ $c->created_at->format('d M Y') }}</div>
                </div>
            @empty
                <div class="rk-empty">Belum ada cafe.</div>
            @endforelse
        </div>
    </div>
</x-filament-panels::page>
