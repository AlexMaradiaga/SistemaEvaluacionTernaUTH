<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Casts\Json;
use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    protected $fillable = ['role', 'evaluator_id', 'scores', 'subtotal', 'revision', 'finalized_at'];

    protected function casts(): array
    {
        return ['finalized_at' => 'datetime'];
    }

    protected function scores(): Attribute
    {
        return Attribute::make(
            // libSQL can return JSON columns already decoded as arrays.
            get: static fn (mixed $value): mixed => is_array($value) || $value === null ? $value : Json::decode($value),
            set: fn (mixed $value): ?string => $value === null ? null : $this->castAttributeAsJson('scores', $value),
        );
    }
}
