<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class OrderProposal extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_NEGOTIATING = 'negotiating';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'code', 'client_account_id', 'service_id', 'project_name', 'location', 'phone',
        'quantity', 'volume', 'spec_level', 'notes', 'client_budget',
        'estimated_hpp', 'ideal_price', 'margin_percent', 'recommendation',
        'status', 'owner_offer', 'final_price', 'decided_at',
    ];

    protected $casts = [
        'client_budget' => 'float',
        'estimated_hpp' => 'float',
        'ideal_price' => 'float',
        'margin_percent' => 'float',
        'owner_offer' => 'float',
        'final_price' => 'float',
        'volume' => 'float',
        'decided_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $proposal) {
            if (! $proposal->code) {
                do {
                    $code = 'PRP-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));
                } while (static::where('code', $code)->exists());
                $proposal->code = $code;
            }
        });
    }

    public function client()
    {
        return $this->belongsTo(ClientAccount::class, 'client_account_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function messages()
    {
        return $this->hasMany(ProposalMessage::class)->oldest();
    }

    public function specLabel(): string
    {
        return config("hpp.spec_levels.{$this->spec_level}.label", $this->spec_level);
    }

    /** Hitung ulang analisis HPP berdasarkan budget klien saat ini. */
    public function reanalyze(): void
    {
        $result = app(\App\Services\HppAdvisor::class)->analyze(
            $this->service, $this->quantity, (float) $this->volume, $this->spec_level, (float) $this->client_budget
        );

        $this->fill([
            'estimated_hpp' => $result['total_hpp'],
            'ideal_price' => $result['ideal_price'],
            'margin_percent' => $result['margin_percent'],
            'recommendation' => $result['recommendation'],
        ]);
    }
}

