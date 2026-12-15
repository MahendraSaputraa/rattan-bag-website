<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    public ?int $pendingUpdateStockId = null;

    public function mount(): void
    {
        parent::mount();

        $productId = request()->query('update_stock');

        if (is_numeric($productId) && Product::query()->whereKey((int) $productId)->exists()) {
            $this->pendingUpdateStockId = (int) $productId;
        }
    }

    public function getFooter(): ?View
    {
        if ($this->pendingUpdateStockId === null) {
            return null;
        }

        return view('filament.products.auto-open-update-stock', [
            'productId' => $this->pendingUpdateStockId,
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Produk'),
        ];
    }
}
