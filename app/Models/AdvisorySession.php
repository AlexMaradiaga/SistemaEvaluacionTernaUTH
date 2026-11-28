<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdvisorySession extends Model
{
    protected $fillable = ['role', 'advisor_id', 'held_on', 'starts_at', 'ends_at', 'review', 'observations'];

    protected function casts(): array
    {
        return ['held_on' => 'date:Y-m-d'];
    }
}
