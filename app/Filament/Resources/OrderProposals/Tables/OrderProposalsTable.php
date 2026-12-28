<?php

namespace App\Filament\Resources\OrderProposals\Tables;

use App\Models\OrderProposal;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrderProposalsTable
{
    public static function rupiah($state): string
    {
        return 'Rp ' . number_format((float) $state, 0, ',', '.');
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['client', 'service', 'items.service']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->copyable(),
                TextColumn::make('client.name')->label('Klien')->searchable()->sortable(),
                TextColumn::make('service_summary')
                    ->label('Divisi / Layanan')
                    ->state(fn (OrderProposal $record) => $record->serviceSummary())
                    ->limit(32),
                TextColumn::make('project_name')->label('Proyek')->searchable()->limit(28),
                TextColumn::make('deadline')->label('Target Selesai')->date('d M Y')->placeholder('-')->sortable(),
                TextColumn::make('client_budget')
                    ->label('Budget Klien')
                    ->formatStateUsing(fn ($state) => self::rupiah($state))
                    ->sortable(),
                TextColumn::make('estimated_hpp')
                    ->label('Estimasi HPP')
                    ->formatStateUsing(fn ($state) => $state ? self::rupiah($state) : '-')
                    ->sortable(),
                TextColumn::make('margin_percent')
                    ->label('Margin')
                    ->suffix('%')
                    ->sortable(),
                TextColumn::make('recommendation')
                    ->label('Saran Sistem')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => $state ? strtoupper($state) : '-')
                    ->color(fn (?string $state) => match ($state) {
                        'acc' => 'success',
                        'nego' => 'warning',
                        'reject' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        OrderProposal::STATUS_PENDING => 'Menunggu',
                        OrderProposal::STATUS_NEGOTIATING => 'Negosiasi',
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
                TextColumn::make('created_at')->label('Diajukan')->dateTime('d M Y, H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    OrderProposal::STATUS_PENDING => 'Menunggu Peninjauan',
                    OrderProposal::STATUS_NEGOTIATING => 'Negosiasi',
                    OrderProposal::STATUS_ACCEPTED => 'Disetujui',
                    OrderProposal::STATUS_REJECTED => 'Ditolak',
                ]),
                SelectFilter::make('recommendation')->label('Saran Sistem')->options([
                    'acc' => 'ACC',
                    'nego' => 'NEGO',
                    'reject' => 'REJECT',
                ]),
            ])
            ->recordActions([
                ViewAction::make()->label('Tinjau'),
            ]);
    }
}
