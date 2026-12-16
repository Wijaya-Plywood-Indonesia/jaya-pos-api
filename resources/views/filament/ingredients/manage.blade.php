<x-filament-panels::page>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/bahan-ui.css') }}?v=3">
    <style>
        /* Pastikan kontainer bawaan Filament & bahan-scope melebar penuh 100% */
        .fi-main-ctn,
        .fi-page,
        .bahan-scope {
            max-width: 100% !important;
            width: 100% !important;
            overflow-x: clip;
        }

        /* Responsif lintas breakpoint (Mobile < 640px, Tablet 640px-1023px, Desktop >= 1024px) */
        .bahan-scope .shadcn-input {
            min-width: 0;
            width: 100%;
        }

        /* Tabel responsif: Mobile stacked row, Tablet ringkas, Desktop penuh */
        .bahan-scope .bahan-table {
            width: 100%;
            border-collapse: collapse;
        }

        @media (max-width: 639.98px) {
            .bahan-scope .bahan-table thead {
                display: none;
            }

            .bahan-scope .bahan-table tbody {
                display: flex;
                flex-direction: column;
                gap: 0.75rem;
                padding: 0.75rem;
                background-color: #fafafa;
            }

            .bahan-scope .bahan-table tbody tr {
                display: flex;
                flex-direction: column;
                gap: 0.625rem;
                padding: 0.875rem;
                background-color: #ffffff;
                border: 1px solid #e4e4e7;
                border-radius: 0.75rem;
            }

            .bahan-scope .bahan-table tbody td {
                padding: 0 !important;
                border: 0 !important;
                text-align: left !important;
                white-space: normal !important;
            }

            .bahan-scope .bahan-table tbody td[data-label]::before {
                content: attr(data-label);
                display: block;
                font-size: 0.6875rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                color: #71717a;
                margin-bottom: 0.125rem;
            }

            .bahan-scope .bahan-table tbody td.bahan-cell-meta {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.75rem;
                padding-top: 0.5rem !important;
                border-top: 1px solid #f4f4f5 !important;
            }

            .bahan-scope .bahan-table tbody td.bahan-cell-status {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding-top: 0.375rem !important;
            }

            .bahan-scope .bahan-table tbody td.bahan-cell-status::before {
                margin-bottom: 0;
            }

            .bahan-scope .bahan-table tbody td.bahan-cell-actions {
                padding-top: 0.625rem !important;
                border-top: 1px solid #f4f4f5 !important;
            }

            .bahan-scope .bahan-table tbody td.bahan-cell-actions::before {
                display: none;
            }

            .bahan-scope .bahan-row-actions {
                display: flex !important;
                flex-wrap: wrap;
                align-items: center;
                justify-content: flex-start !important;
                gap: 0.375rem;
            }

            .bahan-scope .bahan-row-actions .bahan-action-main {
                flex: 1 1 calc(50% - 0.25rem);
                justify-content: center;
            }

            .bahan-scope .bahan-row-actions .bahan-action-icon {
                flex: 1 1 auto;
                width: auto !important;
                padding-left: 0.625rem;
                padding-right: 0.625rem;
            }
        }

        @media (min-width: 640px) and (max-width: 1023.98px) {

            .bahan-scope .bahan-table th,
            .bahan-scope .bahan-table td {
                padding-left: 0.75rem !important;
                padding-right: 0.75rem !important;
            }

            .bahan-scope .bahan-row-actions .bahan-action-main {
                padding-left: 0.625rem !important;
                padding-right: 0.625rem !important;
            }
        }

        @media (max-width: 639.98px) {
            .bahan-scope .modal-backdrop {
                padding: 0.75rem;
            }

            .bahan-scope .modal-panel {
                padding: 1rem !important;
                border-radius: 0.75rem;
                max-height: calc(100dvh - 1.5rem);
            }

            .bahan-scope #historyDrawer {
                padding: 0;
            }

            .bahan-scope #historyDrawer .drawer-panel {
                width: 100%;
                max-width: 100%;
                border-left: 0;
            }

            .bahan-scope #drawer_filter_bar {
                flex-wrap: nowrap;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
                padding-bottom: 2px;
            }

            .bahan-scope #drawer_filter_bar::-webkit-scrollbar {
                display: none;
            }

            .bahan-scope #drawer_filter_bar .filter-tab {
                flex-shrink: 0;
            }
        }

        @media (min-width: 640px) and (max-width: 1023.98px) {
            .bahan-scope #historyDrawer .drawer-panel {
                max-width: 34rem;
            }
        }

        @keyframes bahan-spin {
            to {
                transform: rotate(360deg);
            }
        }

        .bahan-spinner {
            width: 0.95rem;
            height: 0.95rem;
            flex-shrink: 0;
            animation: bahan-spin 0.7s linear infinite;
        }

        @keyframes bahan-shimmer {
            from {
                background-position: 100% 0;
            }

            to {
                background-position: 0 0;
            }
        }

        .sk-status {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8rem;
            font-weight: 500;
            color: #52525b;
        }

        .sk-card {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            padding: 1rem;
            background: #fff;
            border: 1px solid #e4e4e7;
            border-radius: 0.75rem;
        }

        .sk-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }

        .sk {
            display: block;
            height: 0.875rem;
            border-radius: 0.375rem;
            background: linear-gradient(90deg, #d4d4d8 35%, #f4f4f5 50%, #d4d4d8 65%);
            background-size: 300% 100%;
            animation: bahan-shimmer 1.3s linear infinite;
        }

        @media (prefers-reduced-motion: reduce) {
            .sk {
                animation: none;
            }
        }
    </style>

    <div class="bahan-scope w-full" wire:ignore>
        @verbatim
        <!-- Container Utama Full Width -->
        <div class="w-full space-y-4 sm:space-y-6">

            <!-- Header Halaman -->
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 sm:gap-4 border-b border-zinc-200/80 pb-4 sm:pb-5">
                <div class="min-w-0">
                    <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-zinc-950 mt-0.5">Daftar Bahan</h1>
                </div>
                <div class="shrink-0">
                    <button type="button" onclick="openCreateModal()" class="shadcn-btn-primary gap-1.5 w-full sm:w-auto justify-center">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>Tambah Bahan Baru</span>
                    </button>
                </div>
            </div>

            <!-- Ringkasan Metrik (Pure Typography) -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                <div class="shadcn-card p-4 sm:p-5 min-w-0">
                    <p class="text-xs font-medium text-zinc-500">Total Item Bahan</p>
                    <p class="text-xl sm:text-2xl font-semibold tracking-tight text-zinc-950 mt-1.5 tabular break-words" id="stat-total">0</p>
                    <p class="text-xs text-zinc-400 mt-1">Terdaftar di katalog resep</p>
                </div>
                <div class="shadcn-card p-4 sm:p-5 min-w-0">
                    <p class="text-xs font-medium text-zinc-500">Stok Menipis / Habis</p>
                    <p class="text-xl sm:text-2xl font-semibold tracking-tight text-amber-600 mt-1.5 tabular break-words" id="stat-low">0</p>
                    <p class="text-xs text-zinc-400 mt-1">Perlu pengisian ulang segera</p>
                </div>
                <div class="shadcn-card p-4 sm:p-5 min-w-0">
                    <p class="text-xs font-medium text-zinc-500">Estimasi Nilai Aset Stok</p>
                    <p class="text-xl sm:text-2xl font-semibold tracking-tight text-zinc-950 mt-1.5 tabular break-words" id="stat-value">Rp 0</p>
                    <p class="text-xs text-zinc-400 mt-1">Berdasarkan HPP rata-rata berjalan</p>
                </div>
            </div>

            <!-- Tabel Utama -->
            <div class="shadcn-card overflow-hidden">
                <div class="p-3.5 sm:p-4 border-b border-zinc-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white">
                    <div class="relative w-full sm:w-80 md:w-96">
                        <input type="text" id="searchInput" onkeyup="renderTable()" placeholder="Cari nama bahan..." class="shadcn-input pr-10">
                        <kbd id="searchShortcutBadge" onclick="document.getElementById('searchInput').focus()" title="Tekan tombol / pada keyboard untuk mencari" class="cursor-pointer absolute right-2.5 top-1/2 -translate-y-1/2 inline-flex items-center justify-center h-5 min-w-[20px] px-1.5 text-[11px] font-mono font-medium text-zinc-500 bg-zinc-100 border border-zinc-200 rounded shadow-[0_1px_0_rgba(0,0,0,0.05)] select-none">/</kbd>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="bahan-table text-left border-collapse">
                        <thead>
                            <tr class="border-b border-zinc-200 bg-zinc-50/70 text-[11px] font-semibold text-zinc-500 uppercase tracking-wider">
                                <th class="py-3 px-4">Nama Bahan</th>
                                <th class="py-3 px-4">Stok Tersedia</th>
                                <th class="py-3 px-4">Harga Rata-Rata (HPP)</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody" class="divide-y divide-zinc-200 text-sm"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ===================================================================== -->
        <!-- MODAL 1: TAMBAH BAHAN BARU (Dengan Konversi Satuan & Stok Awal)       -->
        <!-- ===================================================================== -->
        <div id="createModal" onclick="if(event.target===this) closeModal('createModal')" class="modal-backdrop fixed inset-0 z-50 bg-black/40 backdrop-blur-[1px] flex items-center justify-center p-4">
            <div class="modal-panel bg-white border border-zinc-200 rounded-xl shadow-xl w-full max-w-lg p-5 sm:p-6 space-y-5 max-h-[90dvh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3 border-b border-zinc-100 pb-3">
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold tracking-tight text-zinc-950">Tambah Bahan Baru</h2>
                        <p class="text-xs text-zinc-500 mt-0.5">Pisahkan satuan takaran resep dengan satuan beli di pasar.</p>
                    </div>
                    <button type="button" onclick="closeModal('createModal')" title="Tutup" class="text-zinc-400 hover:text-zinc-800 p-1.5 rounded-lg hover:bg-zinc-100 transition shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form onsubmit="handleCreateIngredient(event)" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-zinc-800 mb-1">Nama Bahan <span class="text-red-500">*</span></label>
                        <input type="text" id="new_name" required placeholder="Contoh: Beras Pandan Wangi, Susu UHT" class="shadcn-input" oninput="checkSweetener(this.value)">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="min-w-0">
                            <label class="block text-sm font-medium text-zinc-800 mb-1">Satuan Pakai di Resep <span class="text-red-500">*</span></label>
                            <select id="new_unit" class="shadcn-input bg-white" onchange="updateCreatePreview()">
                                <option value="g">Gram (g)</option>
                                <option value="ml">Mililiter (ml)</option>
                                <option value="pcs">Pcs</option>
                                <option value="porsi">Porsi</option>
                                <option value="lembar">Lembar</option>
                            </select>
                        </div>
                        <div class="min-w-0">
                            <label class="block text-sm font-medium text-zinc-800 mb-1">Batas Stok Menipis</label>
                            <div class="flex min-w-0">
                                <input type="number" step="any" min="0" id="new_min" value="1" class="shadcn-input rounded-r-none tabular">
                                <select id="new_min_mult" class="border border-l-0 border-zinc-200 rounded-r-lg bg-zinc-50 px-2.5 text-xs font-medium text-zinc-700 outline-hidden shrink-0">
                                    <option value="1000">kg</option>
                                    <option value="1">g</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <label class="flex items-start gap-2.5 p-3 rounded-lg border border-zinc-200 bg-zinc-50/50 cursor-pointer">
                        <input type="checkbox" id="new_sweetener" class="mt-0.5 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900 shrink-0">
                        <div class="min-w-0">
                            <span class="block text-sm font-medium text-zinc-800">Bahan Pemanis (Gula / Sirup)</span>
                            <span class="block text-xs text-zinc-500">Otomatis berkurang saat kasir memilih opsi Less Sugar / No Sugar.</span>
                        </div>
                    </label>

                    <!-- Card Terpisah untuk Isi Stok Awal (Opsional) -->
                    <div class="rounded-xl border border-zinc-200 bg-zinc-50/70 p-3.5 sm:p-4 space-y-3 shadow-2xs">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-zinc-200/70">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-semibold text-zinc-900">Isi Stok Awal</span>
                                <span class="inline-flex items-center rounded-full bg-zinc-200/80 px-2 py-0.5 text-[10px] font-medium text-zinc-600">Opsional</span>
                            </div>
                            <span class="text-[11px] text-zinc-500">Bisa dibeli dalam kg / liter</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="min-w-0">
                                <label class="block text-xs font-medium text-zinc-700 mb-1">Jumlah Stok Awal</label>
                                <div class="flex min-w-0">
                                    <input type="number" step="any" min="0" id="new_init_qty" placeholder="0" class="shadcn-input bg-white rounded-r-none tabular" oninput="updateCreatePreview()">
                                    <select id="new_buy_unit" class="border border-l-0 border-zinc-200 rounded-r-lg bg-zinc-100 px-2.5 text-xs font-medium text-zinc-700 outline-hidden shrink-0" onchange="updateCreatePreview()">
                                        <option value="1000">kg</option>
                                        <option value="1">g</option>
                                    </select>
                                </div>
                            </div>
                            <div class="min-w-0">
                                <label class="block text-xs font-medium text-zinc-700 mb-1">Total Harga Beli (Rp)</label>
                                <input type="number" step="any" min="0" id="new_init_total" placeholder="Contoh: 145000" class="shadcn-input bg-white tabular" oninput="updateCreatePreview()">
                            </div>
                        </div>
                        <div id="create_calc_box" class="hidden p-2.5 rounded-lg bg-white border border-zinc-200 text-xs text-zinc-600 tabular break-words"></div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-2 border-t border-zinc-100">
                        <button type="button" onclick="closeModal('createModal')" class="shadcn-btn-outline justify-center">Batal</button>
                        <button type="submit" class="shadcn-btn-primary justify-center">Simpan Bahan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ===================================================================== -->
        <!-- MODAL 2: ISI STOK (Pembelian Baru dalam Satuan Beli / Total Nota)     -->
        <!-- ===================================================================== -->
        <div id="restockModal" onclick="if(event.target===this) closeModal('restockModal')" class="modal-backdrop fixed inset-0 z-50 bg-black/40 backdrop-blur-[1px] flex items-center justify-center p-4">
            <div class="modal-panel bg-white border border-zinc-200 rounded-xl shadow-xl w-full max-w-md p-5 sm:p-6 space-y-4 max-h-[90dvh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3 border-b border-zinc-100 pb-3">
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold tracking-tight text-zinc-950 break-words" id="restock_title">Isi Stok</h2>
                        <p class="text-xs text-zinc-500 mt-0.5 tabular break-words" id="restock_subtitle">-</p>
                    </div>
                    <button type="button" onclick="closeModal('restockModal')" title="Tutup" class="text-zinc-400 hover:text-zinc-800 p-1.5 rounded-lg hover:bg-zinc-100 transition shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form onsubmit="handleRestockSubmit(event)" class="space-y-4">
                    <input type="hidden" id="restock_id">
                    <input type="hidden" id="restock_price_mode" value="total">

                    <div>
                        <label class="block text-sm font-medium text-zinc-800 mb-1">Jumlah Pembelian <span class="text-red-500">*</span></label>
                        <div class="flex min-w-0">
                            <input type="number" step="any" min="0.001" required id="restock_qty" placeholder="Contoh: 10" class="shadcn-input rounded-r-none tabular" oninput="updateRestockPreview()">
                            <select id="restock_mult" class="border border-l-0 border-zinc-200 rounded-r-lg bg-zinc-100 px-2.5 sm:px-3 text-sm font-medium text-zinc-700 outline-hidden shrink-0" onchange="updateRestockPreview()">
                                <option value="1000">kg</option>
                                <option value="1">g</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <div class="space-y-2">
                            <div class="grid grid-cols-2 p-1 rounded-lg bg-zinc-100 border border-zinc-200/80 text-xs font-medium">
                                <button type="button" id="mode_per_unit" onclick="setPriceMode('per_unit')" class="py-1.5 px-2 sm:px-3 rounded-md text-zinc-500 hover:text-zinc-900 transition truncate">
                                    Harga per Satuan
                                </button>
                                <button type="button" id="mode_total" onclick="setPriceMode('total')" class="py-1.5 px-2 sm:px-3 rounded-md bg-white text-zinc-900 shadow-xs transition truncate">
                                    Total Nota (Struk)
                                </button>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-zinc-800 mb-1" id="restock_price_label">Total Nota / Struk (Rp)</label>
                                <div class="flex min-w-0">
                                    <span class="inline-flex items-center px-2.5 sm:px-3 rounded-l-lg border border-r-0 border-zinc-200 bg-zinc-50 text-sm text-zinc-500 shrink-0">Rp</span>
                                    <input type="number" step="any" min="0" id="restock_price_input" placeholder="0 (kosongkan jika harga sama)" class="shadcn-input rounded-none tabular" oninput="updateRestockPreview()">
                                    <select id="restock_unit_mult" class="border border-l-0 border-zinc-200 rounded-r-lg bg-zinc-100 px-2 sm:px-2.5 text-xs font-medium text-zinc-700 outline-hidden shrink-0" onchange="updateRestockPreview()">
                                        <option value="1000">per kg</option>
                                        <option value="1">per g</option>
                                    </select>
                                    <span id="restock_total_badge" class="hidden items-center px-2.5 sm:px-3 rounded-r-lg border border-l-0 border-zinc-200 bg-zinc-100 text-xs font-medium text-zinc-600 shrink-0">
                                        Total Nota
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="restock_preview" class="hidden p-3 rounded-lg bg-zinc-50 border border-zinc-200 text-xs text-zinc-700 space-y-1 tabular break-words"></div>

                    <div>
                        <label class="block text-sm font-medium text-zinc-800 mb-1">Catatan (Opsional)</label>
                        <input type="text" id="restock_note" placeholder="Contoh: Beli di agen pasar" class="shadcn-input">
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-2 border-t border-zinc-100">
                        <button type="button" onclick="closeModal('restockModal')" class="shadcn-btn-outline justify-center">Batal</button>
                        <button type="submit" class="shadcn-btn-primary justify-center">Simpan Stok Masuk</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ===================================================================== -->
        <!-- DRAWER: RIWAYAT, AUDIT HARGA, RETUR & STOK OPNAME                     -->
        <!-- ===================================================================== -->
        <div id="historyDrawer" onclick="if(event.target===this) closeDrawer()" class="modal-backdrop fixed inset-0 z-50 bg-black/40 backdrop-blur-[1px] flex justify-end">
            <div class="drawer-panel bg-white w-full max-w-xl h-full shadow-2xl border-l border-zinc-200 flex flex-col">
                <div class="p-4 sm:p-5 border-b border-zinc-200 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold tracking-tight text-zinc-950 break-words" id="drawer_title">Riwayat & Audit</h2>
                        <p class="text-xs text-zinc-500 mt-0.5 tabular break-words" id="drawer_summary">-</p>
                    </div>
                    <button type="button" onclick="closeDrawer()" title="Tutup" class="text-zinc-400 hover:text-zinc-800 p-1.5 rounded-lg hover:bg-zinc-100 transition shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Bar Aksi Stok Opname -->
                <div class="px-4 sm:px-5 py-3.5 bg-zinc-100/80 border-b border-zinc-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3">
                    <div class="text-xs text-zinc-600">
                        Stok fisik berbeda dari catatan sistem?
                    </div>
                    <button type="button" onclick="openOpnameModal()" class="inline-flex items-center justify-center gap-2 rounded-lg text-sm font-medium px-4 py-2.5 bg-zinc-900 text-white hover:bg-zinc-800 shadow-xs transition shrink-0 w-full sm:w-auto">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                        </svg>
                        <span>Input Hasil Opname Fisik</span>
                    </button>
                </div>

                <!-- Bar Filter Riwayat (Beli Stok, Stok Opname, Diedit, Dibatalkan) -->
                <div class="px-4 sm:px-5 py-2.5 bg-white border-b border-zinc-200 flex flex-wrap items-center justify-between gap-2 shrink-0">
                    <div id="drawer_filter_bar" class="flex flex-wrap items-center gap-1.5 w-full">
                        <button type="button" data-filter="all" onclick="setHistoryFilter('all')" class="filter-tab inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-zinc-900 text-white border border-zinc-900 transition">
                            <span>Semua</span>
                            <span id="count-all" class="px-1.5 py-0.2 rounded text-[11px] font-semibold bg-white/20 text-white tabular">0</span>
                        </button>
                        <button type="button" data-filter="purchase" onclick="setHistoryFilter('purchase')" class="filter-tab inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-zinc-50 text-zinc-600 border border-zinc-200 hover:bg-zinc-100 hover:text-zinc-900 transition">
                            <span>Beli Stok</span>
                            <span id="count-purchase" class="px-1.5 py-0.2 rounded text-[11px] font-semibold bg-zinc-200/70 text-zinc-700 tabular">0</span>
                        </button>
                        <button type="button" data-filter="opname" onclick="setHistoryFilter('opname')" class="filter-tab inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-zinc-50 text-zinc-600 border border-zinc-200 hover:bg-zinc-100 hover:text-zinc-900 transition">
                            <span>Stok Opname</span>
                            <span id="count-opname" class="px-1.5 py-0.2 rounded text-[11px] font-semibold bg-zinc-200/70 text-zinc-700 tabular">0</span>
                        </button>
                        <button type="button" data-filter="edited" onclick="setHistoryFilter('edited')" class="filter-tab inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-zinc-50 text-zinc-600 border border-zinc-200 hover:bg-zinc-100 hover:text-zinc-900 transition">
                            <span>Diedit</span>
                            <span id="count-edited" class="px-1.5 py-0.2 rounded text-[11px] font-semibold bg-zinc-200/70 text-zinc-700 tabular">0</span>
                        </button>
                        <button type="button" data-filter="cancelled" onclick="setHistoryFilter('cancelled')" class="filter-tab inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-zinc-50 text-zinc-600 border border-zinc-200 hover:bg-zinc-100 hover:text-zinc-900 transition">
                            <span>Dibatalkan</span>
                            <span id="count-cancelled" class="px-1.5 py-0.2 rounded text-[11px] font-semibold bg-zinc-200/70 text-zinc-700 tabular">0</span>
                        </button>
                    </div>
                </div>

                <!-- Daftar Kartu Mutasi & Jejak Revisi / Retur -->
                <div id="drawer_list" class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-3 bg-zinc-50/40"></div>
            </div>
        </div>

        <!-- ===================================================================== -->
        <!-- MODAL 3: KOREKSI PEMBELIAN (Edit Kuantitas & Harga / Total Nota)      -->
        <!-- ===================================================================== -->
        <div id="editPriceModal" onclick="if(event.target===this) closeModal('editPriceModal')" class="modal-backdrop fixed inset-0 z-[60] bg-black/50 backdrop-blur-[1px] flex items-center justify-center p-4">
            <div class="modal-panel bg-white border border-zinc-200 rounded-xl shadow-xl w-full max-w-md p-5 sm:p-6 space-y-4 max-h-[90dvh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3 border-b border-zinc-100 pb-3">
                    <div class="min-w-0">
                        <h3 class="text-base font-semibold text-zinc-900">Koreksi Transaksi Pembelian</h3>
                        <p class="text-xs text-zinc-500 mt-0.5">Perbaiki jumlah pembelian dan/atau harga sesuai nota fisik.</p>
                    </div>
                    <button type="button" onclick="closeModal('editPriceModal')" title="Tutup" class="text-zinc-400 hover:text-zinc-800 p-1.5 rounded-lg hover:bg-zinc-100 transition shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form onsubmit="handleSaveCorrectedPrice(event)" class="space-y-4">
                    <input type="hidden" id="edit_mov_id">
                    <input type="hidden" id="edit_mov_mode" value="total">

                    <div class="p-3 rounded-lg bg-zinc-50 border border-zinc-200 text-xs space-y-1.5 tabular">
                        <div class="flex flex-wrap justify-between gap-1">
                            <span class="text-zinc-500">Waktu Transaksi:</span>
                            <span class="font-medium text-zinc-900 text-right" id="edit_mov_info">-</span>
                        </div>
                        <div class="flex flex-wrap justify-between gap-1">
                            <span class="text-zinc-500">Tercatat Sebelumnya:</span>
                            <span class="font-medium text-red-600 line-through text-right" id="edit_mov_old_price">-</span>
                        </div>
                    </div>

                    <!-- Input Koreksi Kuantitas Pembelian -->
                    <div>
                        <label class="block text-sm font-medium text-zinc-800 mb-1">Jumlah Pembelian yang Benar <span class="text-red-500">*</span></label>
                        <div class="flex min-w-0">
                            <input type="number" step="any" min="0.001" required id="edit_mov_new_qty" class="shadcn-input rounded-r-none font-semibold text-zinc-900 tabular" oninput="updateEditPricePreview()">
                            <select id="edit_mov_qty_mult" class="border border-l-0 border-zinc-200 rounded-r-lg bg-zinc-100 px-2.5 sm:px-3 text-xs font-medium text-zinc-700 outline-hidden shrink-0" onchange="onChangeEditQtyMult()">
                                <option value="1000">kg</option>
                                <option value="1">g</option>
                            </select>
                        </div>
                        <p class="text-[11px] text-zinc-400 mt-1 tabular" id="edit_mov_qty_hint">-</p>
                    </div>

                    <!-- Tab Pemilih Mode Edit Harga (Shadcn Tabs Style) -->
                    <div class="space-y-2">
                        <div class="grid grid-cols-2 p-1 rounded-lg bg-zinc-100 border border-zinc-200/80 text-xs font-medium">
                            <button type="button" id="edit_tab_per_unit" onclick="setEditPriceMode('per_unit')" class="py-1.5 px-2 sm:px-3 rounded-md bg-white text-zinc-900 shadow-xs transition truncate">
                                Harga per Satuan
                            </button>
                            <button type="button" id="edit_tab_total" onclick="setEditPriceMode('total')" class="py-1.5 px-2 sm:px-3 rounded-md text-zinc-500 hover:text-zinc-900 transition truncate">
                                Total Nota (Struk)
                            </button>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-zinc-800 mb-1" id="edit_mov_label">Harga Satuan yang Benar (Rp)</label>
                            <div class="flex min-w-0">
                                <span class="inline-flex items-center px-2.5 sm:px-3 rounded-l-lg border border-r-0 border-zinc-200 bg-zinc-50 text-sm text-zinc-500 shrink-0">Rp</span>
                                <input type="number" step="any" min="0" required id="edit_mov_new_price" class="shadcn-input rounded-none font-semibold text-zinc-900 tabular" oninput="updateEditPricePreview()">
                                <select id="edit_mov_unit_mult" class="border border-l-0 border-zinc-200 rounded-r-lg bg-zinc-100 px-2 sm:px-2.5 text-xs font-medium text-zinc-700 outline-hidden shrink-0" onchange="onChangeEditUnitMult()">
                                    <option value="1000">per kg</option>
                                    <option value="1">per g</option>
                                </select>
                                <span id="edit_mov_total_badge" class="hidden items-center px-2.5 sm:px-3 rounded-r-lg border border-l-0 border-zinc-200 bg-zinc-100 text-xs font-medium text-zinc-600 shrink-0">
                                    Total Nota
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="hidden" id="edit_mov_preview"></div>

                    <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-2 border-t border-zinc-100">
                        <button type="button" onclick="closeModal('editPriceModal')" class="shadcn-btn-outline justify-center">Batal</button>
                        <button type="submit" id="edit_mov_submit_btn" class="shadcn-btn-primary justify-center">Simpan & Hitung Ulang</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ===================================================================== -->
        <!-- MODAL 4: STOK OPNAME FISIK (Timbang dalam Kg / Gram, Hitung Selisih)  -->
        <!-- ===================================================================== -->
        <div id="opnameModal" onclick="if(event.target===this) closeModal('opnameModal')" class="modal-backdrop fixed inset-0 z-[60] bg-black/50 backdrop-blur-[1px] flex items-center justify-center p-4">
            <div class="modal-panel bg-white border border-zinc-200 rounded-xl shadow-xl w-full max-w-md p-5 sm:p-6 space-y-4 max-h-[90dvh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3 border-b border-zinc-100 pb-3">
                    <div class="min-w-0">
                        <h3 class="text-base font-semibold text-zinc-900 break-words" id="opname_title">Stok Opname Fisik</h3>
                        <p class="text-xs text-zinc-500 mt-0.5">Masukkan hasil timbangan / hitungan fisik aktual di gudang saat ini.</p>
                    </div>
                    <button type="button" onclick="closeModal('opnameModal')" title="Tutup" class="text-zinc-400 hover:text-zinc-800 p-1.5 rounded-lg hover:bg-zinc-100 transition shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form onsubmit="handleSaveOpname(event)" class="space-y-4">
                    <div class="p-3 rounded-lg bg-zinc-50 border border-zinc-200 flex flex-wrap items-center justify-between gap-1 text-xs tabular">
                        <span class="text-zinc-500">Tercatat di Sistem:</span>
                        <span class="font-semibold text-zinc-900" id="opname_sys_stock">-</span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-zinc-800 mb-1">Hasil Hitung Fisik Sebenarnya <span class="text-red-500">*</span></label>
                        <div class="flex min-w-0">
                            <input type="number" step="any" min="0" required id="opname_actual_qty" class="shadcn-input rounded-r-none font-semibold tabular" oninput="updateOpnamePreview()">
                            <select id="opname_unit_mult" class="border border-l-0 border-zinc-200 rounded-r-lg bg-zinc-100 px-2.5 sm:px-3 text-sm font-medium text-zinc-700 outline-hidden shrink-0" onchange="onChangeOpnameMult()">
                                <option value="1000">kg</option>
                                <option value="1">g</option>
                            </select>
                        </div>
                    </div>

                    <!-- Kotak Analisis Selisih Opname -->
                    <div id="opname_diff_box" class="p-3 rounded-lg border text-xs space-y-1 hidden tabular break-words"></div>

                    <div>
                        <label class="block text-sm font-medium text-zinc-800 mb-1">Alasan Selisih / Catatan Opname <span class="text-red-500">*</span></label>
                        <input type="text" required id="opname_reason" placeholder="Contoh: Opname mingguan (susut takaran masak)" class="shadcn-input">
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-2 border-t border-zinc-100">
                        <button type="button" onclick="closeModal('opnameModal')" class="shadcn-btn-outline justify-center">Batal</button>
                        <button type="submit" class="shadcn-btn-primary justify-center">Simpan Penyesuaian Stok</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ===================================================================== -->
        <!-- MODAL 5: BATALKAN / RETUR PEMBELIAN                                   -->
        <!-- ===================================================================== -->
        <div id="cancelPurchaseModal" onclick="if(event.target===this) closeModal('cancelPurchaseModal')" class="modal-backdrop fixed inset-0 z-[60] bg-black/50 backdrop-blur-[1px] flex items-center justify-center p-4">
            <div class="modal-panel bg-white border border-zinc-200 rounded-xl shadow-xl w-full max-w-md p-5 sm:p-6 space-y-4 max-h-[90dvh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3 border-b border-zinc-100 pb-3">
                    <div class="min-w-0">
                        <h3 class="text-base font-semibold tracking-tight text-zinc-950">Batalkan / Retur Pembelian</h3>
                        <p class="text-xs text-zinc-500 mt-0.5">Stok dikurangi dan HPP rata-rata dihitung ulang tanpa barang yang diretur.</p>
                    </div>
                    <button type="button" onclick="closeModal('cancelPurchaseModal')" title="Tutup" class="text-zinc-400 hover:text-zinc-800 p-1.5 rounded-lg hover:bg-zinc-100 transition shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form onsubmit="handleConfirmCancelPurchase(event)" class="space-y-4">
                    <input type="hidden" id="cancel_mov_id">

                    <div>
                        <label class="block text-sm font-medium text-zinc-800 mb-1">Jumlah yang Dibatalkan / Diretur <span class="text-red-500">*</span></label>
                        <div class="flex min-w-0">
                            <input type="number" step="any" min="0.001" required id="cancel_mov_qty" class="shadcn-input rounded-r-none font-semibold tabular">
                            <select id="cancel_mov_mult" class="border border-l-0 border-zinc-200 rounded-r-lg bg-zinc-100 px-2.5 sm:px-3 text-sm font-medium text-zinc-700 outline-hidden shrink-0"></select>
                        </div>
                        <p class="text-[11px] text-zinc-500 mt-1 tabular" id="cancel_mov_max_hint">-</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-zinc-800 mb-1">Alasan Pembatalan / Retur <span class="text-red-500">*</span></label>
                        <input type="text" required id="cancel_mov_reason" placeholder="Contoh: Barang rusak / kemasan bocor saat diterima" class="shadcn-input">
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-2 border-t border-zinc-100">
                        <button type="button" onclick="closeModal('cancelPurchaseModal')" class="shadcn-btn-outline justify-center">Batal</button>
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition justify-center inline-flex items-center">Konfirmasi Retur</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ===================================================================== -->
        <!-- MODAL 6: KONFIRMASI HAPUS BAHAN                                       -->
        <!-- ===================================================================== -->
        <div id="deleteModal" onclick="if(event.target===this) closeModal('deleteModal')" class="modal-backdrop fixed inset-0 z-[60] bg-black/50 backdrop-blur-[1px] flex items-center justify-center p-4">
            <div class="modal-panel bg-white border border-zinc-200 rounded-xl shadow-xl w-full max-w-sm p-5 sm:p-6 space-y-4">
                <div class="space-y-1.5">
                    <h3 class="text-base font-semibold tracking-tight text-zinc-950">Hapus Bahan</h3>
                    <p class="text-xs text-zinc-500 leading-relaxed break-words" id="delete_confirm_text">Apakah Anda yakin ingin menghapus bahan ini?</p>
                </div>
                <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('deleteModal')" class="shadcn-btn-outline justify-center">Batal</button>
                    <button type="button" id="confirm_delete_btn" onclick="confirmDeleteIngredient()" class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition justify-center inline-flex items-center">Ya, Hapus</button>
                </div>
            </div>
        </div>

        <!-- ===================================================================== -->
        <!-- MODAL 7: EDIT DETAIL BAHAN (Nama, Batas Minimum, Pemanis)             -->
        <!-- ===================================================================== -->
        <div id="editIngredientModal" onclick="if(event.target===this) closeModal('editIngredientModal')" class="modal-backdrop fixed inset-0 z-[60] bg-black/50 backdrop-blur-[1px] flex items-center justify-center p-4">
            <div class="modal-panel bg-white border border-zinc-200 rounded-xl shadow-xl w-full max-w-md p-5 sm:p-6 space-y-4 max-h-[90dvh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3 border-b border-zinc-100 pb-3">
                    <div class="min-w-0">
                        <h3 class="text-base font-semibold tracking-tight text-zinc-950">Ubah Detail Bahan</h3>
                        <p class="text-xs text-zinc-500 mt-0.5">Perbarui nama bahan, batas minimum stok, atau status pemanis.</p>
                    </div>
                    <button type="button" onclick="closeModal('editIngredientModal')" title="Tutup" class="text-zinc-400 hover:text-zinc-800 p-1.5 rounded-lg hover:bg-zinc-100 transition shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form onsubmit="handleSaveEditIngredient(event)" class="space-y-4">
                    <input type="hidden" id="edit_ing_id">
                    <div>
                        <label class="block text-sm font-medium text-zinc-800 mb-1">Nama Bahan <span class="text-red-500">*</span></label>
                        <input type="text" id="edit_ing_name" required class="shadcn-input">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-zinc-800 mb-1">Batas Stok Menipis</label>
                        <div class="flex min-w-0">
                            <input type="number" step="any" min="0" id="edit_ing_min" required class="shadcn-input rounded-r-none tabular">
                            <select id="edit_ing_min_mult" class="border border-l-0 border-zinc-200 rounded-r-lg bg-zinc-100 px-2.5 sm:px-3 text-xs font-medium text-zinc-700 outline-hidden shrink-0"></select>
                        </div>
                    </div>

                    <label class="flex items-start gap-2.5 p-3 rounded-lg border border-zinc-200 bg-zinc-50/50 cursor-pointer">
                        <input type="checkbox" id="edit_ing_sweetener" class="mt-0.5 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900 shrink-0">
                        <div class="min-w-0">
                            <span class="block text-sm font-medium text-zinc-800">Bahan Pemanis (Gula / Sirup)</span>
                            <span class="block text-xs text-zinc-500">Otomatis berkurang saat kasir memilih opsi Less Sugar / No Sugar.</span>
                        </div>
                    </label>

                    <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-2 border-t border-zinc-100">
                        <button type="button" onclick="closeModal('editIngredientModal')" class="shadcn-btn-outline justify-center">Batal</button>
                        <button type="submit" class="shadcn-btn-primary justify-center">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
        @endverbatim
    </div>

    <script>
        (() => {
            // Gunakan fallback JSON aman agar bebas SyntaxError baik saat dirender Blade maupun pratinjau statis
            let ingredients = JSON.parse(@json(json_encode($awal ?? [])));
            @verbatim
            let activeIngredientId = null;
            let activeHistoryFilter = 'all';
            let pendingDeleteId = null;

            // Helper Notifikasi Resmi Filament (Instan dari Client)
            function notifyFilament(title, type = 'success') {
                if (typeof FilamentNotification !== 'undefined') {
                    const notif = new FilamentNotification().title(title).duration(3000);
                    if (type === 'danger') {
                        notif.danger();
                    } else if (type === 'warning') {
                        notif.warning();
                    } else {
                        notif.success();
                    }
                    notif.send();
                }
            }

            // Formatter Angka & Rupiah
            function fmtNum(n, dec = 2) {
                return Number(n).toLocaleString('id-ID', {
                    maximumFractionDigits: dec
                });
            }

            function formatRp(n) {
                return 'Rp ' + Math.round(n).toLocaleString('id-ID');
            }

            function formatRpExact(n) {
                return 'Rp ' + Number(n).toLocaleString('id-ID', {
                    maximumFractionDigits: 2
                });
            }

            // Helper konversi opsi satuan (Hanya Gram/Kg dan Mililiter/Liter, satuan lain tetap 1:1)
            function getUnitOptionsHtml(unit, prefix = '') {
                const p = prefix ? prefix + ' ' : '';
                if (unit === 'g') {
                    return `<option value="1000">${p}kg</option><option value="1">${p}g</option>`;
                }
                if (unit === 'ml') {
                    return `<option value="1000">${p}liter</option><option value="1">${p}ml</option>`;
                }
                return `<option value="1">${p}${unit}</option>`;
            }

            // SMART UNIT FORMATTER: Otomatis tampilkan kg/liter jika g/ml >= 1000
            function formatSmartQty(qty, unit) {
                if ((unit === 'g' || unit === 'ml') && Math.abs(qty) >= 1000) {
                    const bigUnit = unit === 'g' ? 'kg' : 'liter';
                    return {
                        primary: `${fmtNum(qty / 1000, 2)} ${bigUnit}`,
                        secondary: `${fmtNum(qty, 1)} ${unit}`
                    };
                }
                return {
                    primary: `${fmtNum(qty, 2)} ${unit}`,
                    secondary: null
                };
            }

            function formatSmartPrice(costPerBaseUnit, unit) {
                if (unit === 'g' || unit === 'ml') {
                    const bigUnit = unit === 'g' ? 'kg' : 'liter';
                    return {
                        primary: `${formatRp(costPerBaseUnit * 1000)} / ${bigUnit}`,
                        secondary: `${formatRpExact(costPerBaseUnit)} / ${unit}`
                    };
                }
                return {
                    primary: `${formatRp(costPerBaseUnit)} / ${unit}`,
                    secondary: null
                };
            }

            // Manajemen Modal dengan Auto-Focus ke input pertama
            function openModal(id) {
                const el = document.getElementById(id);
                if (!el) return;
                requestAnimationFrame(() => {
                    el.classList.add('is-open');
                    const firstInput = el.querySelector('input:not([type="hidden"]):not([type="checkbox"]), select');
                    if (firstInput) {
                        setTimeout(() => {
                            firstInput.focus();
                            if (typeof firstInput.select === 'function' && firstInput.value) {
                                firstInput.select();
                            }
                        }, 40);
                    }
                });
            }

            function closeModal(id) {
                const el = document.getElementById(id);
                if (el) el.classList.remove('is-open');
            }

            function esc(t) {
                const d = document.createElement('div');
                d.textContent = t ?? '';
                return d.innerHTML;
            }

            // Render Tabel Utama
            function renderTable() {
                const query = document.getElementById('searchInput').value.toLowerCase();
                const tbody = document.getElementById('tableBody');
                tbody.innerHTML = '';

                let lowCount = 0;
                let totalAsset = 0;

                ingredients.forEach(item => {
                    if (item.current_stock <= item.min_stock) lowCount++;
                    totalAsset += Math.max(0, item.current_stock) * item.cost_per_unit;

                    if (query && !item.name.toLowerCase().includes(query)) return;

                    const smartStock = formatSmartQty(item.current_stock, item.unit);
                    const smartMin = formatSmartQty(item.min_stock, item.unit);
                    const smartPrice = formatSmartPrice(item.cost_per_unit, item.unit);

                    let statusBadge = '<span class="badge badge-safe">Aman</span>';
                    if (item.current_stock <= 0) {
                        statusBadge = '<span class="badge badge-empty">Habis</span>';
                    } else if (item.current_stock <= item.min_stock) {
                        statusBadge = '<span class="badge badge-low">Menipis</span>';
                    }

                    const tr = document.createElement('tr');
                    tr.className = 'hover:bg-zinc-50/80 transition-colors';
                    tr.innerHTML = `
                    <td class="py-3.5 px-4 bahan-cell-name">
                        <div class="font-medium text-zinc-900 break-words">${esc(item.name)}</div>
                        <div class="text-xs text-zinc-400 mt-0.5 tabular">Min. ${smartMin.primary}${item.is_sweetener ? ' · Pemanis' : ''}</div>
                    </td>
                    <td class="py-3.5 px-4 tabular sm:whitespace-nowrap bahan-cell-meta" data-label="Stok Tersedia">
                        <div>
                            <div class="font-semibold text-zinc-900">${smartStock.primary}</div>
                            ${smartStock.secondary ? `<div class="text-[11px] text-zinc-400 mt-0.5">${smartStock.secondary}</div>` : ''}
                        </div>
                    </td>
                    <td class="py-3.5 px-4 tabular sm:whitespace-nowrap bahan-cell-meta" data-label="Harga Rata-Rata (HPP)">
                        <div>
                            <div class="font-medium text-zinc-800">${smartPrice.primary}</div>
                            ${smartPrice.secondary ? `<div class="text-[11px] text-zinc-400 mt-0.5">HPP resep: ${smartPrice.secondary}</div>` : ''}
                        </div>
                    </td>
                    <td class="py-3.5 px-4 sm:whitespace-nowrap bahan-cell-status" data-label="Status">${statusBadge}</td>
                    <td class="py-3.5 px-4 text-right sm:whitespace-nowrap bahan-cell-actions" data-label="Tindakan">
                        <div class="bahan-row-actions inline-flex items-center justify-end gap-1.5">
                            <button type="button" onclick="openRestockModal(${item.id})" class="bahan-action-main inline-flex items-center justify-center h-8 rounded-lg text-xs font-medium px-3 gap-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100/80 transition">
                                <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                                <span>Isi Stok</span>
                            </button>
                            <button type="button" onclick="openHistoryDrawer(${item.id})" class="bahan-action-main inline-flex items-center justify-center h-8 rounded-lg text-xs font-medium px-3 gap-1.5 bg-sky-50 text-sky-700 border border-sky-200 hover:bg-sky-100/80 transition">
                                <svg class="w-3.5 h-3.5 text-sky-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Riwayat & Audit</span>
                            </button>
                            <button type="button" onclick="openEditIngredientModal(${item.id})" title="Ubah Nama & Detail Bahan" class="bahan-action-icon inline-flex items-center justify-center h-8 w-8 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 hover:text-amber-800 transition">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
                            </button>
                            <button type="button" onclick="promptDeleteIngredient(${item.id})" title="Hapus Bahan" class="bahan-action-icon inline-flex items-center justify-center h-8 w-8 rounded-lg bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 hover:text-red-700 transition">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                            </button>
                        </div>
                    </td>
                `;
                    tbody.appendChild(tr);
                });

                document.getElementById('stat-total').textContent = ingredients.length;
                document.getElementById('stat-low').textContent = lowCount;
                document.getElementById('stat-value').textContent = formatRp(totalAsset);
            }

            // =====================================================================
            // 1. TAMBAH BAHAN BARU
            // =====================================================================
            function openCreateModal() {
                document.getElementById('new_name').value = '';
                document.getElementById('new_unit').value = 'g';
                document.getElementById('new_min').value = '1';
                document.getElementById('new_sweetener').checked = false;
                document.getElementById('new_init_qty').value = '';
                document.getElementById('new_init_total').value = '';
                updateCreatePreview();
                openModal('createModal');
            }

            function checkSweetener(val) {
                if (/gula|sirup|syrup|sugar/i.test(val)) {
                    document.getElementById('new_sweetener').checked = true;
                }
            }

            function updateCreatePreview() {
                const unit = document.getElementById('new_unit').value;
                const buyUnitSelect = document.getElementById('new_buy_unit');
                const minMultSelect = document.getElementById('new_min_mult');

                const prevBuyMult = buyUnitSelect.value;
                const prevMinMult = minMultSelect.value;

                buyUnitSelect.innerHTML = getUnitOptionsHtml(unit);
                minMultSelect.innerHTML = getUnitOptionsHtml(unit);

                if ([...buyUnitSelect.options].some(o => o.value === prevBuyMult)) buyUnitSelect.value = prevBuyMult;
                if ([...minMultSelect.options].some(o => o.value === prevMinMult)) minMultSelect.value = prevMinMult;

                const qty = parseFloat(document.getElementById('new_init_qty').value) || 0;
                const total = parseFloat(document.getElementById('new_init_total').value) || 0;
                const mult = parseFloat(buyUnitSelect.value) || 1;
                const box = document.getElementById('create_calc_box');

                if (qty > 0 && total > 0) {
                    const baseQty = qty * mult;
                    const costPerBase = total / baseQty;
                    const smartQty = formatSmartQty(baseQty, unit);
                    const smartPrice = formatSmartPrice(costPerBase, unit);
                    box.classList.remove('hidden');
                    box.innerHTML = `Tersimpan sebagai stok awal <strong>${smartQty.primary}</strong>${smartQty.secondary ? ` (${smartQty.secondary})` : ''} · HPP: <strong>${smartPrice.primary}</strong>${smartPrice.secondary ? ` (${smartPrice.secondary})` : ''}`;
                } else {
                    box.classList.add('hidden');
                }
            }

            // =====================================================================
            // 2. ISI STOK (Harga mulai dari kosong / 0)
            // =====================================================================
            function openRestockModal(id) {
                const item = ingredients.find(i => i.id === id);
                if (!item) return;

                const smartStock = formatSmartQty(item.current_stock, item.unit);
                const smartPrice = formatSmartPrice(item.cost_per_unit, item.unit);

                document.getElementById('restock_id').value = id;
                document.getElementById('restock_title').textContent = `Isi Stok · ${item.name}`;
                document.getElementById('restock_subtitle').textContent = `Stok saat ini: ${smartStock.primary} · HPP: ${smartPrice.primary}`;
                document.getElementById('restock_qty').value = '';
                document.getElementById('restock_price_input').value = '';
                document.getElementById('restock_note').value = '';

                const multSelect = document.getElementById('restock_mult');
                multSelect.innerHTML = getUnitOptionsHtml(item.unit);
                document.getElementById('restock_unit_mult').innerHTML = getUnitOptionsHtml(item.unit, 'per');

                setPriceMode('total');
                updateRestockPreview();
                openModal('restockModal');
            }

            function setPriceMode(mode) {
                document.getElementById('restock_price_mode').value = mode;
                const btnUnit = document.getElementById('mode_per_unit');
                const btnTotal = document.getElementById('mode_total');

                const aktif = 'py-1.5 px-2 sm:px-3 rounded-md bg-white text-zinc-900 shadow-xs transition truncate';
                const nonaktif = 'py-1.5 px-2 sm:px-3 rounded-md text-zinc-500 hover:text-zinc-900 transition truncate';

                btnUnit.className = mode === 'per_unit' ? aktif : nonaktif;
                btnTotal.className = mode === 'total' ? aktif : nonaktif;

                document.getElementById('restock_price_label').textContent = mode === 'total' ? 'Total Nota / Struk (Rp)' : 'Harga Satuan (Rp)';
                const unitSel = document.getElementById('restock_unit_mult');
                const totalBadge = document.getElementById('restock_total_badge');
                unitSel.classList.toggle('hidden', mode === 'total');
                totalBadge.classList.toggle('hidden', mode !== 'total');
                totalBadge.classList.toggle('inline-flex', mode === 'total');
                updateRestockPreview();
            }

            function updateRestockPreview() {
                const id = parseInt(document.getElementById('restock_id').value);
                const item = ingredients.find(i => i.id === id);
                if (!item) return;

                const multSelect = document.getElementById('restock_mult');
                const selectedUnitText = multSelect.options[multSelect.selectedIndex]?.text || item.unit;
                document.querySelectorAll('.unit-label').forEach(el => el.textContent = selectedUnitText);

                const qty = parseFloat(document.getElementById('restock_qty').value) || 0;
                const mult = parseFloat(multSelect.value) || 1;
                const rawPriceStr = document.getElementById('restock_price_input').value.trim();
                const priceInput = parseFloat(rawPriceStr);
                const mode = document.getElementById('restock_price_mode').value;
                const previewBox = document.getElementById('restock_preview');

                if (qty <= 0) {
                    previewBox.classList.add('hidden');
                    return;
                }

                const addedBaseQty = qty * mult;
                const hasNewPrice = rawPriceStr !== '' && !isNaN(priceInput) && priceInput >= 0;
                const pMult = parseFloat(document.getElementById('restock_unit_mult').value) || 1;
                const totalBelanja = hasNewPrice ?
                    (mode === 'total' ? priceInput : (priceInput / pMult) * addedBaseQty) :
                    (addedBaseQty * item.cost_per_unit);
                const newUnitCost = addedBaseQty > 0 ? (totalBelanja / addedBaseQty) : item.cost_per_unit;

                const totalStokBaru = item.current_stock + addedBaseQty;
                const hppBaru = totalStokBaru > 0 ?
                    (((item.current_stock * item.cost_per_unit) + totalBelanja) / totalStokBaru) :
                    newUnitCost;

                const smartAdded = formatSmartQty(addedBaseQty, item.unit);
                const smartNewStock = formatSmartQty(totalStokBaru, item.unit);
                const smartHppBaru = formatSmartPrice(hppBaru, item.unit);

                previewBox.classList.remove('hidden');
                previewBox.innerHTML = `
                    <div>Stok bertambah <strong>+${smartAdded.primary}</strong> → Total stok menjadi <strong>${smartNewStock.primary}</strong></div>
                    <div>Total nota: <strong>${formatRp(totalBelanja)}</strong> · HPP rata-rata baru: <strong>${smartHppBaru.primary}</strong></div>
                `;
            }

            // =====================================================================
            // 3. DRAWER RIWAYAT & AUDIT (Filter + Timeline Koreksi & Retur)
            // =====================================================================
            function renderHistorySkeleton(count = 3) {
                const bar = (width, height = '0.875rem') =>
                    `<span class="sk" style="width:${width};height:${height}"></span>`;

                const card = `
                    <div class="sk-card" aria-hidden="true">
                        <div class="sk-row">${bar('45%', '1.25rem')}${bar('18%', '1.25rem')}</div>
                        <div class="sk-row">${bar('38%')}${bar('30%')}</div>
                        ${bar('100%', '1.75rem')}
                    </div>
                `;

                document.getElementById('drawer_list').innerHTML = `
                    <div class="sk-status" role="status">
                        <svg class="bahan-spinner" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="9.5" stroke="currentColor" stroke-opacity="0.25" stroke-width="3"></circle>
                            <path d="M12 2.5a9.5 9.5 0 0 1 9.5 9.5" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                        </svg>
                        <span>Memuat riwayat...</span>
                    </div>
                    ${card.repeat(count)}
                `;
            }

            function closeDrawer() {
                closeModal('historyDrawer');
            }

            function setHistoryFilter(filterKey) {
                activeHistoryFilter = filterKey;
                renderDrawerContent();
            }

            function updateFilterTabStyles(counts) {
                const countMap = {
                    all: counts.all,
                    purchase: counts.purchase,
                    opname: counts.opname,
                    edited: counts.edited,
                    cancelled: counts.cancelled
                };

                Object.entries(countMap).forEach(([key, val]) => {
                    const badgeEl = document.getElementById(`count-${key}`);
                    if (badgeEl) badgeEl.textContent = val;
                });

                document.querySelectorAll('#drawer_filter_bar .filter-tab').forEach(btn => {
                    const key = btn.getAttribute('data-filter');
                    const isActive = key === activeHistoryFilter;
                    const badge = btn.querySelector('span[id^="count-"]');

                    if (isActive) {
                        btn.className = 'filter-tab inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-zinc-900 text-white border border-zinc-900 transition';
                        if (badge) {
                            badge.className = 'px-1.5 py-0.2 rounded text-[11px] font-semibold bg-white/20 text-white tabular';
                        }
                    } else {
                        btn.className = 'filter-tab inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-zinc-50 text-zinc-600 border border-zinc-200 hover:bg-zinc-100 hover:text-zinc-900 transition';
                        if (badge) {
                            badge.className = 'px-1.5 py-0.2 rounded text-[11px] font-semibold bg-zinc-200/70 text-zinc-700 tabular';
                        }
                    }
                });
            }

            function renderDrawerContent() {
                const item = ingredients.find(i => i.id === activeIngredientId);
                if (!item) return;

                const smartStock = formatSmartQty(item.current_stock, item.unit);
                const smartPrice = formatSmartPrice(item.cost_per_unit, item.unit);

                document.getElementById('drawer_title').textContent = `Riwayat · ${item.name}`;
                document.getElementById('drawer_summary').textContent = `Stok: ${smartStock.primary} · HPP: ${smartPrice.primary}`;

                const movements = Array.isArray(item.movements) ? item.movements : [];

                const counts = {
                    all: movements.length,
                    purchase: movements.filter(m => m.type === 'purchase').length,
                    opname: movements.filter(m => m.type === 'opname').length,
                    edited: movements.filter(m => m.price_revisions && m.price_revisions.length > 1).length,
                    cancelled: movements.filter(m => m.type === 'cancel' || (m.type === 'purchase' && (m.cancelled_qty || 0) > 0)).length
                };

                updateFilterTabStyles(counts);

                const filteredMovements = movements.filter(mov => {
                    if (activeHistoryFilter === 'purchase') return mov.type === 'purchase';
                    if (activeHistoryFilter === 'opname') return mov.type === 'opname';
                    if (activeHistoryFilter === 'edited') return Boolean(mov.price_revisions && mov.price_revisions.length > 1);
                    if (activeHistoryFilter === 'cancelled') return mov.type === 'cancel' || (mov.type === 'purchase' && (mov.cancelled_qty || 0) > 0);
                    return true;
                });

                const list = document.getElementById('drawer_list');
                list.innerHTML = '';

                if (filteredMovements.length === 0) {
                    const emptyLabels = {
                        all: 'Belum ada riwayat transaksi.',
                        purchase: 'Tidak ada riwayat pembelian stok (Beli Stok).',
                        opname: 'Tidak ada riwayat penyesuaian Stok Opname.',
                        edited: 'Tidak ada transaksi yang pernah diedit / dikoreksi.',
                        cancelled: 'Tidak ada transaksi yang dibatalkan atau diretur.'
                    };
                    list.innerHTML = `
                        <div class="bg-white border border-dashed border-zinc-200 rounded-xl py-10 px-4 text-center space-y-2">
                            <p class="text-sm text-zinc-500">${emptyLabels[activeHistoryFilter] || emptyLabels.all}</p>
                            ${activeHistoryFilter !== 'all' ? `<button type="button" onclick="setHistoryFilter('all')" class="text-xs font-medium text-sky-600 hover:text-sky-700 underline underline-offset-2">Tampilkan semua riwayat</button>` : ''}
                        </div>
                    `;
                    return;
                }

                filteredMovements.forEach(mov => {
                    const isPurchase = mov.type === 'purchase';
                    const cancelledQty = mov.cancelled_qty || 0;
                    const activeQty = isPurchase ? (mov.qty - cancelledQty) : mov.qty;
                    const isFullyCancelled = isPurchase && activeQty <= 0;
                    const isPartiallyCancelled = isPurchase && cancelledQty > 0 && activeQty > 0;
                    const isEdited = Boolean(mov.price_revisions && mov.price_revisions.length > 1);

                    const smartQty = formatSmartQty(Math.abs(mov.qty), item.unit);
                    const smartUnitPrice = formatSmartPrice(mov.unit_cost, item.unit);
                    const totalRowVal = Math.abs(mov.qty) * mov.unit_cost;

                    let badgeHtml = '';
                    if (mov.type === 'purchase') {
                        badgeHtml = `<span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Beli Stok</span>`;
                    } else if (mov.type === 'opname') {
                        badgeHtml = `<span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-zinc-200 text-zinc-800 border border-zinc-300">Stok Opname</span>`;
                    } else if (mov.type === 'sale') {
                        badgeHtml = '<span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-sky-50 text-sky-700 border border-sky-200">Penjualan</span>';
                    } else {
                        badgeHtml = `<span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-rose-50 text-rose-700 border border-rose-200">Retur / Batal</span>`;
                    }

                    const editedBadgeHtml = isEdited ?
                        `<span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200">Diedit (${mov.price_revisions.length - 1}x)</span>` :
                        '';

                    const cancelledBadgeHtml = isFullyCancelled ?
                        `<span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-rose-50 text-rose-700 border border-rose-200">Dibatalkan</span>` :
                        (isPartiallyCancelled ?
                            `<span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-rose-50 text-rose-700 border border-rose-200">Diretur Sebagian (-${formatSmartQty(cancelledQty, item.unit).primary})</span>` :
                            '');

                    const qtySign = mov.qty >= 0 ? '+' : '-';
                    const qtyColor = mov.qty >= 0 ? 'text-emerald-700' : 'text-red-600';

                    let revisionTrackHtml = '';
                    if (mov.price_revisions && mov.price_revisions.length > 0) {
                        const timelineItems = mov.price_revisions.map((rev, idx) => {
                            const isLatest = idx === mov.price_revisions.length - 1;
                            const isFirst = idx === 0;
                            const revQtyVal = rev.qty !== undefined ? rev.qty : mov.qty;
                            const revQtyStr = formatSmartQty(revQtyVal, item.unit).primary;
                            const revPriceStr = formatSmartPrice(rev.unit_cost, item.unit).primary;
                            const revTotalStr = formatRp(rev.unit_cost * revQtyVal);

                            return `
                                <div class="relative pl-6 ${!isLatest ? 'pb-3' : ''}">
                                    ${!isLatest ? '<span class="absolute left-[7px] top-3.5 bottom-0 w-[1.5px] bg-zinc-300"></span>' : ''}
                                    <span class="absolute left-0 top-1 w-4 h-4 rounded-full flex items-center justify-center ${isLatest ? 'bg-amber-100 ring-2 ring-amber-400/40' : 'bg-zinc-100'}">
                                        <span class="w-2 h-2 rounded-full ${isLatest ? 'bg-amber-600' : 'bg-zinc-400'}"></span>
                                    </span>
                                    <div class="flex flex-wrap items-center justify-between gap-1 text-xs tabular">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="${isLatest ? 'font-semibold text-zinc-900' : 'text-zinc-500 line-through'}">${revQtyStr} · ${revPriceStr}</span>
                                            <span class="text-[10px] px-1.5 py-0.2 rounded ${isLatest ? 'bg-amber-100 text-amber-800 font-medium' : 'bg-zinc-200/70 text-zinc-500'}">
                                                ${isFirst ? 'Input Awal' : (isLatest ? 'Versi Aktif' : 'Revisi #' + idx)}
                                            </span>
                                        </div>
                                        <span class="text-[11px] text-zinc-400">${esc(rev.date)} · ${esc(rev.user)}</span>
                                    </div>
                                    <div class="text-[11px] text-zinc-500 mt-0.5 tabular">Total nota: ${revTotalStr}</div>
                                </div>
                            `;
                        }).join('');

                        revisionTrackHtml = `
                            <div class="mt-2.5 p-3 rounded-lg bg-zinc-50/90 border border-zinc-200/80 space-y-2">
                                <div class="flex items-center justify-between text-[11px] font-medium text-zinc-600">
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-zinc-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
                                        <span>Jejak Koreksi Transaksi (${mov.price_revisions.length} versi)</span>
                                    </span>
                                </div>
                                <div class="pt-0.5">
                                    ${timelineItems}
                                </div>
                            </div>
                        `;
                    }

                    let cancelTrackHtml = '';
                    if (mov.cancel_logs && mov.cancel_logs.length > 0) {
                        const cancelItems = mov.cancel_logs.map((clog, idx) => {
                            const isLatest = idx === mov.cancel_logs.length - 1;
                            const retQtyStr = formatSmartQty(clog.cancelled_qty, item.unit).primary;
                            const remQtyStr = formatSmartQty(clog.remaining_qty, item.unit).primary;
                            const retValStr = formatRp(clog.cancelled_qty * clog.unit_cost);
                            const isExhausted = clog.remaining_qty <= 0.0001;

                            return `
                                <div class="relative pl-6 ${!isLatest ? 'pb-3' : ''}">
                                    ${!isLatest ? '<span class="absolute left-[7px] top-3.5 bottom-0 w-[1.5px] bg-rose-200"></span>' : ''}
                                    <span class="absolute left-0 top-1 w-4 h-4 rounded-full flex items-center justify-center ${isLatest ? 'bg-rose-100 ring-2 ring-rose-400/40' : 'bg-rose-50'}">
                                        <span class="w-2 h-2 rounded-full ${isLatest ? 'bg-rose-600' : 'bg-rose-400'}"></span>
                                    </span>
                                    <div class="flex flex-wrap items-center justify-between gap-1 text-xs tabular">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-semibold text-rose-700">-${retQtyStr} · ${retValStr}</span>
                                            <span class="text-[10px] px-1.5 py-0.2 rounded font-medium ${isExhausted ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800'}">
                                                ${isExhausted ? 'Batal Penuh (Sisa 0)' : `Sisa Aktif: ${remQtyStr}`}
                                            </span>
                                        </div>
                                        <span class="text-[11px] text-zinc-400">${esc(clog.date)} · ${esc(clog.user)}</span>
                                    </div>
                                    <div class="text-[11px] text-zinc-600 mt-0.5 break-words">
                                        Alasan: <span class="font-medium text-zinc-800">${esc(clog.reason)}</span>
                                    </div>
                                </div>
                            `;
                        }).join('');

                        cancelTrackHtml = `
                            <div class="mt-2.5 p-3 rounded-lg bg-rose-50/40 border border-rose-200/80 space-y-2">
                                <div class="flex items-center justify-between text-[11px] font-medium text-rose-800">
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-rose-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3"/></svg>
                                        <span>Jejak Retur / Pembatalan (${mov.cancel_logs.length} kali)</span>
                                    </span>
                                </div>
                                <div class="pt-0.5">
                                    ${cancelItems}
                                </div>
                            </div>
                        `;
                    }

                    let actionsHtml = '';
                    if (isPurchase && !isFullyCancelled) {
                        actionsHtml = `
                        <div class="flex flex-wrap items-center gap-2 pt-2.5 mt-2.5 border-t border-zinc-100">
                            <button type="button" onclick="openEditPriceModal(${mov.id})" class="inline-flex items-center gap-1 text-xs font-medium bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200 px-2.5 py-1 rounded-md transition">
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                                <span>Edit Transaksi</span>
                            </button>
                            <button type="button" onclick="openCancelPurchaseModal(${mov.id})" class="inline-flex items-center gap-1 text-xs font-medium bg-red-50 text-red-600 hover:bg-red-100 border border-red-200 px-2.5 py-1 rounded-md transition">
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3"/></svg>
                                <span>Batalkan / Retur</span>
                            </button>
                        </div>
                    `;
                    }

                    const card = document.createElement('div');
                    card.className = `bg-white border border-zinc-200 rounded-xl p-4 space-y-2 shadow-xs ${isFullyCancelled ? 'opacity-60' : ''}`;
                    card.innerHTML = `
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                            ${badgeHtml}
                            ${editedBadgeHtml}
                            ${cancelledBadgeHtml}
                            <span class="text-xs text-zinc-400">${mov.date} · oleh ${esc(mov.user)}</span>
                        </div>
                        <span class="text-sm font-semibold tabular shrink-0 ${qtyColor}">${qtySign}${smartQty.primary}</span>
                    </div>
                    <div class="text-xs text-zinc-600 flex flex-wrap items-center justify-between gap-1 tabular">
                        <span>Harga beli: <strong class="font-medium text-zinc-900">${smartUnitPrice.primary}</strong></span>
                        <span>Total nilai: <strong class="font-medium text-zinc-900">${formatRp(totalRowVal)}</strong></span>
                    </div>
                    ${mov.note ? `<p class="text-xs text-zinc-500 bg-zinc-50 px-2.5 py-1.5 rounded-md border border-zinc-100 break-words">${esc(mov.note)}</p>` : ''}
                    ${revisionTrackHtml}
                    ${cancelTrackHtml}
                    ${actionsHtml}
                `;
                    list.appendChild(card);
                });
            }

            // =====================================================================
            // 4. KOREKSI TRANSAKSI PEMBELIAN (KUANTITAS + HARGA / TOTAL NOTA)
            // =====================================================================
            function openEditPriceModal(movId) {
                const item = ingredients.find(i => i.id === activeIngredientId);
                const mov = item?.movements.find(m => m.id === movId);
                if (!item || !mov) return;

                document.getElementById('edit_mov_id').value = movId;
                const smartQty = formatSmartQty(mov.qty, item.unit);
                const smartOld = formatSmartPrice(mov.unit_cost, item.unit);

                document.getElementById('edit_mov_info').textContent = `${mov.date} · oleh ${mov.user}`;
                document.getElementById('edit_mov_old_price').textContent = `${smartQty.primary} @ ${smartOld.primary} (Total ${formatRp(mov.qty * mov.unit_cost)})`;

                const qtyMultSelect = document.getElementById('edit_mov_qty_mult');
                const unitMultSelect = document.getElementById('edit_mov_unit_mult');

                qtyMultSelect.innerHTML = getUnitOptionsHtml(item.unit);
                unitMultSelect.innerHTML = getUnitOptionsHtml(item.unit, 'per');

                const qMult = parseFloat(qtyMultSelect.value) || 1;
                document.getElementById('edit_mov_new_qty').value = Number((mov.qty / qMult).toFixed(3));

                const minAllowedBaseQty = Math.max((mov.cancelled_qty || 0) + 0.001, mov.qty - item.current_stock);
                const smartMinQty = formatSmartQty(minAllowedBaseQty, item.unit);
                document.getElementById('edit_mov_qty_hint').textContent = minAllowedBaseQty > 0.001 ?
                    `Minimal kuantitas tercatat: ${smartMinQty.primary} (sebagian stok sudah terpakai/diretur).` :
                    'Ubah jika jumlah barang di nota berbeda dengan yang diinput.';

                setEditPriceMode('total');
                openModal('editPriceModal');
            }

            function onChangeEditQtyMult() {
                const item = ingredients.find(i => i.id === activeIngredientId);
                const movId = parseInt(document.getElementById('edit_mov_id').value);
                const mov = item?.movements.find(m => m.id === movId);
                if (!item || !mov) return;

                const qMult = parseFloat(document.getElementById('edit_mov_qty_mult').value) || 1;
                document.getElementById('edit_mov_new_qty').value = Number((mov.qty / qMult).toFixed(3));
                updateEditPricePreview();
            }

            function setEditPriceMode(mode) {
                const item = ingredients.find(i => i.id === activeIngredientId);
                const movId = parseInt(document.getElementById('edit_mov_id').value);
                const mov = item?.movements.find(m => m.id === movId);
                if (!item || !mov) return;

                document.getElementById('edit_mov_mode').value = mode;
                const tabUnit = document.getElementById('edit_tab_per_unit');
                const tabTotal = document.getElementById('edit_tab_total');
                const multSelect = document.getElementById('edit_mov_unit_mult');
                const totalBadge = document.getElementById('edit_mov_total_badge');
                const label = document.getElementById('edit_mov_label');
                const input = document.getElementById('edit_mov_new_price');

                const inputQty = parseFloat(document.getElementById('edit_mov_new_qty').value) || 0;
                const qMult = parseFloat(document.getElementById('edit_mov_qty_mult').value) || 1;
                const currentBaseQty = inputQty > 0 ? (inputQty * qMult) : mov.qty;

                if (mode === 'per_unit') {
                    tabUnit.className = 'py-1.5 px-2 sm:px-3 rounded-md bg-white text-zinc-900 shadow-xs transition truncate';
                    tabTotal.className = 'py-1.5 px-2 sm:px-3 rounded-md text-zinc-500 hover:text-zinc-900 transition truncate';
                    multSelect.classList.remove('hidden');
                    totalBadge.classList.add('hidden');
                    totalBadge.classList.remove('inline-flex');
                    label.textContent = 'Harga Satuan yang Benar (Rp)';

                    const mult = parseFloat(multSelect.value) || 1;
                    input.value = Math.round(mov.unit_cost * mult * 100) / 100;
                } else {
                    tabTotal.className = 'py-1.5 px-2 sm:px-3 rounded-md bg-white text-zinc-900 shadow-xs transition truncate';
                    tabUnit.className = 'py-1.5 px-2 sm:px-3 rounded-md text-zinc-500 hover:text-zinc-900 transition truncate';
                    multSelect.classList.add('hidden');
                    totalBadge.classList.remove('hidden');
                    totalBadge.classList.add('inline-flex');
                    label.textContent = 'Total Nota / Struk yang Benar (Rp)';

                    input.value = Math.round(currentBaseQty * mov.unit_cost);
                }

                updateEditPricePreview();
            }

            function onChangeEditUnitMult() {
                const item = ingredients.find(i => i.id === activeIngredientId);
                const movId = parseInt(document.getElementById('edit_mov_id').value);
                const mov = item?.movements.find(m => m.id === movId);
                if (!item || !mov) return;

                const mult = parseFloat(document.getElementById('edit_mov_unit_mult').value) || 1;
                document.getElementById('edit_mov_new_price').value = Math.round(mov.unit_cost * mult * 100) / 100;
                updateEditPricePreview();
            }

            function updateEditPricePreview() {
                const item = ingredients.find(i => i.id === activeIngredientId);
                const movId = parseInt(document.getElementById('edit_mov_id').value);
                const mov = item?.movements.find(m => m.id === movId);
                if (!item || !mov) return;

                const rawQty = parseFloat(document.getElementById('edit_mov_new_qty').value) || 0;
                const qMult = parseFloat(document.getElementById('edit_mov_qty_mult').value) || 1;
                const newBaseQty = rawQty * qMult;
                const qtyDelta = newBaseQty - mov.qty;
                const newStockAfter = item.current_stock + qtyDelta;

                const previewBox = document.getElementById('edit_mov_preview');
                const submitBtn = document.getElementById('edit_mov_submit_btn');

                if (newBaseQty <= (mov.cancelled_qty || 0) || newStockAfter < -0.0001) {
                    previewBox.className = 'p-3 rounded-lg bg-red-50 border border-red-200 text-[11px] text-red-800 space-y-1 tabular break-words';
                    previewBox.innerHTML = `<strong>Jumlah tidak valid:</strong> Pengurangan terlalu besar sehingga stok saat ini menjadi minus (${formatSmartQty(newStockAfter, item.unit).primary}).`;
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
                    return;
                }

                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                previewBox.className = 'hidden';
            }

            // =====================================================================
            // 5. STOK OPNAME FISIK
            // =====================================================================
            function openOpnameModal() {
                const item = ingredients.find(i => i.id === activeIngredientId);
                if (!item) return;

                const smartStock = formatSmartQty(item.current_stock, item.unit);
                document.getElementById('opname_title').textContent = `Stok Opname · ${item.name}`;
                document.getElementById('opname_sys_stock').textContent = `${smartStock.primary}${smartStock.secondary ? ` (${smartStock.secondary})` : ''}`;
                document.getElementById('opname_reason').value = '';

                const multSelect = document.getElementById('opname_unit_mult');
                multSelect.innerHTML = getUnitOptionsHtml(item.unit);

                const mult = parseFloat(multSelect.value) || 1;
                document.getElementById('opname_actual_qty').value = Number((item.current_stock / mult).toFixed(3));
                updateOpnamePreview();
                openModal('opnameModal');
            }

            function onChangeOpnameMult() {
                const item = ingredients.find(i => i.id === activeIngredientId);
                if (!item) return;
                const mult = parseFloat(document.getElementById('opname_unit_mult').value) || 1;
                document.getElementById('opname_actual_qty').value = Number((item.current_stock / mult).toFixed(3));
                updateOpnamePreview();
            }

            function updateOpnamePreview() {
                const item = ingredients.find(i => i.id === activeIngredientId);
                if (!item) return;

                const actualVal = parseFloat(document.getElementById('opname_actual_qty').value);
                const mult = parseFloat(document.getElementById('opname_unit_mult').value) || 1;
                const box = document.getElementById('opname_diff_box');

                if (isNaN(actualVal) || actualVal < 0) {
                    box.classList.add('hidden');
                    return;
                }

                const actualBase = actualVal * mult;
                const diffBase = actualBase - item.current_stock;
                const smartDiff = formatSmartQty(Math.abs(diffBase), item.unit);
                const valueImpact = Math.abs(diffBase) * item.cost_per_unit;

                box.classList.remove('hidden');
                if (Math.abs(diffBase) < 0.001) {
                    box.className = 'p-3 rounded-lg border border-zinc-200 bg-zinc-50 text-xs text-zinc-600 tabular';
                    box.innerHTML = 'Stok fisik <strong>sama persis</strong> dengan catatan sistem (selisih 0).';
                } else if (diffBase < 0) {
                    box.className = 'p-3 rounded-lg border border-red-200 bg-red-50/70 text-xs text-red-900 space-y-0.5 tabular';
                    box.innerHTML = `
                        <div>Selisih berkurang (susut): <strong>-${smartDiff.primary}</strong>${smartDiff.secondary ? ` (-${smartDiff.secondary})` : ''}</div>
                        <div>Estimasi nilai selisih aset: <strong>${formatRp(valueImpact)}</strong> (HPP per satuan tetap)</div>
                    `;
                } else {
                    box.className = 'p-3 rounded-lg border border-emerald-200 bg-emerald-50/70 text-xs text-emerald-900 space-y-0.5 tabular';
                    box.innerHTML = `
                        <div>Selisih bertambah: <strong>+${smartDiff.primary}</strong>${smartDiff.secondary ? ` (+${smartDiff.secondary})` : ''}</div>
                        <div>Estimasi nilai selisih aset: <strong>+${formatRp(valueImpact)}</strong> (HPP per satuan tetap)</div>
                    `;
                }
            }

            // =====================================================================
            // 6. BATALKAN / RETUR PEMBELIAN
            // =====================================================================
            function openCancelPurchaseModal(movId) {
                const item = ingredients.find(i => i.id === activeIngredientId);
                const mov = item?.movements.find(m => m.id === movId);
                if (!item || !mov) return;

                const sisaBisaRetur = Math.min(mov.qty - (mov.cancelled_qty || 0), item.current_stock);
                document.getElementById('cancel_mov_id').value = movId;
                document.getElementById('cancel_mov_reason').value = '';

                const multSelect = document.getElementById('cancel_mov_mult');
                multSelect.innerHTML = getUnitOptionsHtml(item.unit);

                const mult = parseFloat(multSelect.value) || 1;
                document.getElementById('cancel_mov_qty').value = Number((sisaBisaRetur / mult).toFixed(3));
                const smartMax = formatSmartQty(sisaBisaRetur, item.unit);
                document.getElementById('cancel_mov_max_hint').textContent = `Maksimal yang dapat dibatalkan saat ini: ${smartMax.primary}`;
                openModal('cancelPurchaseModal');
            }

            // =====================================================================
            // 7. EDIT DETAIL BAHAN & HAPUS BAHAN
            // =====================================================================
            function openEditIngredientModal(id) {
                const item = ingredients.find(i => i.id === id);
                if (!item) return;

                document.getElementById('edit_ing_id').value = id;
                document.getElementById('edit_ing_name').value = item.name;
                document.getElementById('edit_ing_sweetener').checked = !!item.is_sweetener;

                const minMultSelect = document.getElementById('edit_ing_min_mult');
                minMultSelect.innerHTML = getUnitOptionsHtml(item.unit);

                const mult = parseFloat(minMultSelect.value) || 1;
                document.getElementById('edit_ing_min').value = Number((item.min_stock / mult).toFixed(3));
                openModal('editIngredientModal');
            }

            function promptDeleteIngredient(id) {
                const item = ingredients.find(i => i.id === id);
                if (!item) return;
                pendingDeleteId = id;
                document.getElementById('delete_confirm_text').textContent = `Apakah Anda yakin ingin menghapus bahan "${item.name}" dari daftar? Tindakan ini tidak dapat dibatalkan.`;
                openModal('deleteModal');
            }

            // =====================================================================
            // 8. PINTASAN KEYBOARD ('/', 'Enter' Submit Universal, 'ESC' Tutup)
            // =====================================================================
            document.addEventListener('keydown', function(e) {
                const activeEl = document.activeElement;
                const activeTag = activeEl?.tagName;
                const isTyping = activeTag === 'INPUT' || activeTag === 'TEXTAREA' || activeTag === 'SELECT';

                if (e.key === '/' && !isTyping) {
                    e.preventDefault();
                    const searchEl = document.getElementById('searchInput');
                    searchEl.focus();
                    searchEl.select();
                    return;
                }

                if (e.key === 'Enter' && !e.shiftKey && !e.ctrlKey && !e.metaKey && !e.altKey) {
                    const openModals = Array.from(document.querySelectorAll('.modal-backdrop.is-open'));
                    const topModal = openModals[openModals.length - 1];
                    if (topModal && topModal.id !== 'historyDrawer') {
                        if (activeTag === 'BUTTON' && activeEl.type !== 'submit') return;

                        if (topModal.id === 'deleteModal') {
                            e.preventDefault();
                            confirmDeleteIngredient();
                            return;
                        }

                        const form = topModal.querySelector('form');
                        if (form) {
                            e.preventDefault();
                            if (typeof form.requestSubmit === 'function') {
                                form.requestSubmit();
                            } else {
                                form.dispatchEvent(new Event('submit', {
                                    cancelable: true,
                                    bubbles: true
                                }));
                            }
                            return;
                        }
                    }
                }

                if (e.key === 'Escape') {
                    if (activeEl === document.getElementById('searchInput')) {
                        activeEl.blur();
                        return;
                    }
                    const openModals = Array.from(document.querySelectorAll('.modal-backdrop.is-open'));
                    const topModal = openModals[openModals.length - 1];
                    if (topModal) {
                        e.preventDefault();
                        closeModal(topModal.id);
                    }
                }
            });

            const searchInputEl = document.getElementById('searchInput');
            const shortcutBadgeEl = document.getElementById('searchShortcutBadge');
            searchInputEl.addEventListener('focus', () => {
                shortcutBadgeEl.textContent = 'ESC';
            });
            searchInputEl.addEventListener('blur', () => {
                shortcutBadgeEl.textContent = '/';
            });

            // Inisialisasi awal
            renderTable();

            // =====================================================================
            // 9. SAMBUNGAN LIVEWIRE & NOTIFIKASI FILAMENT INSTAN
            // =====================================================================
            const root = document.querySelector('.bahan-scope');
            const lw = () => Livewire.find(root.closest('[wire\\:id]').getAttribute('wire:id'));
            const val = id => document.getElementById(id).value;
            const num = id => parseFloat(val(id)) || 0;
            let sibuk = false;

            async function muatRiwayat() {
                const item = ingredients.find(i => i.id === activeIngredientId);
                if (!item) return;
                item.movements = await lw().riwayat(item.id);
                if (item.id === activeIngredientId) renderDrawerContent();
            }

            function openHistoryDrawer(id) {
                activeIngredientId = id;
                activeHistoryFilter = 'all';
                const item = ingredients.find(i => i.id === id);
                if (item) {
                    const smartStock = formatSmartQty(item.current_stock, item.unit);
                    const smartPrice = formatSmartPrice(item.cost_per_unit, item.unit);
                    document.getElementById('drawer_title').textContent = `Riwayat · ${item.name}`;
                    document.getElementById('drawer_summary').textContent = `Stok: ${smartStock.primary} · HPP: ${smartPrice.primary}`;
                }
                updateFilterTabStyles({
                    all: 0,
                    purchase: 0,
                    opname: 0,
                    edited: 0,
                    cancelled: 0
                });
                renderHistorySkeleton(3);
                openModal('historyDrawer');
                muatRiwayat();
            }

            async function kirim(jenis, data, modal, pesanSukses) {
                if (sibuk) return;
                sibuk = true;

                const modalEl = document.getElementById(modal);
                const submitBtn = modalEl?.querySelector('button[type="submit"], .bg-red-600');
                const cancelBtn = modalEl?.querySelector('.shadcn-btn-outline');
                const originalBtnHtml = submitBtn ? submitBtn.innerHTML : '';

                if (cancelBtn) {
                    cancelBtn.disabled = true;
                    cancelBtn.classList.add('opacity-50', 'pointer-events-none');
                }

                if (submitBtn) {
                    submitBtn.style.minWidth = `${submitBtn.offsetWidth}px`;
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-85', 'cursor-wait', 'inline-flex', 'items-center', 'justify-content', 'gap-2');
                    submitBtn.innerHTML = `
                        <svg class="bahan-spinner" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="9.5" stroke="currentColor" stroke-opacity="0.25" stroke-width="2.75"></circle>
                            <path d="M12 2.5a9.5 9.5 0 0 1 9.5 9.5" stroke="currentColor" stroke-width="2.75" stroke-linecap="round"></path>
                        </svg>
                        <span>Menyimpan...</span>
                    `;
                }

                try {
                    const r = await lw().aksi(jenis, data);
                    if (r.error) {
                        notifyFilament(r.error, 'danger');
                        return;
                    }

                    ingredients = r.data;
                    closeModal(modal);
                    renderTable();

                    notifyFilament(pesanSukses || 'Berhasil disimpan', 'success');

                    if (document.getElementById('historyDrawer').classList.contains('is-open')) {
                        await muatRiwayat();
                    }
                } finally {
                    sibuk = false;
                    if (cancelBtn) {
                        cancelBtn.disabled = false;
                        cancelBtn.classList.remove('opacity-50', 'pointer-events-none');
                    }
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.style.minWidth = '';
                        submitBtn.classList.remove('opacity-85', 'cursor-wait');
                        submitBtn.innerHTML = originalBtnHtml;
                    }
                }
            }

            const detail = (p, min, mult) => ({
                name: val(p + 'name').trim(),
                min: num(min) * num(mult),
                sweet: document.getElementById(p + 'sweetener').checked
            });

            function handleCreateIngredient(e) {
                e.preventDefault();
                kirim('create', {
                    ...detail('new_', 'new_min', 'new_min_mult'),
                    unit: val('new_unit'),
                    qty: num('new_init_qty') * num('new_buy_unit'),
                    total: num('new_init_total')
                }, 'createModal', 'Bahan berhasil ditambahkan');
            }

            function handleSaveEditIngredient(e) {
                e.preventDefault();
                kirim('edit', {
                    ...detail('edit_ing_', 'edit_ing_min', 'edit_ing_min_mult'),
                    id: num('edit_ing_id')
                }, 'editIngredientModal', 'Detail bahan diperbarui');
            }

            function handleRestockSubmit(e) {
                e.preventDefault();
                const harga = val('restock_price_input');
                const total = harga === '' ? null : (val('restock_price_mode') === 'total' ?
                    num('restock_price_input') :
                    (num('restock_price_input') / (num('restock_unit_mult') || 1)) * num('restock_qty') * num('restock_mult'));
                kirim('restock', {
                    id: num('restock_id'),
                    qty: num('restock_qty') * num('restock_mult'),
                    total,
                    note: val('restock_note')
                }, 'restockModal', 'Stok berhasil ditambahkan');
            }

            function handleSaveCorrectedPrice(e) {
                e.preventDefault();
                const mode = val('edit_mov_mode');
                const newBaseQty = num('edit_mov_new_qty') * num('edit_mov_qty_mult');
                const rawPrice = num('edit_mov_new_price');
                const pMult = num('edit_mov_unit_mult') || 1;
                const newTotal = mode === 'total' ? rawPrice : (rawPrice / pMult) * newBaseQty;

                kirim('edit_purchase', {
                    id: activeIngredientId,
                    mov: num('edit_mov_id'),
                    qty: newBaseQty,
                    total: newTotal
                }, 'editPriceModal', 'Transaksi pembelian berhasil dikoreksi');
            }

            function handleSaveOpname(e) {
                e.preventDefault();
                kirim('opname', {
                    id: activeIngredientId,
                    qty: num('opname_actual_qty') * num('opname_unit_mult'),
                    note: val('opname_reason')
                }, 'opnameModal', 'Stok opname berhasil disimpan');
            }

            function handleConfirmCancelPurchase(e) {
                e.preventDefault();
                kirim('cancel', {
                    id: activeIngredientId,
                    mov: num('cancel_mov_id'),
                    qty: num('cancel_mov_qty') * num('cancel_mov_mult'),
                    note: val('cancel_mov_reason')
                }, 'cancelPurchaseModal', 'Pembelian berhasil dibatalkan');
            }

            function confirmDeleteIngredient() {
                kirim('delete', {
                    id: pendingDeleteId
                }, 'deleteModal', 'Bahan berhasil dihapus');
            }

            Object.assign(window, {
                checkSweetener,
                closeDrawer,
                closeModal,
                confirmDeleteIngredient,
                esc,
                fmtNum,
                formatRp,
                formatRpExact,
                formatSmartPrice,
                formatSmartQty,
                getUnitOptionsHtml,
                handleConfirmCancelPurchase,
                handleCreateIngredient,
                handleRestockSubmit,
                handleSaveCorrectedPrice,
                handleSaveEditIngredient,
                handleSaveOpname,
                kirim,
                muatRiwayat,
                notifyFilament,
                onChangeEditQtyMult,
                onChangeEditUnitMult,
                onChangeOpnameMult,
                openCancelPurchaseModal,
                openCreateModal,
                openEditIngredientModal,
                openEditPriceModal,
                openHistoryDrawer,
                openModal,
                openOpnameModal,
                openRestockModal,
                promptDeleteIngredient,
                renderDrawerContent,
                renderHistorySkeleton,
                renderTable,
                setEditPriceMode,
                setHistoryFilter,
                setPriceMode,
                updateCreatePreview,
                updateEditPricePreview,
                updateOpnamePreview,
                updateRestockPreview
            });
            @endverbatim
        })();
    </script>
</x-filament-panels::page>