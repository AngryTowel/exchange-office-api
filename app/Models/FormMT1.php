<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FormMT1 extends Model
{
    protected $table = 'form_mt1_s';
    protected $fillable = [
//        'exchange_office',
        'user_id',
        'custom_id',
        'organization_id',
        'currency_id',
        'authorized_bank',
        'date_time',
        'type',
        'currency_type',
        'exchange_amount',
        'rate',
        'value',
        'residency',
        'exchange_id',
        'authorized_person'
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'exchange_id' => 'encrypted',
            // Decimal columns come back from MySQL as strings; keep sending numbers.
            'exchange_amount' => 'float',
            'rate' => 'float',
            'value' => 'float',
        ];
    }
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
    public function form1KT(): HasOne
    {
        return $this->hasOne(Form1KT::class, 'form_mt1_id');
    }
}
