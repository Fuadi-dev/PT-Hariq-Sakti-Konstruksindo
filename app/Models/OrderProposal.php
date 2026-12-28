<?php

namespace App\Models;

use App\Services\HppAdvisor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class OrderProposal extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_NEGOTIATING = 'negotiating';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'code', 'client_account_id', 'service_id', 'project_name', 'deadline', 'location', 'phone',
        'quantity', 'volume', 'spec_level', 'notes', 'rab_attachment', 'rab_original_name',
        'client_budget', 'estimated_hpp', 'ideal_price', 'tax_rate', 'tax_amount',
        'ideal_price_with_tax', 'margin_percent', 'recommendation',
        'status', 'owner_offer', 'final_price', 'decided_at',
    ];

    protected $casts = [
        'client_budget' => 'float',
        'estimated_hpp' => 'float',
        'ideal_price' => 'float',
        'tax_rate' => 'float',
        'tax_amount' => 'float',
        'ideal_price_with_tax' => 'float',
        'margin_percent' => 'float',
        'owner_offer' => 'float',
        'final_price' => 'float',
        'volume' => 'float',
        'deadline' => 'date',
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

    public function items()
    {
        return $this->hasMany(OrderProposalItem::class)->orderBy('id');
    }

    public function messages()
    {
        return $this->hasMany(ProposalMessage::class)->oldest();
    }

    public function specLabel(): string
    {
        return config("hpp.spec_levels.{$this->spec_level}.label", $this->spec_level);
    }

    /** Ringkasan nama divisi pekerjaan untuk tabel & kartu dashboard. */
    public function serviceSummary(): string
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('service')->get();

        if ($items->isEmpty()) {
            return $this->service?->title ?? '-';
        }

        $titles = $items->map(fn (OrderProposalItem $i) => $i->service?->title)->filter()->unique()->values();

        if ($titles->count() <= 1) {
            return $titles->first() ?? ($this->service?->title ?? '-');
        }

        return $titles->first() . ' (+' . ($titles->count() - 1) . ' divisi)';
    }

    /** Hitung ulang analisis HPP berdasarkan item divisi (jika ada) atau layanan tunggal. */
    public function reanalyze(?array $rawItems = null): array
    {
        $advisor = app(HppAdvisor::class);
        $taxRate = $this->tax_rate ?? (float) config('hpp.tax_rate', 2.2);

        if ($rawItems !== null && count($rawItems) > 0) {
            $result = $advisor->analyzeItems($rawItems, $this->spec_level, (float) $this->client_budget, $taxRate);
        } elseif ($this->exists && $this->items()->exists()) {
            $existingItems = $this->items()->with('service')->get()->map(fn (OrderProposalItem $i) => [
                'service' => $i->service,
                'quantity' => (int) $i->quantity,
                'volume' => (float) $i->volume,
            ])->all();

            $result = $advisor->analyzeItems($existingItems, $this->spec_level, (float) $this->client_budget, $taxRate);
        } else {
            $result = $advisor->analyze(
                $this->service,
                (int) $this->quantity,
                (float) $this->volume,
                $this->spec_level,
                (float) $this->client_budget,
                $taxRate
            );
        }

        $this->fill([
            'estimated_hpp' => $result['total_hpp'],
            'ideal_price' => $result['ideal_price'],
            'tax_rate' => $result['tax_rate'],
            'tax_amount' => $result['tax_amount'],
            'ideal_price_with_tax' => $result['ideal_price_with_tax'],
            'margin_percent' => $result['margin_percent'],
            'recommendation' => $result['recommendation'],
        ]);

        return $result;
    }
}
