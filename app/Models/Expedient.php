<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expedient extends Model
{
    public const ROLES = ['professional', 'technical', 'jury'];

    protected $fillable = ['student', 'account', 'career', 'topic', 'city', 'defense_date', 'professional_id', 'technical_id', 'jury_id'];

    protected function casts(): array
    {
        return ['defense_date' => 'date:Y-m-d'];
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'professional_id');
    }

    public function technical(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technical_id');
    }

    public function jury(): BelongsTo
    {
        return $this->belongsTo(User::class, 'jury_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(AdvisorySession::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function rolesFor(User $user): array
    {
        return array_values(array_filter(self::ROLES, fn (string $role) => (int) $this->getAttribute($role.'_id') === (int) $user->id));
    }
}
