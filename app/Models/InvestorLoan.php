<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvestorLoan extends Model
{
    use HasFactory;

    protected $fillable = ['investor_id', 'amount', 'interest_percent', 'notes', 'status'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'interest_percent' => 'decimal:2',
        ];
    }

    public function investor()
    {
        return $this->belongsTo(Investor::class);
    }
}
