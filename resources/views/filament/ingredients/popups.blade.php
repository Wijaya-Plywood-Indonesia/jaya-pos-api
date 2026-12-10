@php
$b = $popup ? $this->bahan() : null;
$unit = $b?->unit ?? ($f['unit'] ?? 'g');
$satuan = match ($unit) { 'g' => ['1000' => 'kg', '1' => 'g'], 'ml' => ['1000' => 'liter', '1' => 'ml'], 'lainnya' => ['1' => 'satuan'], default => ['1' => $unit] };
$n = fn ($v) => number_format((float) $v, 2, ',', '.');
$judul = ['create' => 'Tambah Bahan Baru', 'edit' => 'Ubah Detail Bahan', 'restock' => 'Isi Stok', 'opname' => 'Stok Opname', 'cancel' => 'Batalkan / Retur Pembelian', 'delete' => 'Hapus Bahan'];
@endphp

<div x-data="{ pesan: '' }" x-on:toast.window="pesan = $event.detail.pesan; setTimeout(() => pesan = '', 3000)" x-on:keydown.escape.window="$wire.popup && $wire.tutup()">
    <div x-show="pesan" x-cloak x-text="pesan" class="fixed bottom-5 right-5 z-[70] bg-zinc-900 text-white text-sm px-4 py-3 rounded-lg shadow-lg"></div>
</div>

