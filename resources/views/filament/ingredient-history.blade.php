@php
$type = [
'purchase' => 'Beli stok',
'purchase_cancel' => 'Batal beli',
'sale' => 'Terjual',
'opname' => 'Koreksi stok',
];
$fmt = fn ($n, $d = 2) => rtrim(rtrim(number_format((float) $n, $d, ',', '.'), '0'), ',');
$cancelled = $cancelled ?? [];
@endphp

<div style="font-size:13.5px">
    <p style="margin:0 0 12px; opacity:.75">
        Stok sekarang <b>{{ $fmt($ingredient->current_stock, 3) }} {{ $ingredient->unit }}</b>,
        harga rata-rata <b>Rp {{ $fmt($ingredient->cost_per_unit) }}/{{ $ingredient->unit }}</b>.
        Menampilkan 60 catatan terakhir. Penjelasan perubahan harga ada di kolom Keterangan.
        Pembelian yang salah dapat dibatalkan lewat tombol Batalkan pembelian pada baris bahan ini.
    </p>

    @if ($rows->isEmpty())
    <p style="opacity:.6">Belum ada catatan.</p>
    @else
    <div style="overflow:auto" role="region" aria-label="Riwayat stok {{ $ingredient->name }}" tabindex="0">
        <table style="width:100%; border-collapse:collapse">
            <caption style="position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap">
                Riwayat stok masuk, keluar, dan perubahan harga rata-rata {{ $ingredient->name }}
            </caption>
            <thead>
                <tr style="text-align:left; border-bottom:1px solid rgba(128,128,128,.35)">
                    <th scope="col" style="padding:6px 8px">Waktu</th>
                    <th scope="col" style="padding:6px 8px">Jenis</th>
                    <th scope="col" style="padding:6px 8px; text-align:right">Jumlah</th>
                    <th scope="col" style="padding:6px 8px; text-align:right">Harga/{{ $ingredient->unit }}</th>
                    <th scope="col" style="padding:6px 8px">Oleh</th>
                    <th scope="col" style="padding:6px 8px">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $r)
                @php
                $batal = $r->type === 'purchase' ? (float) ($cancelled[$r->id] ?? 0) : 0.0;
                $penuh = $batal > 0 && $batal >= (float) $r->quantity;
                @endphp
                <tr style="border-bottom:1px solid rgba(128,128,128,.18); vertical-align:top; {{ $penuh ? 'opacity:.6' : '' }}">
                    <td style="padding:6px 8px; white-space:nowrap">
                        <time datetime="{{ $r->created_at?->toIso8601String() }}">{{ $r->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }}</time>
                    </td>
                    <td style="padding:6px 8px">{{ $type[$r->type] ?? $r->type }}</td>
                    <td style="padding:6px 8px; text-align:right; white-space:nowrap; color: {{ $r->quantity < 0 ? '#b91c1c' : '#15803d' }}">
                        {{ $r->quantity > 0 ? '+' : '' }}{{ $fmt($r->quantity, 3) }}
                    </td>
                    <td style="padding:6px 8px; text-align:right; white-space:nowrap">Rp {{ $fmt($r->unit_cost) }}</td>
                    <td style="padding:6px 8px">{{ $users[$r->created_by] ?? '-' }}</td>
                    <td style="padding:6px 8px; opacity:.85">
                        @if ($batal > 0)
                        <b>{{ $penuh ? 'Dibatalkan seluruhnya.' : 'Dibatalkan sebagian (' . $fmt($batal, 3) . ' ' . $ingredient->unit . ').' }}</b>
                        @endif
                        {{ $r->note ?: ($r->type === 'sale' ? 'Pemakaian dari penjualan' : '') }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>