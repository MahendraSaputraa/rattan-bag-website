<?php

namespace App\Livewire\Admin;

use App\Filament\Resources\ProductResource;
use App\Filament\Support\FormPenjualan;
use App\Models\Product;
use App\Models\WhatsappOrder;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class WhatsappOrderConfirmationModal extends Component
{
    public bool $isOpen = false;

    public ?int $confirmingOrderId = null;

    public string|int|null $saleQuantity = null;

    public string|int|null $saleTotalPaid = null;

    public ?string $saleSoldAt = null;

    public ?string $saleNote = null;

    public bool $saleReduceStock = true;

    /**
     * @var array{message: string, update_stock_url: string}|null
     */
    public ?array $lastConfirmedReminder = null;

    public function mount(): void
    {
        if (! auth()->user()?->adminAktif()) {
            return;
        }

        $hasPending = WhatsappOrder::query()->pending()->exists();
        $this->isOpen = $hasPending && ! session()->get('whatsapp_order_modal_dismissed', false);
    }

    #[On('whatsapp-order-updated')]
    public function syncVisibility(): void
    {
        if ($this->lastConfirmedReminder === null && ! WhatsappOrder::query()->pending()->exists()) {
            $this->isOpen = false;
        }
    }

    public function getPendingOrdersProperty(): Collection
    {
        return WhatsappOrder::query()
            ->pending()
            ->with('product')
            ->latest('created_at')
            ->get();
    }

    public function getConfirmingOrderProperty(): ?WhatsappOrder
    {
        if ($this->confirmingOrderId === null) {
            return null;
        }

        return WhatsappOrder::query()
            ->pending()
            ->with('product')
            ->find($this->confirmingOrderId);
    }

    public function startConfirmOrder(int $orderId): void
    {
        if (! auth()->user()?->adminAktif()) {
            return;
        }

        $order = WhatsappOrder::query()->pending()->with('product')->find($orderId);

        if (! $order) {
            return;
        }

        $this->resetValidation();
        $this->confirmingOrderId = $order->id;
        $this->saleQuantity = $order->quantity;
        $this->saleTotalPaid = $order->estimated_total
            ?? FormPenjualan::hargaNormal($order->product_id, $order->quantity);
        $this->saleSoldAt = now()->toDateString();
        $this->saleNote = $order->sales_note ?? '';
        $this->saleReduceStock = true;
    }

    public function cancelSaleForm(): void
    {
        $this->resetSaleForm();
    }

    public function confirmOrder(): void
    {
        if (! auth()->user()?->adminAktif() || $this->confirmingOrderId === null) {
            return;
        }

        $validated = $this->validate(
            [
                'saleQuantity' => ['required', 'integer', 'min:1', 'max:'.FormPenjualan::MAX_QUANTITY],
                'saleTotalPaid' => ['required', 'integer', 'min:0', 'max:'.FormPenjualan::MAX_TOTAL_PAID],
                'saleSoldAt' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'saleNote' => ['nullable', 'string', 'max:150'],
                'saleReduceStock' => ['boolean'],
            ],
            [
                'saleQuantity.required' => 'Jumlah wajib diisi.',
                'saleQuantity.integer' => 'Jumlah harus berupa bilangan bulat.',
                'saleQuantity.min' => 'Jumlah minimal 1 unit.',
                'saleQuantity.max' => 'Jumlah maksimal '.number_format(FormPenjualan::MAX_QUANTITY, 0, ',', '.').' unit.',
                'saleTotalPaid.required' => 'Total dibayar wajib diisi.',
                'saleTotalPaid.integer' => 'Total dibayar harus berupa angka bulat.',
                'saleTotalPaid.min' => 'Total dibayar tidak boleh negatif.',
                'saleTotalPaid.max' => 'Total dibayar melebihi batas maksimum.',
                'saleSoldAt.required' => 'Tanggal penjualan wajib diisi.',
                'saleSoldAt.date_format' => 'Format tanggal penjualan tidak valid.',
                'saleSoldAt.before_or_equal' => 'Tanggal penjualan tidak boleh melebihi hari ini.',
                'saleNote.max' => 'Catatan maksimal 150 karakter.',
            ]
        );

        $order = DB::transaction(function () use ($validated): ?WhatsappOrder {
            $productId = WhatsappOrder::query()->whereKey($this->confirmingOrderId)->value('product_id');
            if ($productId !== null) {
                Product::query()->lockForUpdate()->find($productId);
            }
            $locked = WhatsappOrder::query()->pending()->lockForUpdate()->with('product')->find($this->confirmingOrderId);

            if (! $locked) {
                return null;
            }

            $locked->update([
                'quantity' => (int) $validated['saleQuantity'],
                'total_paid' => (int) $validated['saleTotalPaid'],
                'sold_at' => $validated['saleSoldAt'],
                'sales_note' => FormPenjualan::normalizeNote($validated['saleNote'] ?? null),
                'status' => WhatsappOrder::STATUS_CONFIRMED,
                'confirmed_at' => now(),
            ]);

            $locked->aturStok($validated['saleReduceStock'] ? $locked->quantity : 0);

            return $locked;
        });

        if (! $order) {
            $this->resetSaleForm();

            return;
        }

        FormPenjualan::notifyStok($order);

        $updateStockUrl = ProductResource::getUrl('index', ['update_stock' => $order->product_id]);

        $this->lastConfirmedReminder = [
            'message' => FormPenjualan::keteranganStok($order),
            'update_stock_url' => $updateStockUrl,
        ];

        $this->resetSaleForm();
        $this->dispatch('whatsapp-order-updated');
    }

    public function cancelOrder(int $orderId): void
    {
        if (! auth()->user()?->adminAktif()) {
            return;
        }

        $order = WhatsappOrder::query()->pending()->find($orderId);

        if (! $order) {
            return;
        }

        $order->update([
            'status' => WhatsappOrder::STATUS_CANCELLED,
            'confirmed_at' => now(),
        ]);

        Notification::make()
            ->info()
            ->title('Pesanan ditandai Batal')
            ->body('Stok produk tidak berubah.')
            ->send();

        if ($this->lastConfirmedReminder === null && ! WhatsappOrder::query()->pending()->exists()) {
            $this->isOpen = false;
        }

        $this->dispatch('whatsapp-order-updated');
    }

    public function remindLater(): void
    {
        $this->resetSaleForm();
        session()->put('whatsapp_order_modal_dismissed', true);
        $this->isOpen = false;
    }

    public function closeModal(): void
    {
        $this->resetSaleForm();
        $this->lastConfirmedReminder = null;
        $this->isOpen = false;
    }

    private function resetSaleForm(): void
    {
        $this->confirmingOrderId = null;
        $this->saleQuantity = null;
        $this->saleTotalPaid = null;
        $this->saleSoldAt = null;
        $this->saleNote = null;
        $this->saleReduceStock = true;
        $this->resetValidation();
    }

    public function render(): View
    {
        return view('livewire.admin.whatsapp-order-confirmation-modal', [
            'pendingOrders' => $this->isOpen ? $this->pendingOrders : collect(),
            'confirmingOrder' => $this->isOpen ? $this->confirmingOrder : null,
        ]);
    }
}
