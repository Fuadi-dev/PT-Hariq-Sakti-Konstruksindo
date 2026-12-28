<?php

namespace App\Filament\Resources\OrderProposals\Pages;

use App\Filament\Resources\OrderProposals\OrderProposalResource;
use App\Models\OrderProposal;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewOrderProposal extends ViewRecord
{
    protected static string $resource = OrderProposalResource::class;

    protected function getHeaderActions(): array
    {
        $isPending = fn (OrderProposal $record) => $record->status === OrderProposal::STATUS_PENDING;

        return [
            Action::make('print_rab')
                ->label('Cetak / PDF Rekap RAB')
                ->icon('heroicon-o-printer')
                ->color('primary')
                ->url(fn (OrderProposal $record) => route('admin.proposals.rab-print', $record))
                ->openUrlInNewTab(),

            Action::make('download_rab')
                ->label('Unduh RAB Klien')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->visible(fn (OrderProposal $record) => filled($record->rab_attachment))
                ->url(fn (OrderProposal $record) => route('admin.proposals.rab-download', $record))
                ->openUrlInNewTab(),

            Action::make('accept')
                ->label('ACC Proposal')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible($isPending)
                ->modalHeading('ACC proposal ini?')
                ->modalDescription('Budget klien akan ditetapkan sebagai harga final dan status klien menjadi Disetujui.')
                ->schema([
                    Textarea::make('message')
                        ->label('Pesan untuk klien (opsional)')
                        ->default('Proposal Anda kami setujui. Tim kami akan menghubungi Anda untuk penjadwalan survei lokasi dan kontrak.')
                        ->rows(3),
                ])
                ->action(function (array $data, OrderProposal $record) {
                    $record->update([
                        'status' => OrderProposal::STATUS_ACCEPTED,
                        'final_price' => $record->client_budget,
                        'owner_offer' => null,
                        'decided_at' => now(),
                    ]);
                    $record->messages()->create([
                        'sender' => 'owner',
                        'message' => $data['message'] ?? null,
                        'offer_amount' => $record->client_budget,
                    ]);
                    Notification::make()->title('Proposal di-ACC')->success()->send();
                }),

            Action::make('negotiate')
                ->label('Nego Harga')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color('warning')
                ->visible($isPending)
                ->modalHeading('Ajukan penawaran balik ke klien')
                ->schema(fn (OrderProposal $record) => [
                    TextInput::make('offer')
                        ->label('Harga Penawaran Owner (Include PPh)')
                        ->numeric()
                        ->prefix('Rp')
                        ->minValue(1)
                        ->required()
                        ->default($record->ideal_price_with_tax ?: ($record->ideal_price ?: null))
                        ->helperText(($record->ideal_price_with_tax ?: $record->ideal_price)
                            ? 'Default diisi harga ideal sistem (HPP + target margin + PPh 2,2%).'
                            : null),
                    Textarea::make('message')
                        ->label('Pesan untuk klien')
                        ->required()
                        ->rows(4)
                        ->default('Terima kasih atas pengajuannya. Berdasarkan rekapitulasi divisi pekerjaan, volume, dan spesifikasi yang diajukan, berikut penawaran terbaik dari kami (termasuk pajak konstruksi).'),
                ])
                ->action(function (array $data, OrderProposal $record) {
                    $record->update([
                        'status' => OrderProposal::STATUS_NEGOTIATING,
                        'owner_offer' => $data['offer'],
                    ]);
                    $record->messages()->create([
                        'sender' => 'owner',
                        'message' => $data['message'],
                        'offer_amount' => $data['offer'],
                    ]);
                    Notification::make()->title('Penawaran dikirim ke dashboard klien')->success()->send();
                }),

            Action::make('reject')
                ->label('Tolak')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible($isPending)
                ->modalHeading('Tolak proposal ini?')
                ->schema([
                    Textarea::make('message')
                        ->label('Alasan (ditampilkan ke klien)')
                        ->required()
                        ->rows(4)
                        ->default('Mohon maaf, dengan budget dan spesifikasi yang diajukan saat ini kami belum dapat menerima proyek ini. Silakan ajukan kembali dengan penyesuaian volume, spesifikasi, atau budget.'),
                ])
                ->action(function (array $data, OrderProposal $record) {
                    $record->update([
                        'status' => OrderProposal::STATUS_REJECTED,
                        'decided_at' => now(),
                    ]);
                    $record->messages()->create([
                        'sender' => 'owner',
                        'message' => $data['message'],
                    ]);
                    Notification::make()->title('Proposal ditolak')->send();
                }),

            Action::make('whatsapp')
                ->label('Hubungi via WhatsApp')
                ->icon('heroicon-o-chat-bubble-oval-left')
                ->color('gray')
                ->url(function (OrderProposal $record) {
                    $phone = preg_replace('/\D/', '', $record->phone);
                    if (str_starts_with($phone, '0')) {
                        $phone = '62' . substr($phone, 1);
                    }
                    $text = "Halo {$record->client->name}, terkait proposal {$record->code} ({$record->project_name}) di PT Hariq Sakti Konstruksindo.";

                    return 'https://wa.me/' . $phone . '?text=' . rawurlencode($text);
                })
                ->openUrlInNewTab(),
        ];
    }
}
