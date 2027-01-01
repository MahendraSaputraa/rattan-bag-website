<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Validator;

class ManageWholesaleSettings extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calculator';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Pengaturan Wholesale';

    protected static ?string $title = 'Pengaturan Wholesale';

    protected static ?int $navigationSort = 1;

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
            'reseller_min_qty' => (int) Setting::getValue('reseller_min_qty', 10),
            'reseller_discount_percent' => (float) Setting::getValue('reseller_discount_percent', 20),
            'wholesale_allow_mix_models' => (string) Setting::getValue('wholesale_allow_mix_models', '1') === '1',
            'wholesale_mix_note_id' => (string) Setting::getValue('wholesale_mix_note_id', 'Pembeli wholesale dapat mencampur beberapa model dalam satu pesanan selama total jumlah memenuhi batas minimum.'),
            'wholesale_mix_note_en' => (string) Setting::getValue('wholesale_mix_note_en', 'Wholesale buyers may mix multiple models in a single order as long as the total quantity meets the minimum threshold.'),
            'wholesale_lead_time_id' => (string) Setting::getValue('wholesale_lead_time_id', '14 hingga 21 hari kerja'),
            'wholesale_lead_time_en' => (string) Setting::getValue('wholesale_lead_time_en', '14 to 21 working days'),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    Section::make('Aturan Harga Wholesale')
                        ->description('Atur batas jumlah pesanan dan persentase diskon wholesale tanpa mengubah kode.')
                        ->schema([
                            TextInput::make('reseller_min_qty')
                                ->label('Minimal Unit Wholesale (unit)')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->required()
                                ->helperText('Pesanan mulai dari angka ini memakai harga wholesale. Contoh: isi 10, maka 1–9 unit harga normal dan mulai 10 unit mendapat diskon.'),
                            TextInput::make('reseller_discount_percent')
                                ->label('Persentase Diskon Wholesale (%)')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(99)
                                ->suffix('%')
                                ->required()
                                ->helperText('Potongan harga untuk pesanan mulai dari batas minimal, 0 sampai 99%.'),
                        ])
                        ->columns(2),

                    Section::make('Ketentuan Pemesanan Wholesale')
                        ->description('Informasi aturan campur model dan estimasi lama pengerjaan pesanan khusus / pre-order.')
                        ->schema([
                            Toggle::make('wholesale_allow_mix_models')
                                ->label('Boleh Mencampur Model dalam Satu Pesanan Wholesale')
                                ->default(true)
                                ->columnSpanFull(),
                            Textarea::make('wholesale_mix_note_id')
                                ->label('Keterangan Campur Model (Indonesia)')
                                ->nullable()
                                ->rows(2),
                            Textarea::make('wholesale_mix_note_en')
                                ->label('Keterangan Campur Model (Inggris)')
                                ->nullable()
                                ->rows(2),
                            TextInput::make('wholesale_lead_time_id')
                                ->label('Lama Pengerjaan Pre-Order / Pesanan Khusus (Indonesia)')
                                ->nullable()
                                ->maxLength(150),
                            TextInput::make('wholesale_lead_time_en')
                                ->label('Lama Pengerjaan Pre-Order / Pesanan Khusus (Inggris)')
                                ->nullable()
                                ->maxLength(150),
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
        $validated = Validator::make(['data' => $this->data ?? []], [
            'data.reseller_min_qty' => ['required', 'integer', 'min:1'],
            'data.reseller_discount_percent' => ['required', 'numeric', 'min:0', 'max:99'],
            'data.wholesale_allow_mix_models' => ['boolean'],
            'data.wholesale_mix_note_id' => ['nullable', 'string', 'max:500'],
            'data.wholesale_mix_note_en' => ['nullable', 'string', 'max:500'],
            'data.wholesale_lead_time_id' => ['nullable', 'string', 'max:150'],
            'data.wholesale_lead_time_en' => ['nullable', 'string', 'max:150'],
        ])->validate();

        $data = $validated['data'];

        Setting::setValue('reseller_min_qty', $data['reseller_min_qty']);
        Setting::setValue('reseller_discount_percent', $data['reseller_discount_percent']);
        Setting::setValue('wholesale_allow_mix_models', ! empty($data['wholesale_allow_mix_models']) ? '1' : '0');
        Setting::setValue('wholesale_mix_note_id', $data['wholesale_mix_note_id'] ?? '');
        Setting::setValue('wholesale_mix_note_en', $data['wholesale_mix_note_en'] ?? '');
        Setting::setValue('wholesale_lead_time_id', $data['wholesale_lead_time_id'] ?? '');
        Setting::setValue('wholesale_lead_time_en', $data['wholesale_lead_time_en'] ?? '');

        Notification::make()
            ->success()
            ->title('Pengaturan wholesale berhasil disimpan')
            ->send();
    }
}