{{-- Drawer riwayat, tetap terbuka di belakang opname dan retur --}}
@if (in_array($popup, ['history', 'opname', 'cancel']))
@php
$rows = \App\Models\StockMovement::where('ingredient_id', $b->id)->latest('id')->limit(60)->get();
$users = \App\Models\User::whereIn('id', $rows->pluck('created_by')->filter())->pluck('name', 'id');
$batal = app(\App\Services\StockService::class)->cancelledMap($rows->where('type', 'purchase')->pluck('id'));
@endphp
<div class="fixed inset-0 z-50 bg-black/40 flex justify-end" wire:click.self="tutup" wire:key="drawer">
    <div class="anim-drawer bg-white w-full max-w-xl h-full shadow-2xl flex flex-col">
        <div class="p-5 border-b border-zinc-200 flex justify-between">
            <div>
                <h2 class="text-base font-semibold">Riwayat · {{ $b->name }}</h2>
                <p class="text-xs text-zinc-500">Stok: {{ $n($b->current_stock) }} {{ $unit }} · HPP: Rp {{ $n($b->cost_per_unit) }} / {{ $unit }}</p>
            </div>
            <button type="button" wire:click="tutup" class="text-zinc-400">✕</button>
        </div>
        <div class="px-5 py-3.5 bg-zinc-100 border-b border-zinc-200 flex items-center justify-between gap-3">
            <span class="text-xs text-zinc-600">Stok fisik berbeda dari catatan sistem?</span>
            <button type="button" wire:click="buka('opname', {{ $b->id }})" class="shadcn-btn-primary">Input Hasil Opname Fisik</button>
        </div>
        <div class="flex-1 overflow-y-auto p-5 space-y-3">
            @forelse ($rows as $m)
            @php $sisa = $m->quantity - ($batal[$m->id] ?? 0); @endphp
            <div class="shadcn-card p-4 space-y-2">
                <div class="flex justify-between text-xs">
                    <span><strong>{{ ['purchase' => 'Beli Stok', 'opname' => 'Stok Opname', 'purchase_cancel' => 'Retur / Batal', 'sale' => 'Penjualan'][$m->type] ?? $m->type }}</strong>
                        <span class="text-zinc-400">{{ $m->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} · {{ $users[$m->created_by] ?? '-' }}</span></span>
                    <strong class="{{ $m->quantity >= 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ $m->quantity >= 0 ? '+' : '' }}{{ $n($m->quantity) }} {{ $unit }}</strong>
                </div>
                <p class="text-xs text-zinc-600">Rp {{ $n($m->unit_cost) }} / {{ $unit }}</p>
                @if ($m->note) <p class="text-xs text-zinc-500 bg-zinc-50 p-2 rounded-md">{{ $m->note }}</p> @endif
                @if ($m->type === 'purchase' && $sisa > 0)
                <button type="button" wire:click="buka('cancel', {{ $b->id }}, {{ $m->id }})" class="btn-aksi bg-red-50 text-red-600 border-red-200">Batalkan / Retur</button>
                @endif
            </div>
            @empty
            <p class="text-center text-sm text-zinc-400 py-10">Belum ada riwayat transaksi.</p>
            @endforelse
        </div>
    </div>
</div>
@endif

@if ($popup && $popup !== 'history')
<div class="anim-fade fixed inset-0 z-[60] bg-black/40 flex items-center justify-center p-4" wire:click.self="tutup" wire:key="modal-{{ $popup }}">
    <form wire:submit="simpan" class="anim-modal bg-white border border-zinc-200 rounded-xl shadow-xl w-full max-w-md p-6 space-y-4 overflow-y-auto" style="max-height:90vh">
        <div class="flex justify-between border-b border-zinc-100 pb-3">
            <h2 class="text-base font-semibold tracking-tight">{{ $judul[$popup] }}{{ $b ? ' · ' . $b->name : '' }}</h2>
            <button type="button" wire:click="tutup" class="text-zinc-400">✕</button>
        </div>
        @if ($errors->any()) <p class="text-xs text-red-600">{{ $errors->first() }}</p> @endif

        @if (in_array($popup, ['create', 'edit']))
        <label class="block text-sm font-medium">Nama Bahan *<input wire:model="f.name" class="shadcn-input"></label>
        @if ($popup === 'create')
        <label class="block text-sm font-medium">Satuan Pakai di Resep *
            <select wire:model.live="f.unit" class="shadcn-input">
                @foreach (['g' => 'Gram (g)', 'ml' => 'Mililiter (ml)', 'pcs' => 'Pcs', 'porsi' => 'Porsi', 'lembar' => 'Lembar', 'lainnya' => 'Lainnya'] as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach
            </select></label>
        @if ($unit === 'lainnya') <input wire:model="f.unit_lain" placeholder="Nama satuan" class="shadcn-input"> @endif
        @endif
        @endif

        @if ($popup === 'delete')
        <p class="text-sm text-zinc-500">Yakin ingin menghapus "{{ $b->name }}" dari daftar?</p>
        @else
        @if (in_array($popup, ['create', 'edit']))
        <label class="block text-sm font-medium">Batas Stok Menipis<input type="number" step="any" min="0" wire:model="f.min" class="shadcn-input"></label>
        @endif
        @if ($popup !== 'edit')
        <label class="block text-sm font-medium">{{ ['create' => 'Jumlah Stok Awal (opsional)', 'restock' => 'Jumlah Pembelian *', 'opname' => 'Hasil Hitung Fisik *', 'cancel' => 'Jumlah Diretur *'][$popup] }}
            <input type="number" step="any" min="0" wire:model.live.debounce.300ms="f.qty" class="shadcn-input"></label>
        @endif
        <label class="block text-xs text-zinc-500">Satuan untuk angka di atas
            <select wire:model.live="f.mult" class="shadcn-input">@foreach ($satuan as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach</select></label>
        @endif

        @if (in_array($popup, ['create', 'edit']))
        <label class="flex gap-2 text-sm"><input type="checkbox" wire:model="f.sweet"> Bahan Pemanis (Gula / Sirup)</label>
        @endif
        @if ($popup === 'create')
        <label class="block text-sm font-medium">Total Harga Beli (Rp)<input type="number" step="any" min="0" wire:model="f.total" class="shadcn-input"></label>
        @endif
        @if ($popup === 'restock')
        <select wire:model.live="f.mode" class="shadcn-input">
            <option value="per_unit">Harga per {{ $satuan[$f['mult']] ?? $unit }}</option>
            <option value="total">Total Nota</option>
        </select>
        <input type="number" step="any" min="0" wire:model="f.price" placeholder="Rp (kosongkan jika harga sama)" class="shadcn-input">
        @endif
        @if (in_array($popup, ['restock', 'opname']) && is_numeric($f['qty']))
        @php $baru = (float) $f['qty'] * (float) $f['mult']; @endphp
        <p class="text-xs p-3 rounded-lg bg-zinc-50 border border-zinc-200">
            {{ $popup === 'restock' ? 'Total stok menjadi ' . $n($b->current_stock + $baru) : 'Selisih ' . $n($baru - $b->current_stock) }} {{ $unit }}
        </p>
        @endif
        @if (in_array($popup, ['restock', 'opname', 'cancel']))
        <input wire:model="f.note" placeholder="{{ $popup === 'restock' ? 'Catatan (opsional)' : 'Alasan *' }}" class="shadcn-input">
        @endif

        <div class="flex justify-end gap-2 pt-2 border-t border-zinc-100">
            <button type="button" wire:click="tutup" class="shadcn-btn-outline">Batal</button>
            <button type="submit" wire:loading.attr="disabled" class="{{ in_array($popup, ['delete', 'cancel']) ? 'bg-red-600 text-white text-sm px-4 py-2 rounded-lg' : 'shadcn-btn-primary' }}">{{ $popup === 'delete' ? 'Ya, Hapus' : 'Simpan' }}</button>
        </div>
    </form>
</div>
@endif