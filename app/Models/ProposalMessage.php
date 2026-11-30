<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProposalMessage extends Model
{
    protected $fillable = ['order_proposal_id', 'sender', 'message', 'offer_amount'];

    public function proposal()
    {
        return $this->belongsTo(OrderProposal::class, 'order_proposal_id');
    }
}

