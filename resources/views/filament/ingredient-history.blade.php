@php
    $type = ['purchase' => 'Beli stok', 'sale' => 'Terjual', 'opname' => 'Koreksi stok'];
    $fmt = fn ($n, $d = 2) => rtrim(rtrim(number_format((float) $n, $d, ',', '.'), '0'), ',');
@endphp

<div style="font-size:13.5px">
    <p style="margin:0 0 12px; opacity:.75">
        Stok sekarang <b>{{ $fmt($ingredient->current_stock, 3) }} {{ $ingredient->unit }}</b>,
        harga rata-rata <b>Rp {{ $fmt($ingredient->cost_per_unit) }}/{{ $ingredient->unit }}</b>.
        Menampilkan 60 catatan terakhir. Penjelasan perubahan harga ada di kolom Keterangan.
    </p>

    @if ($rows->isEmpty())
        <p style="opacity:.6">Belum ada catatan.</p>
    @else
        <div style="overflow:auto">
            <table style="width:100%; border-collapse:collapse">
                <thead>
                    <tr style="text-align:left; border-bottom:1px solid rgba(128,128,128,.35)">
                        <th style="padding:6px 8px">Waktu</th>
                        <th style="padding:6px 8px">Jenis</th>
                        <th style="padding:6px 8px; text-align:right">Jumlah</th>
                        <th style="padding:6px 8px; text-align:right">Harga/{{ $ingredient->unit }}</th>
                        <th style="padding:6px 8px">Oleh</th>
                        <th style="padding:6px 8px">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $r)
                        <tr style="border-bottom:1px solid rgba(128,128,128,.18); vertical-align:top">
                            <td style="padding:6px 8px; white-space:nowrap">{{ $r->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }}</td>
                            <td style="padding:6px 8px">{{ $type[$r->type] ?? $r->type }}</td>
                            <td style="padding:6px 8px; text-align:right; white-space:nowrap; color: {{ $r->quantity < 0 ? '#b91c1c' : '#15803d' }}">
                                {{ $r->quantity > 0 ? '+' : '' }}{{ $fmt($r->quantity, 3) }}
                            </td>
                            <td style="padding:6px 8px; text-align:right; white-space:nowrap">Rp {{ $fmt($r->unit_cost) }}</td>
                            <td style="padding:6px 8px">{{ $users[$r->created_by] ?? '-' }}</td>
                            <td style="padding:6px 8px; opacity:.85">{{ $r->note ?: ($r->type === 'sale' ? 'Pemakaian dari penjualan' : '') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
