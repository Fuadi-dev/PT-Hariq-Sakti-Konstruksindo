<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class ClientAccount extends Authenticatable
{
    protected $fillable = ['google_id', 'name', 'email', 'avatar'];

    protected $hidden = ['remember_token'];

    public function proposals()
    {
        return $this->hasMany(OrderProposal::class);
    }
}

