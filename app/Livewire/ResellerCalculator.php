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
    public ?int $productId = null;

    public string $quantity = '25';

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
            $this->productId = $firstProduct->id;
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

        if (in_array($property, ['productId', 'quantity'], true)) {
            $this->calculateEstimate();
        }
    }

    public function calculateEstimate(): void
    {
        app()->setLocale($this->locale);

        try {
            $validated = $this->validate(
                [
                    'productId' => ['required', 'integer', 'exists:products,id'],
                    'quantity' => ['required', 'regex:/^[1-9][0-9]*$/', 'integer', 'min:1', 'max:100000'],
                ],
                [
                    'quantity.required' => __('ui.reseller.validation_qty_min'),
                    'quantity.regex' => __('ui.reseller.validation_qty_integer'),
                    'quantity.integer' => __('ui.reseller.validation_qty_integer'),
                    'quantity.min' => __('ui.reseller.validation_qty_min'),
                ]
            );
        } catch (ValidationException $e) {
            $this->estimate = null;
            throw $e;
        }

        $product = Product::query()->active()->find($validated['productId']);

        if (! $product) {
            $this->estimate = null;

            return;
        }

        $calculator = app(ResellerPriceCalculator::class);
        $this->estimate = $calculator->calculate($product->price, (int) $validated['quantity']);
        $this->estimate['product_name'] = $product->translated('name', $this->locale);
    }

    public function getProductsProperty(): Collection
    {
        return Product::query()->active()->orderBy('name_id')->get();
    }

    public function getWhatsappUrlProperty(): string
    {
        if (! $this->estimate) {
            return PublicHelper::whatsappUrl(__('ui.catalog.wa_general_message'));
        }

        $totalFormatted = 'Rp '.number_format($this->estimate['total_estimate'], 0, ',', '.');
        $message = __('ui.reseller.wa_reseller_message', [
            'product' => $this->estimate['product_name'],
            'qty' => $this->estimate['quantity'],
            'total' => $totalFormatted,
        ], $this->locale);

        return PublicHelper::whatsappUrl($message);
    }

    public function proceedToWhatsapp(Request $request, WhatsappOrderRecorder $recorder): void
    {
        $this->calculateEstimate();

        if (! $this->estimate) {
            return;
        }

        $product = Product::query()->active()->find($this->productId);

        if (! $product) {
            return;
        }

        $recorder->record(
            $request,
            $product,
            (int) $this->estimate['quantity'],
            (int) $this->estimate['total_estimate'],
            $this->locale,
            WhatsappOrder::SOURCE_CALCULATOR,
            checkBot: false
        );

        $this->dispatch('open-whatsapp-url', url: $this->whatsappUrl);
    }

    public function render(): View
    {
        app()->setLocale($this->locale);

        return view('livewire.reseller-calculator', [
            'products' => $this->products,
            'whatsappUrl' => $this->whatsappUrl,
        ]);
    }
}
