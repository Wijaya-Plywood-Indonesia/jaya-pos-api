<x-filament-panels::page>
    @php($s = $this->summary())

    <div class="jaya-card" style="max-width: 360px">
        <label class="jaya-mu" style="display:block; margin-bottom:6px; font-weight:600">Pilih menu</label>
        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="productId">
                @foreach ($this->products() as $p)
                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </div>

    @if ($s)
        <div class="jaya-stats">
            <div class="jaya-card"><span class="jaya-mu">Harga jual</span><b>Rp {{ $this->rp($s['product']->price) }}</b></div>
            <div class="jaya-card"><span class="jaya-mu">HPP</span><b>Rp {{ $this->rp($s['hpp']) }}</b></div>
            <div class="jaya-card">
                <span class="jaya-mu">Margin</span>
                <b style="color: {{ $s['margin'] < 50 ? '#d7263d' : '#14b8a6' }}">{{ number_format($s['margin'], 0) }}%</b>
            </div>
        </div>

        <div class="jaya-card">
            <div class="jaya-tw">
                <table class="jaya-table">
                    <thead>
                        <tr><th>Bahan</th><th>Takaran</th><th>Harga/satuan</th><th>Biaya</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($s['rows'] as $row)
                            @php($cost = $row->ingredient?->cost_per_unit ?? 0)
                            @php($unit = $row->ingredient?->unit)
                            @php($removed = (bool) $row->ingredient?->trashed())
                            <tr wire:key="recipe-{{ $row->id }}">
                                <td class="m">
                                    {{ $row->ingredient?->name ?? '(bahan tidak ditemukan)' }}
                                    @if ($removed)
                                        <span style="font-size:11.5px; font-weight:700; color:#b45309; background:rgba(217,119,6,.15); border-radius:999px; padding:2px 8px; margin-left:6px">sudah dihapus dari Daftar Bahan</span>
                                    @endif
                                </td>
                                <td>{{ (float) $row->quantity }} {{ $unit }}</td>
                                <td>Rp {{ $this->rp($cost) }}/{{ $unit }}</td>
                                <td>Rp {{ $this->rp($row->quantity * $cost) }}</td>
                                <td style="text-align:right; white-space:nowrap">
                                    @if (! $removed && $row->ingredient)
                                        <x-filament::link tag="button" color="gray" wire:click="mountAction('editRow', { recipe: {{ $row->id }} })">Ubah</x-filament::link>
                                        &nbsp;&nbsp;
                                    @endif
                                    <x-filament::link tag="button" color="danger" wire:click="removeRow({{ $row->id }})"
                                        wire:confirm="Hapus bahan ini dari resep?">Hapus</x-filament::link>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="jaya-mu">Belum ada resep untuk menu ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <form wire:submit="addRow" class="jaya-addrow">
                <div>
                    {{-- Pilihan bahan yang bisa dicari: ketik sebagian nama untuk menyaring --}}
                    <div wire:ignore
                         x-data="{
                            open: false, q: '', sel: null,
                            items: @js($this->ingredients()->map(fn ($i) => ['id' => $i->id, 'label' => $i->name . ' (' . $i->unit . ')'])->values()),
                            get list() { const s = this.q.trim().toLowerCase(); return s ? this.items.filter(i => i.label.toLowerCase().includes(s)) : this.items; },
                            pick(i) { this.sel = i; this.q = ''; this.open = false; $wire.set('ingredientId', i.id); },
                            toggle() { this.open = !this.open; if (this.open) this.$nextTick(() => this.$refs.cari.focus()); }
                         }"
                         x-init="$wire.\$watch('ingredientId', v => { if (!v) sel = null })"
                         x-on:click.outside="open = false"
                         x-on:keydown.escape="open = false"
                         style="position:relative; min-width:230px">
                        <button type="button" x-on:click="toggle()"
                                style="width:100%; display:flex; justify-content:space-between; align-items:center; gap:8px; text-align:left; padding:8px 12px; border-radius:8px; border:1px solid rgba(128,128,128,.4); background:#fff; font-size:14px; cursor:pointer; {{ $errors->has('ingredientId') ? 'border-color:#d7263d;' : '' }}">
                            <span x-text="sel ? sel.label : 'Pilih bahan...'" :style="sel ? '' : 'opacity:.55'"></span>
                            <svg width="14" height="14" viewBox="0 0 20 20" fill="currentColor" style="opacity:.6"><path d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z"/></svg>
                        </button>
                        <div x-show="open" x-cloak
                             style="position:absolute; z-index:30; left:0; right:0; margin-top:4px; background:#fff; border:1px solid rgba(128,128,128,.4); border-radius:8px; box-shadow:0 8px 24px rgba(0,0,0,.12); padding:6px">
                            <input type="text" x-ref="cari" x-model="q" placeholder="Cari bahan..."
                                   style="width:100%; padding:7px 10px; border-radius:6px; border:1px solid rgba(128,128,128,.4); font-size:14px; margin-bottom:6px; outline:none">
                            <div style="max-height:220px; overflow:auto">
                                <template x-for="i in list" :key="i.id">
                                    <div x-on:click="pick(i)" x-text="i.label"
                                         style="padding:7px 10px; border-radius:6px; cursor:pointer; font-size:14px"
                                         onmouseover="this.style.background='rgba(215,38,61,.08)'" onmouseout="this.style.background=''"></div>
                                </template>
                                <div x-show="list.length === 0" style="padding:8px 10px; font-size:13px; opacity:.6">Bahan tidak ditemukan.</div>
                            </div>
                        </div>
                    </div>
                    @error('ingredientId') <p class="jaya-mu" style="color:#d7263d">{{ $message }}</p> @enderror
                </div>
                <div>
                    <x-filament::input.wrapper :valid="! $errors->has('quantity')">
                        <x-filament::input type="number" step="any" min="0" placeholder="Takaran" wire:model="quantity" />
                    </x-filament::input.wrapper>
                    @error('quantity') <p class="jaya-mu" style="color:#d7263d">{{ $message }}</p> @enderror
                </div>
                <x-filament::button type="submit" color="gray">+ Bahan</x-filament::button>
            </form>
        </div>
    @else
        <div class="jaya-card jaya-mu">Belum ada menu. Tambahkan menu dulu di Katalog, lalu atur resepnya di sini.</div>
    @endif
</x-filament-panels::page>
