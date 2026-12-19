<?php

namespace App\Livewire;

use App\Models\Product;
use App\Models\WhatsappOrder;
use App\Services\ResellerPriceCalculator;
use App\Services\WhatsappOrderRecorder;
use App\Support\PublicHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;

class ResellerCalculator extends Component
{
    /**
     * @var array<int, array{product_id: int|string|null, quantity: string}>
     */
    public array $items = [];

    public string $locale = 'id';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $estimate = null;

    public function mount(): void
    {
        $this->locale = app()->getLocale();
        $firstProduct = Product::query()->active()->orderBy('name_id')->first();

        if ($firstProduct) {
            $this->items = [
                [
                    'product_id' => $firstProduct->id,
                    'quantity' => '10',
                ],
            ];
            $this->calculateEstimate();
        }
    }

    public function hydrate(): void
    {
        app()->setLocale($this->locale);
    }

    public function updated(string $property): void
    {
        app()->setLocale($this->locale);

        if (str_starts_with($property, 'items.')) {
            $this->calculateEstimate();
        }
    }

    public function addItem(): void
    {
        app()->setLocale($this->locale);

        $selectedIds = $this->selectedProductIds;
        $nextProduct = $this->products->first(
            fn (Product $product): bool => ! in_array($product->id, $selectedIds, true)
        );

        if (! $nextProduct) {
            return;
        }

        $this->items[] = [
            'product_id' => $nextProduct->id,
            'quantity' => '1',
        ];

        $this->resetValidation();
        $this->calculateEstimate();
    }

    public function removeItem(int $index): void
    {
        app()->setLocale($this->locale);

        if (count($this->items) <= 1 || ! array_key_exists($index, $this->items)) {
            return;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);

        $this->resetValidation();
        $this->calculateEstimate();
    }

    public function calculateEstimate(): void
    {
        app()->setLocale($this->locale);

        if (empty($this->items)) {
            $this->estimate = null;

            return;
        }

        try {
            $validated = $this->validate(
                [
                    'items' => ['required', 'array', 'min:1'],
                    'items.*.product_id' => ['required', 'integer', 'exists:products,id', 'distinct'],
                    'items.*.quantity' => ['required', 'regex:/^[1-9][0-9]*$/', 'integer', 'min:1', 'max:100000'],
                ],
                [
                    'items.*.product_id.distinct' => __('ui.reseller.validation_product_distinct'),
                    'items.*.quantity.required' => __('ui.reseller.validation_qty_min'),
                    'items.*.quantity.regex' => __('ui.reseller.validation_qty_integer'),
                    'items.*.quantity.integer' => __('ui.reseller.validation_qty_integer'),
                    'items.*.quantity.min' => __('ui.reseller.validation_qty_min'),
                ]
            );
        } catch (ValidationException $e) {
            $this->estimate = null;
            throw $e;
        }

        $productIds = collect($validated['items'])
            ->pluck('product_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $productsById = Product::query()
            ->active()
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $payload = [];
        foreach ($validated['items'] as $row) {
            $product = $productsById->get((int) $row['product_id']);
            if (! $product) {
                $this->estimate = null;

                return;
            }

            $payload[] = [
                'product_id' => $product->id,
                'product_name' => $product->translated('name', $this->locale),
                'product_code' => $product->code,
                'unit_price' => $product->price,
                'quantity' => (int) $row['quantity'],
            ];
        }

        $calculator = app(ResellerPriceCalculator::class);
        $this->estimate = $calculator->calculateMultiple($payload);
    }

    public function getProductsProperty(): Collection
    {
        return Product::query()->active()->orderBy('name_id')->get();
    }

    /**
     * @return array<int, int>
     */
    public function getSelectedProductIdsProperty(): array
    {
        return collect($this->items)
            ->pluck('product_id')
            ->filter(fn ($id): bool => is_numeric($id))
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public function getCanAddMoreProductsProperty(): bool
    {
        return count($this->selectedProductIds) < $this->products->count();
    }

    public function getWhatsappUrlProperty(): string
    {
        if (! $this->estimate || empty($this->estimate['items'])) {
            return PublicHelper::whatsappUrl(__('ui.catalog.wa_general_message'));
        }

        $totalFormatted = 'Rp '.number_format($this->estimate['total_estimate'], 0, ',', '.');
        $estimateItems = $this->estimate['items'];

        if (count($estimateItems) === 1) {
            $single = $estimateItems[0];
            $message = __('ui.reseller.wa_reseller_message', [
                'product' => $single['product_name'],
                'qty' => $single['quantity'],
                'total' => $totalFormatted,
            ], $this->locale);

            return PublicHelper::whatsappUrl($message);
        }

        $unitLabel = __('ui.reseller.units_suffix', [], $this->locale);
        $lines = collect($estimateItems)->map(function (array $item) use ($unitLabel): string {
            $codeSuffix = filled($item['product_code']) ? " ({$item['product_code']})" : '';

            return "- {$item['product_name']}{$codeSuffix}: {$item['quantity']} {$unitLabel}";
        })->implode("\n");

        $message = __('ui.reseller.wa_reseller_multi_message', [
            'items' => $lines,
            'total_qty' => $this->estimate['total_quantity'],
            'total' => $totalFormatted,
        ], $this->locale);

        return PublicHelper::whatsappUrl($message);
    }

    public function proceedToWhatsapp(Request $request, WhatsappOrderRecorder $recorder): void
    {
        $this->calculateEstimate();

        if (! $this->estimate || empty($this->estimate['items'])) {
            return;
        }

        $productIds = collect($this->estimate['items'])->pluck('product_id')->all();
        $productsById = Product::query()->active()->whereIn('id', $productIds)->get()->keyBy('id');

        foreach ($this->estimate['items'] as $item) {
            $product = $productsById->get((int) $item['product_id']);
            if (! $product) {
                continue;
            }

            $recorder->record(
                $request,
                $product,
                (int) $item['quantity'],
                (int) $item['estimated_total'],
                $this->locale,
                WhatsappOrder::SOURCE_CALCULATOR,
                checkBot: false
            );
        }

        $this->dispatch('open-whatsapp-url', url: $this->whatsappUrl);
    }

    public function render(): View
    {
        app()->setLocale($this->locale);

        return view('livewire.reseller-calculator', [
            'products' => $this->products,
            'selectedProductIds' => $this->selectedProductIds,
            'canAddMoreProducts' => $this->canAddMoreProducts,
            'whatsappUrl' => $this->whatsappUrl,
        ]);
    }
}
