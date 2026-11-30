<?php

namespace App\Filament\Resources\OrderProposals;

use App\Filament\Resources\OrderProposals\Pages\ListOrderProposals;
use App\Filament\Resources\OrderProposals\Pages\ViewOrderProposal;
use App\Filament\Resources\OrderProposals\Schemas\OrderProposalInfolist;
use App\Filament\Resources\OrderProposals\Tables\OrderProposalsTable;
use App\Models\OrderProposal;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class OrderProposalResource extends Resource
{
    protected static ?string $model = OrderProposal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Order & Proposal';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'code';

    public static function getModelLabel(): string
    {
        return 'Proposal Order';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Proposal Order';
    }

    public static function getNavigationBadge(): ?string
    {
        $count = OrderProposal::where('status', OrderProposal::STATUS_PENDING)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return OrderProposalInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrderProposalsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrderProposals::route('/'),
            'view' => ViewOrderProposal::route('/{record}'),
        ];
    }
}

