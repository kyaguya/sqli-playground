<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Challenge extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'category',
        'difficulty',
        'description',
        'learning_objectives',
        'instructions',
        'educational_explanation',
        'defensive_explanation',
        'remediation_guidance',
        'points',
        'is_active',
        'created_by',
    ];

    protected $hidden = [
        'flag_hash',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function hints(): HasMany
    {
        return $this->hasMany(Hint::class)->orderBy('position')->orderBy('id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(Progress::class);
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(Discussion::class)->latest();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
