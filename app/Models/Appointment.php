<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Appointment extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_NO_SHOW = 'no_show';

    public const ACTIVE_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
    ];

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
        self::STATUS_NO_SHOW,
    ];

    protected $fillable = [
        'code',
        'client_id',
        'barber_id',
        'service_id',
        'guest_name',
        'guest_email',
        'guest_phone',
        'starts_at',
        'ends_at',
        'price',
        'income_amount',
        'income_recorded_at',
        'income_recorded_by',
        'status',
        'notes',
        'created_by',
        'reminded_at',
        'whatsapp_reminder_opt_in_at',
        'completed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'price' => 'decimal:2',
            'income_amount' => 'decimal:2',
            'income_recorded_at' => 'datetime',
            'reminded_at' => 'datetime',
            'whatsapp_reminder_opt_in_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(AppointmentChangeRequest::class);
    }

    public function incomeRecorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'income_recorded_by');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('starts_at', '>=', now())->orderBy('starts_at');
    }

    public function getClientNameAttribute(): string
    {
        return $this->client?->name ?? $this->guest_name ?? 'Cliente';
    }

    public function getClientEmailAttribute(): ?string
    {
        return $this->client?->email ?? $this->guest_email;
    }

    public function getClientPhoneAttribute(): ?string
    {
        return $this->client?->phone ?? $this->guest_phone;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Pendiente',
            self::STATUS_CONFIRMED => 'Confirmada',
            self::STATUS_COMPLETED => 'Completada',
            self::STATUS_CANCELLED => 'Cancelada',
            self::STATUS_NO_SHOW => 'No asistió',
            default => ucfirst($this->status),
        };
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true)
            && $this->starts_at->isFuture();
    }

    public function canBeCompleted(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    public function hasRecordedIncome(): bool
    {
        return $this->income_recorded_at !== null && $this->income_amount !== null;
    }

    public function scopeWithRecordedIncome($query)
    {
        return $query->whereNotNull('income_recorded_at');
    }

    public function scopeAwaitingIncome($query)
    {
        return $query
            ->where('status', self::STATUS_COMPLETED)
            ->whereNull('income_recorded_at');
    }

    public static function generateCode(): string
    {
        do {
            $code = 'PB-'.Str::upper(Str::random(6));
        } while (static::where('code', $code)->exists());

        return $code;
    }
}
