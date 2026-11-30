<?php

namespace App\Filament\Resources\OrderProposals\Pages;

use App\Filament\Resources\OrderProposals\OrderProposalResource;
use Filament\Resources\Pages\ListRecords;

class ListOrderProposals extends ListRecords
{
    protected static string $resource = OrderProposalResource::class;
}

