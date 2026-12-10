<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barber extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'bio',
        'specialty',
        'avatar_color',
        'is_active',
        'slot_interval',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'slot_interval' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)->withTimestamps();
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function timeOffs(): HasMany
    {
        return $this->hasMany(BarberTimeOff::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function getNameAttribute(): string
    {
        return $this->user?->name ?? 'Barbero';
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->whereHas('user', fn ($q) => $q->where('is_active', true));
    }
}
