<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Validator;

class ManageStoreSettings extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Pengaturan Toko';

    protected static ?string $title = 'Pengaturan Toko';

    protected static ?int $navigationSort = 2;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->pemilik() ?? false;
    }

    public function mount(): void
    {
        $this->data = [
            'whatsapp_number' => (string) Setting::getValue('whatsapp_number', '6281238409120'),
            'store_email' => (string) Setting::getValue('store_email', 'halo@balibelihandycraft.id'),
            'store_address_id' => (string) Setting::getValue('store_address_id', 'Jl. Raya Kerajinan No. 42, Gianyar, Bali 80571'),
            'store_address_en' => (string) Setting::getValue('store_address_en', 'Jl. Raya Kerajinan No. 42, Gianyar, Bali 80571'),
            'store_hours_id' => (string) Setting::getValue('store_hours_id', 'Senin – Sabtu, 09.00 – 17.00 WITA'),
            'store_hours_en' => (string) Setting::getValue('store_hours_en', 'Monday – Saturday, 09:00 – 17:00 WITA'),
            'store_maps_url' => (string) Setting::getValue('store_maps_url', ''),
            'store_maps_embed_url' => (string) Setting::getValue('store_maps_embed_url', ''),
            'visit_retention_days' => (int) Setting::getValue('visit_retention_days', 1095),
            'visit_timeout_minutes' => (int) Setting::getValue('visit_timeout_minutes', 30),
            'order_retention_days' => (int) Setting::getValue('order_retention_days', 3650),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    Section::make('Informasi Kontak & Lokasi Toko')
                        ->description('Kontak dan lokasi bengkel yang tampil pada bagian footer dan halaman Kontak.')
                        ->schema([
                            TextInput::make('whatsapp_number')
                                ->label('Nomor WhatsApp Pemilik')
                                ->required()
                                ->helperText('Format 62 tanpa tanda + atau spasi, contoh 6281238409120. Dipakai semua tombol WhatsApp.'),
                            TextInput::make('store_email')
                                ->label('Email Toko')
                                ->email()
                                ->nullable()
                                ->maxLength(150),
                            Textarea::make('store_address_id')
                                ->label('Alamat Bengkel / Toko (Indonesia)')
                                ->nullable()
                                ->rows(2),
                            Textarea::make('store_address_en')
                                ->label('Alamat Bengkel / Toko (Inggris)')
                                ->nullable()
                                ->rows(2),
                            TextInput::make('store_hours_id')
                                ->label('Jam Buka (Indonesia)')
                                ->nullable()
                                ->maxLength(150),
                            TextInput::make('store_hours_en')
                                ->label('Jam Buka (Inggris)')
                                ->nullable()
                                ->maxLength(150),
                            TextInput::make('store_maps_url')
                                ->label('Tautan Google Maps Bengkel')
                                ->url()
                                ->nullable()
                                ->maxLength(500)
                                ->helperText('Contoh: https://maps.google.com/?q=-8.5409,115.3255'),
                            TextInput::make('store_maps_embed_url')
                                ->label('Tautan Semat (Embed) Google Maps (Opsional)')
                                ->url()
                                ->nullable()
                                ->maxLength(800)
                                ->helperText('Opsional. Harus berawalan https://www.google.com/maps/embed untuk menampilkan peta interaktif di halaman Kontak.'),
                        ])
                        ->columns(2),

                    Section::make('Privasi & Analitik Kunjungan')
                        ->schema([
                            TextInput::make('visit_retention_days')
                                ->label('Masa Simpan Riwayat Kunjungan (hari)')
                                ->numeric()
                                ->integer()
                                ->minValue(30)
                                ->maxValue(3650)
                                ->required()
                                ->helperText('Data kunjungan yang lebih lama dari angka ini dihapus otomatis setiap hari. Bawaan 1.095 hari (3 tahun) agar grafik 3 tahun tetap berisi.'),
                            TextInput::make('visit_timeout_minutes')
                                ->label('Batas Sesi Tidak Aktif (menit)')
                                ->numeric()
                                ->integer()
                                ->minValue(5)
                                ->maxValue(180)
                                ->required()
                                ->helperText('Jika pengunjung diam lebih lama dari angka ini lalu kembali, dihitung sebagai kunjungan baru. Bawaan 30 menit.'),
                            TextInput::make('order_retention_days')
                                ->label('Masa Simpan Data Pesanan (hari)')
                                ->numeric()
                                ->integer()
                                ->minValue(3650)
                                ->maxValue(7300)
                                ->required()
                                ->helperText('Masa simpan minimal 3.650 hari (10 tahun) sesuai Pasal 25 PP Nomor 80 Tahun 2019. Bawaan 3.650 hari (10 tahun).'),
                        ])
                        ->columns(2),
                ])
                    ->statePath('data')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Simpan Pengaturan')
                                ->submit('save'),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        $raw = $this->data ?? [];

        $digitsOnly = preg_replace('/[^0-9]/', '', (string) ($raw['whatsapp_number'] ?? '')) ?? '';
        if (str_starts_with($digitsOnly, '0')) {
            $digitsOnly = '62'.substr($digitsOnly, 1);
        }

        $trimNullable = static function (mixed $value): ?string {
            $trimmed = trim((string) ($value ?? ''));

            return $trimmed === '' ? null : $trimmed;
        };

        $normalized = [
            'whatsapp_number' => $digitsOnly,
            'store_email' => $trimNullable($raw['store_email'] ?? null),
            'store_address_id' => $trimNullable($raw['store_address_id'] ?? null),
            'store_address_en' => $trimNullable($raw['store_address_en'] ?? null),
            'store_hours_id' => $trimNullable($raw['store_hours_id'] ?? null),
            'store_hours_en' => $trimNullable($raw['store_hours_en'] ?? null),
            'store_maps_url' => $trimNullable($raw['store_maps_url'] ?? null),
            'store_maps_embed_url' => $trimNullable($raw['store_maps_embed_url'] ?? null),
            'visit_retention_days' => $raw['visit_retention_days'] ?? null,
            'visit_timeout_minutes' => $raw['visit_timeout_minutes'] ?? null,
            'order_retention_days' => $raw['order_retention_days'] ?? null,
        ];

        $this->data = array_merge($raw, $normalized);

        $validated = Validator::make(
            ['data' => $normalized],
            [
                'data.whatsapp_number' => ['required', 'regex:/^62[0-9]{8,15}$/'],
                'data.store_email' => ['nullable', 'email', 'max:150'],
                'data.store_address_id' => ['nullable', 'string', 'max:300'],
                'data.store_address_en' => ['nullable', 'string', 'max:300'],
                'data.store_hours_id' => ['nullable', 'string', 'max:150'],
                'data.store_hours_en' => ['nullable', 'string', 'max:150'],
                'data.store_maps_url' => ['nullable', 'url', 'max:500'],
                'data.store_maps_embed_url' => ['nullable', 'url', 'max:800', 'starts_with:https://www.google.com/maps/embed'],
                'data.visit_retention_days' => ['required', 'integer', 'min:30', 'max:3650'],
                'data.visit_timeout_minutes' => ['required', 'integer', 'min:5', 'max:180'],
                'data.order_retention_days' => ['required', 'integer', 'min:3650', 'max:7300'],
            ],
            [
                'data.whatsapp_number.required' => 'Nomor WhatsApp Pemilik wajib diisi.',
                'data.whatsapp_number.regex' => 'Format Nomor WhatsApp tidak valid. Gunakan format 628... atau 08... (10–17 digit angka).',
                'data.store_email.email' => 'Format Email Toko tidak valid.',
                'data.store_maps_url.url' => 'Tautan Google Maps harus berupa URL yang valid.',
                'data.store_maps_embed_url.url' => 'Tautan Semat Google Maps harus berupa URL yang valid.',
                'data.store_maps_embed_url.starts_with' => 'Tautan Semat Google Maps harus diawali https://www.google.com/maps/embed.',
                'data.order_retention_days.min' => 'Masa simpan data pesanan minimal 3.650 hari (10 tahun).',
            ]
        )->validate();

        foreach ($validated['data'] as $key => $value) {
            Setting::setValue($key, $value ?? '');
        }

        Notification::make()
            ->success()
            ->title('Pengaturan toko berhasil disimpan')
            ->send();
    }
}
