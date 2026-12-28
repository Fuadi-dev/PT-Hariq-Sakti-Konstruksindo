<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderProposalItem extends Model
{
    protected $fillable = [
        'order_proposal_id',
        'service_id',
        'quantity',
        'volume',
        'unit_label',
        'hpp_per_unit',
        'estimated_hpp',
        'ideal_price',
        'tax_amount',
        'ideal_price_with_tax',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'volume' => 'float',
        'hpp_per_unit' => 'float',
        'estimated_hpp' => 'float',
        'ideal_price' => 'float',
        'tax_amount' => 'float',
        'ideal_price_with_tax' => 'float',
    ];

    public function proposal()
    {
        return $this->belongsTo(OrderProposal::class, 'order_proposal_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
