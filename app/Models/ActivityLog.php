<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    public const JENIS = [
        'Product' => 'Produk',
        'ProductImage' => 'Foto Produk',
        'Category' => 'Kategori',
        'WhatsappOrder' => 'Pesanan',
        'Testimonial' => 'Testimoni',
        'Setting' => 'Pengaturan',
        'User' => 'Akun',
    ];

    private const KOLOM = [
        'name_id' => 'Nama', 'name_en' => 'Nama (Inggris)', 'name' => 'Nama',
        'code' => 'Kode', 'slug' => 'Slug', 'category_id' => 'Kategori',
        'description_id' => 'Deskripsi', 'description_en' => 'Deskripsi (Inggris)',
        'cultural_narrative_id' => 'Cerita', 'cultural_narrative_en' => 'Cerita (Inggris)',
        'price' => 'Harga', 'stock' => 'Stok', 'weight_grams' => 'Berat (gram)',
        'preorder_lead_time_id' => 'Lama Pre-Order',
        'preorder_lead_time_en' => 'Lama Pre-Order (Inggris)',
        'is_active' => 'Aktif', 'is_favorite' => 'Favorit',
        'favorite_order' => 'Urutan Favorit', 'image_path' => 'Foto',
        'sort_order' => 'Urutan', 'product_id' => 'Produk', 'quantity' => 'Jumlah',
        'estimated_total' => 'Estimasi', 'total_paid' => 'Total Dibayar',
        'sold_at' => 'Tanggal Penjualan', 'sales_note' => 'Catatan',
        'source' => 'Sumber', 'status' => 'Status', 'locale' => 'Bahasa',
        'buyer_name' => 'Nama Pembeli', 'buyer_role_id' => 'Kota',
        'buyer_role_en' => 'Kota (Inggris)', 'content_id' => 'Isi',
        'content_en' => 'Isi (Inggris)', 'rating' => 'Penilaian', 'photos' => 'Foto',
        'email' => 'Email', 'password' => 'Kata Sandi', 'is_admin' => 'Akses Panel',
        'role' => 'Peran', 'key' => 'Kunci', 'value' => 'Nilai',
    ];

    protected $fillable = [
        'user_id', 'user_name', 'action', 'subject_type',
        'subject_id', 'subject_name', 'details',
    ];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    /**
     * Riwayat hanya bisa ditambah, tidak bisa diubah atau dihapus.
     */
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Riwayat tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Riwayat tidak dapat dihapus.'));
    }

    /**
     * @return array<int, string>
     */
    public function ringkasan(): array
    {
        return collect($this->details)
            ->map(fn (array $d, string $kolom): string => (self::KOLOM[$kolom] ?? $kolom)
                .': '.($d[0] ?? '-').' → '.($d[1] ?? '-'))
            ->values()
            ->all();
    }
}
