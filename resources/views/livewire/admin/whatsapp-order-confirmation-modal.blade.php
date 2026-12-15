<div>
    @if ($isOpen && ($pendingOrders->isNotEmpty() || $lastConfirmedReminder !== null))
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-950/60 p-4 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            aria-labelledby="wa-order-modal-title"
        >
            <div class="w-full max-w-2xl rounded-xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-white/10 dark:bg-gray-900">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="wa-order-modal-title" class="text-lg font-semibold text-gray-950 dark:text-white">
                            Konfirmasi Pesanan WhatsApp
                        </h2>
                        @if ($pendingOrders->isNotEmpty())
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                                Ada {{ $pendingOrders->count() }} pesanan yang belum dikonfirmasi. Apakah pembeli jadi membeli?
                            </p>
                        @endif
                    </div>

                    <button
                        type="button"
                        wire:click="remindLater"
                        class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-white/10 dark:hover:text-gray-200"
                        aria-label="Tutup"
                    >
                        <x-filament::icon icon="heroicon-o-x-mark" class="h-5 w-5" />
                    </button>
                </div>

                @if ($pendingOrders->isNotEmpty())
                    <div class="mt-5 max-h-80 overflow-y-auto">
                        <div class="mb-2 hidden grid-cols-12 gap-3 px-3 text-xs font-medium tracking-wider text-gray-500 uppercase sm:grid dark:text-gray-400">
                            <div class="col-span-5">Produk</div>
                            <div class="col-span-2">Jumlah</div>
                            <div class="col-span-2">Estimasi</div>
                            <div class="col-span-3 text-right">Aksi</div>
                        </div>

                        <div class="space-y-2">
                            @foreach ($pendingOrders as $order)
                                <div class="grid grid-cols-1 items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 p-3 sm:grid-cols-12 dark:border-white/10 dark:bg-white/5">
                                    <div class="sm:col-span-5">
                                        <p class="text-sm font-medium text-gray-950 dark:text-white">
                                            {{ $order->product?->name_id ?? 'Produk dihapus' }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                            {{ $order->created_at?->translatedFormat('d M Y, H.i') }}
                                        </p>
                                    </div>
                                    <div class="text-sm text-gray-700 sm:col-span-2 dark:text-gray-200">
                                        {{ $order->quantity }} unit
                                    </div>
                                    <div class="text-sm font-medium text-gray-900 tabular-nums sm:col-span-2 dark:text-gray-100">
                                        {{ $order->formattedEstimatedTotal() }}
                                    </div>
                                    <div class="flex items-center justify-end gap-2 sm:col-span-3">
                                        <button
                                            type="button"
                                            wire:click="confirmOrder({{ $order->id }})"
                                            class="inline-flex items-center rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-amber-500"
                                        >
                                            Jadi Beli
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="cancelOrder({{ $order->id }})"
                                            class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-100 dark:border-white/20 dark:bg-transparent dark:text-gray-200 dark:hover:bg-white/10"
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
                    <div class="mt-4 flex flex-col justify-between gap-3 rounded-lg border border-amber-400 bg-amber-50 p-3.5 sm:flex-row sm:items-center dark:border-amber-500/60 dark:bg-amber-500/10">
                        <div class="text-sm text-amber-900 dark:text-amber-200">
                            <p class="font-semibold">Pengingat Perbarui Stok:</p>
                            <p>"Kurangi stok {{ $lastConfirmedReminder['product_name'] }} sebanyak {{ $lastConfirmedReminder['quantity'] }} unit"</p>
                        </div>
                        <a
                            href="{{ $lastConfirmedReminder['update_stock_url'] }}"
                            class="inline-flex shrink-0 items-center justify-center rounded-lg bg-amber-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-amber-500"
                        >
                            Perbarui Stok
                        </a>
                    </div>
                @endif

                <div class="mt-5 flex items-center justify-end gap-3">
                    @if ($pendingOrders->isEmpty())
                        <button
                            type="button"
                            wire:click="closeModal"
                            class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-white/20 dark:bg-transparent dark:text-gray-200 dark:hover:bg-white/10"
                        >
                            Tutup
                        </button>
                    @else
                        <button
                            type="button"
                            wire:click="remindLater"
                            class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-white/20 dark:bg-transparent dark:text-gray-200 dark:hover:bg-white/10"
                        >
                            Ingatkan Nanti
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
