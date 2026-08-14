<?php

namespace App\Models;

use App\Enums\ErpStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'currency',
        'rate',
        'rate_date',
        'source',
        'erp_status',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:6',
            'rate_date' => 'date',
            'erp_status' => ErpStatus::class,
            'synced_at' => 'datetime',
        ];
    }

    public function scopeByCurrency(Builder $query, string $currency): Builder
    {
        return $query->where('currency', $currency);
    }

    public function scopeByDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('rate_date', $date);
    }

    public function scopeNotSynced(Builder $query): Builder
    {
        return $query->where('erp_status', ErpStatus::NotSynced);
    }

    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('erp_status', ErpStatus::Failed);
    }
}
