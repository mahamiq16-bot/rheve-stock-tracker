<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FundContribution extends Model
{
    protected $fillable = ['month', 'amount', 'user_id'];

    protected $casts = ['amount' => 'decimal:2'];
}