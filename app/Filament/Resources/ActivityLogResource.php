<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityLogResource\Pages;
use App\Models\ActivityLog;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $modelLabel = 'Riwayat Aktivitas';

    protected static ?string $pluralModelLabel = 'Riwayat Aktivitas';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return auth()->user()?->pemilik() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y, H.i'),
                TextColumn::make('user_name')->label('Admin')->searchable(),
                TextColumn::make('action')
                    ->label('Tindakan')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Menghapus' => 'danger',
                        'Mengubah' => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('subject_type')
                    ->label('Jenis Data')
                    ->formatStateUsing(fn (string $state): string => ActivityLog::JENIS[$state] ?? $state),
                TextColumn::make('subject_name')->label('Data')->searchable()->wrap(),
                TextColumn::make('perubahan')
                    ->label('Perubahan')
                    ->state(fn (ActivityLog $record): array => $record->ringkasan())
                    ->listWithLineBreaks()
                    ->limitList(4)
                    ->expandableLimitedList()
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Admin')
                    ->options(fn (): array => User::query()->where('is_admin', true)->pluck('name', 'id')->all()),
                SelectFilter::make('action')
                    ->label('Tindakan')
                    ->options(['Menambah' => 'Menambah', 'Mengubah' => 'Mengubah', 'Menghapus' => 'Menghapus']),
                SelectFilter::make('subject_type')
                    ->label('Jenis Data')
                    ->options(ActivityLog::JENIS),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivityLogs::route('/'),
        ];
    }
}
