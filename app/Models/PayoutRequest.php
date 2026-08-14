<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayoutRequest extends Model
{
    use HasFactory;

    protected $fillable = ['merchant_id', 'amount', 'destination', 'status'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function merchant()
    {
        return $this->belongsTo(Merchant::class);
    }
}
