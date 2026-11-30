<?php

namespace App\Filament\Resources\OrderProposals\Schemas;

use App\Filament\Resources\OrderProposals\Tables\OrderProposalsTable;
use App\Models\OrderProposal;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderProposalInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $rupiah = fn ($state) => OrderProposalsTable::rupiah($state);

        return $schema->components([
            Section::make('Analisis & Saran Sistem (Internal)')
                ->description('Hanya terlihat oleh admin. Klien tidak melihat angka ini.')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('recommendation')
                        ->label('Saran Sistem')
                        ->badge()
                        ->size('lg')
                        ->formatStateUsing(fn (?string $state) => match ($state) {
                            'acc' => 'ACC — Layak & Menguntungkan',
                            'nego' => 'NEGO — Margin Tipis / Perlu Penyesuaian',
                            'reject' => 'REJECT — Di Bawah Batas Minimum',
                            default => '-',
                        })
                        ->color(fn (?string $state) => match ($state) {
                            'acc' => 'success',
                            'nego' => 'warning',
                            'reject' => 'danger',
                            default => 'gray',
                        }),
                    TextEntry::make('estimated_hpp')
                        ->label('Estimasi Total HPP')
                        ->formatStateUsing(fn ($state) => $state ? $rupiah($state) : 'HPP layanan belum diisi'),
                    TextEntry::make('margin_percent')
                        ->label('Margin dari Budget Klien')
                        ->suffix('%'),
                    TextEntry::make('ideal_price')
                        ->label('Harga Ideal (HPP + Target Margin)')
                        ->formatStateUsing(fn ($state) => $state ? $rupiah($state) : '-'),
                    TextEntry::make('profit')
                        ->label('Estimasi Laba Kotor (Budget − HPP)')
                        ->state(fn (OrderProposal $record) => $record->estimated_hpp
                            ? $rupiah($record->client_budget - $record->estimated_hpp)
                            : '-'),
                    TextEntry::make('client_budget')
                        ->label('Budget Klien Saat Ini')
                        ->formatStateUsing($rupiah),
                ]),

            Section::make('Data Proposal')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('code')->label('Kode')->copyable(),
                    TextEntry::make('client.name')->label('Klien (Akun Google)'),
                    TextEntry::make('client.email')->label('Email Google')->copyable(),
                    TextEntry::make('phone')->label('WhatsApp'),
                    TextEntry::make('service.title')->label('Layanan'),
                    TextEntry::make('project_name')->label('Nama Proyek'),
                    TextEntry::make('location')->label('Lokasi')->placeholder('-'),
                    TextEntry::make('quantity')->label('Jumlah Unit'),
                    TextEntry::make('volume')
                        ->label('Volume per Unit')
                        ->suffix(fn (OrderProposal $record) => ' ' . ($record->service?->unit_label ?? '')),
                    TextEntry::make('spec_level')
                        ->label('Kelas Spesifikasi')
                        ->formatStateUsing(fn ($state) => config("hpp.spec_levels.{$state}.label", $state)),
                    TextEntry::make('notes')->label('Catatan Klien')->placeholder('-')->columnSpan(2),
                ]),

            Section::make('Keputusan')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (string $state) => match ($state) {
                            OrderProposal::STATUS_PENDING => 'Menunggu Peninjauan',
                            OrderProposal::STATUS_NEGOTIATING => 'Negosiasi (menunggu klien)',
                            OrderProposal::STATUS_ACCEPTED => 'Disetujui',
                            OrderProposal::STATUS_REJECTED => 'Ditolak',
                            default => $state,
                        })
                        ->color(fn (string $state) => match ($state) {
                            OrderProposal::STATUS_PENDING => 'warning',
                            OrderProposal::STATUS_NEGOTIATING => 'info',
                            OrderProposal::STATUS_ACCEPTED => 'success',
                            OrderProposal::STATUS_REJECTED => 'danger',
                            default => 'gray',
                        }),
                    TextEntry::make('owner_offer')
                        ->label('Penawaran Owner')
                        ->formatStateUsing($rupiah)
                        ->placeholder('-'),
                    TextEntry::make('final_price')
                        ->label('Harga Final (Deal)')
                        ->formatStateUsing($rupiah)
                        ->placeholder('-'),
                ]),

            Section::make('Riwayat Negosiasi')
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('messages')
                        ->hiddenLabel()
                        ->placeholder('Belum ada pesan.')
                        ->columns(4)
                        ->schema([
                            TextEntry::make('sender')
                                ->label('Pengirim')
                                ->badge()
                                ->formatStateUsing(fn ($state) => $state === 'owner' ? 'Owner' : 'Klien')
                                ->color(fn ($state) => $state === 'owner' ? 'primary' : 'gray'),
                            TextEntry::make('offer_amount')
                                ->label('Nominal')
                                ->formatStateUsing($rupiah)
                                ->placeholder('-'),
                            TextEntry::make('message')->label('Pesan')->placeholder('-')->columnSpan(1),
                            TextEntry::make('created_at')->label('Waktu')->dateTime('d M Y, H:i'),
                        ]),
                ]),
        ]);
    }
}

