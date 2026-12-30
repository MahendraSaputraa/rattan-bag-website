<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Testimonial;
use App\Support\FotoTestimoni;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class TestimonialController extends Controller
{
    public function index(): View
    {
        return view('testimoni', [
            'testimoni' => Testimonial::query()->tampil()->paginate(12),
            'produk' => Product::query()->active()->orderBy('name_id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Kolom jebakan: hanya bot yang mengisinya
        if ($request->filled('website')) {
            return back()->with('terkirim', true);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:80'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
            'content' => ['required', 'string', 'min:10', 'max:1000'],
            'photos' => ['nullable', 'array', 'max:4'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
            'consent' => ['accepted'],
        ]);

        $savedPhotos = [];
        $inggris = app()->getLocale() === 'en';
        $city = filled($data['city'] ?? null) ? trim((string) $data['city']) : null;
        $content = trim((string) $data['content']);

        try {
            foreach ($data['photos'] ?? [] as $photo) {
                $savedPhotos[] = FotoTestimoni::simpan($photo);
            }

            Testimonial::query()->create([
                'buyer_name' => trim((string) $data['name']),
                'rating' => (int) $data['rating'],
                'product_id' => isset($data['product_id']) ? (int) $data['product_id'] : null,
                'buyer_role_id' => $city,
                'buyer_role_en' => $inggris ? $city : null,
                'content_id' => $content,
                'content_en' => $inggris ? $content : null,
                'photos' => $savedPhotos !== [] ? $savedPhotos : null,
                'status' => Testimonial::STATUS_PENDING,
                'is_active' => true,
                'consented_at' => now(),
            ]);
        } catch (Throwable $e) {
            if ($savedPhotos !== []) {
                Storage::disk('public')->delete($savedPhotos);
            }

            if ($e instanceof RuntimeException) {
                throw ValidationException::withMessages([
                    'photos' => __('ui.testimoni_foto_gagal'),
                ]);
            }

            throw $e;
        }

        return redirect()
            ->to(route('testimoni', ['locale' => app()->getLocale()]).'#tulis-testimoni')
            ->with('terkirim', true);
    }
}
