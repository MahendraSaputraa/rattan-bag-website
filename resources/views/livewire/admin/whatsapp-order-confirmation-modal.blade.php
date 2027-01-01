<div>
    @if ($isOpen && ($pendingOrders->isNotEmpty() || $lastConfirmedReminder !== null))
        <style>
            .bbh-wa-modal-backdrop {
                position: fixed;
                inset: 0;
                z-index: 9999;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 1rem;
                background: rgba(9, 9, 11, 0.72);
                backdrop-filter: blur(4px);
            }
            .bbh-wa-modal-dialog {
                width: 100%;
                max-width: 46rem;
                max-height: 88vh;
                display: flex;
                flex-direction: column;
                border-radius: 0.75rem;
                padding: 1.5rem;
                background: #ffffff;
                color: #18181b;
                border: 1px solid #e4e4e7;
                box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.45);
            }
            .dark .bbh-wa-modal-dialog {
                background: #18181b;
                color: #f4f4f5;
                border-color: rgba(255, 255, 255, 0.12);
            }
            .bbh-wa-modal-header {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 1rem;
            }
            .bbh-wa-modal-title {
                margin: 0;
                font-size: 1.125rem;
                font-weight: 600;
                line-height: 1.4;
                color: #09090b;
            }
            .dark .bbh-wa-modal-title {
                color: #ffffff;
            }
            .bbh-wa-modal-subtitle {
                margin: 0.25rem 0 0;
                font-size: 0.875rem;
                color: #52525b;
            }
            .dark .bbh-wa-modal-subtitle {
                color: #a1a1aa;
            }
            .bbh-wa-modal-close {
                border: none;
                background: transparent;
                color: #71717a;
                padding: 0.375rem;
                border-radius: 0.5rem;
                cursor: pointer;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            .bbh-wa-modal-close:hover {
                background: #f4f4f5;
                color: #18181b;
            }
            .dark .bbh-wa-modal-close:hover {
                background: rgba(255, 255, 255, 0.1);
                color: #ffffff;
            }
            .bbh-wa-modal-list {
                margin-top: 1.25rem;
                overflow-y: auto;
                flex: 1 1 auto;
                padding-right: 0.25rem;
            }
            .bbh-wa-modal-cols {
                display: grid;
                grid-template-columns: 5fr 2fr 2fr 3fr;
                gap: 0.75rem;
                padding: 0 0.75rem 0.5rem;
                font-size: 0.75rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.05em;
                color: #71717a;
            }
            .dark .bbh-wa-modal-cols {
                color: #a1a1aa;
            }
            .bbh-wa-modal-row {
                display: grid;
                grid-template-columns: 5fr 2fr 2fr 3fr;
                align-items: center;
                gap: 0.75rem;
                padding: 0.75rem;
                border-radius: 0.5rem;
                border: 1px solid #e4e4e7;
                background: #fafafa;
                margin-bottom: 0.5rem;
            }
            .dark .bbh-wa-modal-row {
                border-color: rgba(255, 255, 255, 0.1);
                background: rgba(255, 255, 255, 0.04);
            }
            @media (max-width: 640px) {
                .bbh-wa-modal-cols {
                    display: none;
                }
                .bbh-wa-modal-row {
                    grid-template-columns: 1fr;
                }
                .bbh-wa-modal-actions {
                    justify-content: flex-start !important;
                }
            }
            .bbh-wa-modal-product {
                margin: 0;
                font-size: 0.875rem;
                font-weight: 600;
                color: #09090b;
            }
            .dark .bbh-wa-modal-product {
                color: #ffffff;
            }
            .bbh-wa-modal-time {
                margin: 0.125rem 0 0;
                font-size: 0.75rem;
                color: #71717a;
            }
            .dark .bbh-wa-modal-time {
                color: #a1a1aa;
            }
            .bbh-wa-modal-qty,
            .bbh-wa-modal-total {
                font-size: 0.875rem;
                font-variant-numeric: tabular-nums;
            }
            .bbh-wa-modal-total {
                font-weight: 600;
            }
            .bbh-wa-modal-actions {
                display: flex;
                align-items: center;
                justify-content: flex-end;
                gap: 0.5rem;
            }
            .bbh-wa-btn-primary {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border: none;
                border-radius: 0.5rem;
                background: #d97706;
                color: #ffffff;
                padding: 0.45rem 0.75rem;
                font-size: 0.75rem;
                font-weight: 600;
                cursor: pointer;
                text-decoration: none;
                white-space: nowrap;
            }
            .bbh-wa-btn-primary:hover {
                background: #b45309;
            }
            .bbh-wa-btn-secondary {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border-radius: 0.5rem;
                border: 1px solid #d4d4d8;
                background: #ffffff;
                color: #27272a;
                padding: 0.45rem 0.75rem;
                font-size: 0.75rem;
                font-weight: 600;
                cursor: pointer;
                white-space: nowrap;
            }
            .bbh-wa-btn-secondary:hover {
                background: #f4f4f5;
            }
            .dark .bbh-wa-btn-secondary {
                border-color: rgba(255, 255, 255, 0.2);
                background: transparent;
                color: #e4e4e7;
            }
            .dark .bbh-wa-btn-secondary:hover {
                background: rgba(255, 255, 255, 0.08);
            }
            .bbh-wa-modal-reminder {
                margin-top: 1rem;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 0.75rem;
                border-radius: 0.5rem;
                border: 1px solid #fbbf24;
                background: #fffbeb;
                padding: 0.875rem 1rem;
                font-size: 0.875rem;
                color: #78350f;
            }
            .dark .bbh-wa-modal-reminder {
                border-color: rgba(245, 158, 11, 0.55);
                background: rgba(245, 158, 11, 0.12);
                color: #fde68a;
            }
            .bbh-wa-modal-footer {
                margin-top: 1.25rem;
                display: flex;
                align-items: center;
                justify-content: flex-end;
                gap: 0.75rem;
            }
            .bbh-wa-btn-footer {
                padding: 0.5rem 1rem;
                font-size: 0.875rem;
                font-weight: 500;
            }
            .bbh-wa-sale-banner {
                margin-top: 1rem;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.75rem;
                border-radius: 0.5rem;
                background: #fffbeb;
                border: 1px solid #fde68a;
                padding: 0.75rem 1rem;
                font-size: 0.875rem;
                color: #78350f;
            }
            .dark .bbh-wa-sale-banner {
                background: rgba(245, 158, 11, 0.12);
                border-color: rgba(245, 158, 11, 0.4);
                color: #fde68a;
            }
            .bbh-wa-sale-form {
                margin-top: 1rem;
                display: flex;
                flex-direction: column;
                gap: 1rem;
                overflow-y: auto;
                min-height: 0;
                flex: 1 1 auto;
                padding-right: 0.25rem;
            }
            .bbh-wa-sale-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 0.75rem;
            }
            @media (max-width: 640px) {
                .bbh-wa-sale-grid {
                    grid-template-columns: 1fr;
                }
            }
            .bbh-wa-field label {
                display: block;
                font-size: 0.875rem;
                font-weight: 600;
                margin-bottom: 0.375rem;
                color: #18181b;
            }
            .dark .bbh-wa-field label {
                color: #f4f4f5;
            }
            .bbh-wa-required {
                color: #dc2626;
            }
            .bbh-wa-input,
            .bbh-wa-input-group {
                width: 100%;
                border-radius: 0.5rem;
                border: 1px solid #d4d4d8;
                background: #ffffff;
                color: #18181b;
                font-size: 0.875rem;
            }
            .bbh-wa-input {
                padding: 0.55rem 0.75rem;
                box-sizing: border-box;
            }
            .bbh-wa-input-group {
                display: flex;
                align-items: center;
                overflow: hidden;
            }
            .bbh-wa-input-prefix {
                padding: 0.55rem 0.65rem 0.55rem 0.75rem;
                font-size: 0.875rem;
                font-weight: 600;
                color: #52525b;
                background: #fafafa;
                border-right: 1px solid #e4e4e7;
            }
            .bbh-wa-input-group input {
                width: 100%;
                border: none;
                background: transparent;
                padding: 0.55rem 0.75rem;
                color: inherit;
                font-size: 0.875rem;
                outline: none;
            }
            .dark .bbh-wa-input,
            .dark .bbh-wa-input-group {
                border-color: rgba(255, 255, 255, 0.2);
                background: #27272a;
                color: #f4f4f5;
            }
            .dark .bbh-wa-input-prefix {
                background: rgba(255, 255, 255, 0.05);
                border-color: rgba(255, 255, 255, 0.12);
                color: #d4d4d8;
            }
            .bbh-wa-help {
                margin: 0.25rem 0 0;
                font-size: 0.75rem;
                color: #71717a;
            }
            .dark .bbh-wa-help {
                color: #a1a1aa;
            }
            .bbh-wa-error {
                margin: 0.25rem 0 0;
                font-size: 0.75rem;
                color: #dc2626;
            }
            .bbh-wa-sale-actions {
                display: flex;
                align-items: center;
                gap: 0.625rem;
                margin-top: 0.25rem;
            }
        </style>

        <div
            class="bbh-wa-modal-backdrop"
            role="dialog"
            aria-modal="true"
            aria-labelledby="wa-order-modal-title"
        >
            <div class="bbh-wa-modal-dialog">
                @if ($confirmingOrder !== null)
                    <div class="bbh-wa-modal-header">
                        <div>
                            <h2 id="wa-order-modal-title" class="bbh-wa-modal-title">
                                Catat Penjualan
                            </h2>
                            <p class="bbh-wa-modal-subtitle">
                                {{ $confirmingOrder->product?->name_id ?? 'Produk dihapus' }}@if (filled($confirmingOrder->product?->code)) ({{ $confirmingOrder->product->code }})@endif
                            </p>
                        </div>

                        <button
                            type="button"
                            wire:click="cancelSaleForm"
                            class="bbh-wa-modal-close"
                            aria-label="Kembali"
                        >
                            <x-filament::icon icon="heroicon-o-x-mark" style="width: 1.25rem; height: 1.25rem;" />
                        </button>
                    </div>

                    <div class="bbh-wa-sale-banner">
                        <span>Estimasi di website, {{ $confirmingOrder->quantity }} unit</span>
                        <strong>{{ $confirmingOrder->formattedEstimatedTotal() }}</strong>
                    </div>

                    <form wire:submit="confirmOrder" class="bbh-wa-sale-form">
                        <div class="bbh-wa-sale-grid">
                            <div class="bbh-wa-field">
                                <label for="wa-sale-qty">Jumlah (unit)<span class="bbh-wa-required">*</span></label>
                                <input
                                    id="wa-sale-qty"
                                    type="number"
                                    min="1"
                                    max="{{ \App\Filament\Support\FormPenjualan::MAX_QUANTITY }}"
                                    step="1"
                                    wire:model="saleQuantity"
                                    class="bbh-wa-input"
                                    required
                                >
                                @error('saleQuantity')
                                    <p class="bbh-wa-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="bbh-wa-field">
                                <label for="wa-sale-date">Tanggal Penjualan<span class="bbh-wa-required">*</span></label>
                                <input
                                    id="wa-sale-date"
                                    type="date"
                                    max="{{ now()->toDateString() }}"
                                    wire:model="saleSoldAt"
                                    class="bbh-wa-input"
                                    required
                                >
                                @error('saleSoldAt')
                                    <p class="bbh-wa-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="bbh-wa-field">
                            <label for="wa-sale-total">Total Dibayar<span class="bbh-wa-required">*</span></label>
                            <div class="bbh-wa-input-group">
                                <span class="bbh-wa-input-prefix">Rp</span>
                                <input
                                    id="wa-sale-total"
                                    type="number"
                                    min="0"
                                    max="{{ \App\Filament\Support\FormPenjualan::MAX_TOTAL_PAID }}"
                                    step="1"
                                    wire:model="saleTotalPaid"
                                    required
                                >
                            </div>
                            <p class="bbh-wa-help">Isi harga deal untuk semua unit, tanpa ongkos kirim.</p>
                            @error('saleTotalPaid')
                                <p class="bbh-wa-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="bbh-wa-field">
                            <label for="wa-sale-note">Catatan (opsional)</label>
                            <input
                                id="wa-sale-note"
                                type="text"
                                maxlength="150"
                                wire:model="saleNote"
                                class="bbh-wa-input"
                            >
                            @error('saleNote')
                                <p class="bbh-wa-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="bbh-wa-field">
                            <label for="wa-sale-stock" style="display: flex; align-items: center; gap: 0.5rem;">
                                <input id="wa-sale-stock" type="checkbox" wire:model="saleReduceStock">
                                Kurangi stok otomatis
                            </label>
                            <p class="bbh-wa-help">Matikan bila barang dibuat baru atau pre-order.</p>
                        </div>

                        <div class="bbh-wa-sale-actions">
                            <button type="submit" class="bbh-wa-btn-primary bbh-wa-btn-footer">
                                Simpan Penjualan
                            </button>
                            <button
                                type="button"
                                wire:click="cancelSaleForm"
                                class="bbh-wa-btn-secondary bbh-wa-btn-footer"
                            >
                                Batal
                            </button>
                        </div>
                    </form>
                @else
                    <div class="bbh-wa-modal-header">
                        <div>
                            <h2 id="wa-order-modal-title" class="bbh-wa-modal-title">
                                Konfirmasi Pesanan WhatsApp
                            </h2>
                            @if ($pendingOrders->isNotEmpty())
                                <p class="bbh-wa-modal-subtitle">
                                    Ada {{ $pendingOrders->count() }} klik tombol pesan yang belum dikonfirmasi. Cocokkan dulu dengan chat WhatsApp.
                                </p>
                            @endif
                        </div>

                        <button
                            type="button"
                            wire:click="remindLater"
                            class="bbh-wa-modal-close"
                            aria-label="Tutup"
                        >
                            <x-filament::icon icon="heroicon-o-x-mark" style="width: 1.25rem; height: 1.25rem;" />
                        </button>
                    </div>

                    @if ($pendingOrders->isNotEmpty())
                        <div class="bbh-wa-modal-list">
                            <div class="bbh-wa-modal-cols">
                                <div>Produk</div>
                                <div>Jumlah</div>
                                <div>Estimasi</div>
                                <div style="text-align: right;">Aksi</div>
                            </div>

                            <div>
                                @foreach ($pendingOrders as $order)
                                    <div class="bbh-wa-modal-row">
                                        <div>
                                            <p class="bbh-wa-modal-product">
                                                {{ $order->product?->name_id ?? 'Produk dihapus' }}
                                            </p>
                                            <p class="bbh-wa-modal-time">
                                                {{ $order->created_at?->translatedFormat('d M Y, H.i') }}
                                            </p>
                                        </div>
                                        <div class="bbh-wa-modal-qty">
                                            {{ $order->quantity }} unit
                                        </div>
                                        <div class="bbh-wa-modal-total">
                                            {{ $order->formattedEstimatedTotal() }}
                                        </div>
                                        <div class="bbh-wa-modal-actions">
                                            <button
                                                type="button"
                                                wire:click="startConfirmOrder({{ $order->id }})"
                                                class="bbh-wa-btn-primary"
                                            >
                                                Jadi Beli
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="cancelOrder({{ $order->id }})"
                                                class="bbh-wa-btn-secondary"
                                            >
                                                Batal
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($lastConfirmedReminder !== null)
                        <div class="bbh-wa-modal-reminder">
                            <div>
                                <p style="margin: 0; font-weight: 600;">Penjualan tersimpan</p>
                                <p style="margin: 0.125rem 0 0;">{{ $lastConfirmedReminder['message'] }}</p>
                            </div>
                            <a
                                href="{{ $lastConfirmedReminder['update_stock_url'] }}"
                                class="bbh-wa-btn-primary"
                            >
                                Lihat Stok
                            </a>
                        </div>
                    @endif

                    <div class="bbh-wa-modal-footer">
                        @if ($pendingOrders->isEmpty())
                            <button
                                type="button"
                                wire:click="closeModal"
                                class="bbh-wa-btn-secondary bbh-wa-btn-footer"
                            >
                                Tutup
                            </button>
                        @else
                            <button
                                type="button"
                                wire:click="remindLater"
                                class="bbh-wa-btn-secondary bbh-wa-btn-footer"
                            >
                                Ingatkan Nanti
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
