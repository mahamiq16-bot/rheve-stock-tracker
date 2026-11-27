<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaunchFund extends Model
{
    protected $fillable = ['name', 'target_amount', 'set_aside_percent'];

    protected $casts = ['target_amount' => 'decimal:2'];
}