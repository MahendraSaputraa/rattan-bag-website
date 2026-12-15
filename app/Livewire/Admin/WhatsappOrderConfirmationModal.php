<?php

namespace App\Livewire\Admin;

use App\Filament\Resources\ProductResource;
use App\Models\WhatsappOrder;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class WhatsappOrderConfirmationModal extends Component
{
    public bool $isOpen = false;

    /**
     * @var array{product_name: string, quantity: int, update_stock_url: string}|null
     */
    public ?array $lastConfirmedReminder = null;

    public function mount(): void
    {
        if (! auth()->user()?->is_admin) {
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

    public function confirmOrder(int $orderId): void
    {
        if (! auth()->user()?->is_admin) {
            return;
        }

        $order = WhatsappOrder::query()->pending()->with('product')->find($orderId);

        if (! $order) {
            return;
        }

        $order->update([
            'status' => WhatsappOrder::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);

        $productName = $order->product?->name_id ?? 'Produk';
        $updateStockUrl = ProductResource::getUrl('index', ['update_stock' => $order->product_id]);

        Notification::make()
            ->warning()
            ->title('Pengingat Perbarui Stok')
            ->body("Kurangi stok {$productName} sebanyak {$order->quantity} unit")
            ->persistent()
            ->actions([
                Action::make('updateStock')
                    ->label('Perbarui Stok')
                    ->button()
                    ->color('warning')
                    ->url($updateStockUrl),
            ])
            ->send();

        $this->lastConfirmedReminder = [
            'product_name' => $productName,
            'quantity' => $order->quantity,
            'update_stock_url' => $updateStockUrl,
        ];

        $this->dispatch('whatsapp-order-updated');
    }

    public function cancelOrder(int $orderId): void
    {
        if (! auth()->user()?->is_admin) {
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
        session()->put('whatsapp_order_modal_dismissed', true);
        $this->isOpen = false;
    }

    public function closeModal(): void
    {
        $this->lastConfirmedReminder = null;
        $this->isOpen = false;
    }

    public function render(): View
    {
        return view('livewire.admin.whatsapp-order-confirmation-modal', [
            'pendingOrders' => $this->pendingOrders,
        ]);
    }
}
