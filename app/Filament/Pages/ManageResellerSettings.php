<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Validator;

class ManageResellerSettings extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string | \UnitEnum | null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Pengaturan Reseller & Toko';

    protected static ?string $title = 'Pengaturan Reseller & Toko';

    protected static ?int $navigationSort = 1;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->data = [
            'reseller_min_qty' => (int) Setting::getValue('reseller_min_qty', 20),
            'reseller_discount_percent' => (float) Setting::getValue('reseller_discount_percent', 15),
            'whatsapp_number' => (string) Setting::getValue('whatsapp_number', '6281238409120'),
            'visit_retention_days' => (int) Setting::getValue('visit_retention_days', 365),
            'visit_timeout_minutes' => (int) Setting::getValue('visit_timeout_minutes', 30),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    Section::make('Aturan Harga Reseller')
                        ->description('Atur batas jumlah pesanan dan persentase diskon reseller tanpa mengubah kode.')
                        ->schema([
                            TextInput::make('reseller_min_qty')
                                ->label('Batas Minimum Harga Normal (Unit)')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->required()
                                ->helperText('Pesanan di atas angka ini (mis. mulai 21 jika diisi 20) memakai harga reseller.'),
                            TextInput::make('reseller_discount_percent')
                                ->label('Persentase Diskon Reseller (%)')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(99)
                                ->suffix('%')
                                ->required(),
                        ])
                        ->columns(2),

                    Section::make('Kontak & Privasi Kunjungan')
                        ->schema([
                            TextInput::make('whatsapp_number')
                                ->label('Nomor WhatsApp Pemilik (Format 628...)')
                                ->required()
                                ->regex('/^62[0-9]{8,15}$/')
                                ->helperText('Gunakan kode negara 62 tanpa tanda + atau spasi, contoh: 6281238409120.'),
                            TextInput::make('visit_retention_days')
                                ->label('Masa Simpan Riwayat Kunjungan (Hari)')
                                ->numeric()
                                ->integer()
                                ->minValue(30)
                                ->maxValue(1095)
                                ->required()
                                ->helperText('Bawaan 365 hari (12 bulan). Data lebih lama dihapus otomatis.'),
                            TextInput::make('visit_timeout_minutes')
                                ->label('Batas Sesi Tidak Aktif (Menit)')
                                ->numeric()
                                ->integer()
                                ->minValue(5)
                                ->maxValue(180)
                                ->required()
                                ->helperText('Bawaan 30 menit tanpa ping dianggap sesi kunjungan baru.'),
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
        $validated = Validator::make($this->data ?? [], [
            'reseller_min_qty' => ['required', 'integer', 'min:1'],
            'reseller_discount_percent' => ['required', 'numeric', 'min:0', 'max:99'],
            'whatsapp_number' => ['required', 'regex:/^62[0-9]{8,15}$/'],
            'visit_retention_days' => ['required', 'integer', 'min:30', 'max:1095'],
            'visit_timeout_minutes' => ['required', 'integer', 'min:5', 'max:180'],
        ])->validate();

        foreach ($validated as $key => $value) {
            Setting::setValue($key, $value);
        }

        Notification::make()
            ->success()
            ->title('Pengaturan berhasil disimpan')
            ->send();
    }
}
