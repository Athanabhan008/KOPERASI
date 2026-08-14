<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SavingsType extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'is_withdrawable', 'min_balance', 'description'];

    protected function casts(): array
    {
        return [
            'is_withdrawable' => 'boolean',
            'min_balance' => 'decimal:2',
        ];
    }

    public function savings()
    {
        return $this->hasMany(Saving::class);
    }
}
