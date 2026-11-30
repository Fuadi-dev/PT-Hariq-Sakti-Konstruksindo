<?php

namespace App\Filament\Resources\Services\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Judul')
                    ->required(),
                Textarea::make('description')
                    ->label('Deskripsi')
                    ->columnSpanFull(),
                FileUpload::make('icon_or_image')
                    ->label('Ikon/Gambar')
                    ->disk('public')
                    ->directory('services')
                    ->image(),

                Section::make('Standar HPP (Internal)')
                    ->description('Dipakai sistem untuk menganalisis proposal order dan memberi saran ACC / NEGO / REJECT. Tidak ditampilkan ke klien.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('unit_label')
                            ->label('Satuan Hitung')
                            ->helperText('Contoh: m², unit, titik, paket.')
                            ->default('unit')
                            ->required()
                            ->maxLength(30),
                        TextInput::make('hpp_per_unit')
                            ->label('HPP Dasar per Satuan')
                            ->helperText('Modal pokok rata-rata (material + upah + alat) per satuan, spesifikasi standar.')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp'),
                        TextInput::make('target_margin')
                            ->label('Target Margin Ideal')
                            ->helperText('Budget klien dengan margin ≥ nilai ini disarankan ACC.')
                            ->numeric()
                            ->default(20)
                            ->minValue(0)
                            ->maxValue(1000)
                            ->suffix('%')
                            ->required(),
                        TextInput::make('min_margin')
                            ->label('Margin Minimum (Batas Nego)')
                            ->helperText('Di antara margin minimum dan target disarankan NEGO. Di bawah margin minimum disarankan REJECT.')
                            ->numeric()
                            ->default(5)
                            ->minValue(-100)
                            ->lte('target_margin')
                            ->suffix('%')
                            ->required(),
                    ]),
            ]);
    }
}
