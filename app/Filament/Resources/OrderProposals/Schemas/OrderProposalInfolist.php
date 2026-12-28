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
                ->description('Hanya terlihat oleh admin. Perhitungan sudah memperhitungkan Pajak Konstruksi (PPh 2,2%).')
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
                        ->label('Estimasi Total HPP (Netto)')
                        ->formatStateUsing(fn ($state) => $state ? $rupiah($state) : 'HPP layanan belum diisi'),
                    TextEntry::make('margin_percent')
                        ->label('Margin Aktual (DPP vs HPP)')
                        ->suffix('%'),
                    TextEntry::make('ideal_price')
                        ->label('Harga Ideal Netto (DPP)')
                        ->formatStateUsing(fn ($state) => $state ? $rupiah($state) : '-'),
                    TextEntry::make('tax_amount')
                        ->label(fn (OrderProposal $record) => 'PPh ' . str_replace('.', ',', rtrim(rtrim(number_format((float) ($record->tax_rate ?? 2.2), 2, '.', ''), '0'), '.')) . '%')
                        ->formatStateUsing(fn ($state) => $state ? $rupiah($state) : '-'),
                    TextEntry::make('ideal_price_with_tax')
                        ->label('Harga Ideal + Pajak')
                        ->formatStateUsing(fn ($state) => $state ? $rupiah($state) : '-'),
                    TextEntry::make('client_budget')
                        ->label('Budget Klien (Inc. Pajak)')
                        ->formatStateUsing($rupiah),
                    TextEntry::make('client_net_budget')
                        ->label('Budget Klien Netto (DPP)')
                        ->state(function (OrderProposal $record) use ($rupiah) {
                            $rate = (float) ($record->tax_rate ?? 2.2);
                            $net = $rate > 0 ? round($record->client_budget / (1 + $rate / 100), 2) : $record->client_budget;

                            return $rupiah($net);
                        }),
                    TextEntry::make('profit')
                        ->label('Estimasi Laba Kotor (DPP − HPP)')
                        ->state(function (OrderProposal $record) use ($rupiah) {
                            if (! $record->estimated_hpp) {
                                return '-';
                            }
                            $rate = (float) ($record->tax_rate ?? 2.2);
                            $net = $rate > 0 ? round($record->client_budget / (1 + $rate / 100), 2) : $record->client_budget;

                            return $rupiah($net - $record->estimated_hpp);
                        }),
                ]),

            Section::make('Rekapitulasi Divisi Pekerjaan (RAB)')
                ->description('Rincian HPP dan harga penawaran ideal per divisi pekerjaan.')
                ->columnSpanFull()
                ->visible(fn (OrderProposal $record) => $record->items()->exists())
                ->schema([
                    RepeatableEntry::make('items')
                        ->hiddenLabel()
                        ->columns(6)
                        ->schema([
                            TextEntry::make('service.title')
                                ->label('Divisi / Layanan')
                                ->weight('bold')
                                ->columnSpan(2),
                            TextEntry::make('volume_display')
                                ->label('Volume')
                                ->state(fn ($record) => $record->quantity . ' × ' . number_format((float) $record->volume, 2, ',', '.') . ' ' . ($record->unit_label ?: 'm2')),
                            TextEntry::make('estimated_hpp')
                                ->label('Estimasi HPP')
                                ->formatStateUsing($rupiah),
                            TextEntry::make('ideal_price')
                                ->label('Harga Ideal Netto')
                                ->formatStateUsing($rupiah),
                            TextEntry::make('ideal_price_with_tax')
                                ->label('Total + PPh')
                                ->weight('bold')
                                ->formatStateUsing($rupiah),
                        ]),
                ]),

            Section::make('Data Proposal')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('code')->label('Kode')->copyable(),
                    TextEntry::make('client.name')->label('Klien (Akun Google)'),
                    TextEntry::make('client.email')->label('Email Google')->copyable(),
                    TextEntry::make('phone')->label('WhatsApp'),
                    TextEntry::make('project_name')->label('Nama Proyek'),
                    TextEntry::make('deadline')->label('Target Selesai')->date('d M Y')->placeholder('-'),
                    TextEntry::make('location')->label('Lokasi')->placeholder('-'),
                    TextEntry::make('spec_level')
                        ->label('Kelas Spesifikasi')
                        ->formatStateUsing(fn ($state) => config("hpp.spec_levels.{$state}.label", $state)),
                    TextEntry::make('rab_original_name')
                        ->label('Lampiran File RAB / BoQ')
                        ->placeholder('Tidak ada file dilampirkan')
                        ->url(fn (OrderProposal $record) => $record->rab_attachment ? route('admin.proposals.rab-download', $record) : null)
                        ->openUrlInNewTab()
                        ->color('primary'),
                    TextEntry::make('notes')->label('Catatan Klien')->placeholder('-')->columnSpanFull(),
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
