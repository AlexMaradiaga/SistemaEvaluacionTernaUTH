<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    protected $fillable = ['role', 'evaluator_id', 'scores', 'subtotal', 'revision', 'finalized_at'];

    protected function casts(): array
    {
        return ['scores' => 'array', 'finalized_at' => 'datetime'];
    }
}
