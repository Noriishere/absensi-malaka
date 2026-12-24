<?php

namespace App\Models;

use App\Enums\EventStatus;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

#[Fillable([
    'period_id',
    'division_id',
    'name',
    'description',
    'location',
    'public_id',
    'code_secret',
    'check_in_opens_at',
    'check_in_closes_at',
    'late_after',
    'archived_at',
    'created_by',
])]
#[Hidden(['code_secret'])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Event $event): void {
            if (empty($event->public_id)) {
                $event->public_id = (string) Str::ulid();
            }

            if (empty($event->code_secret)) {
                $event->code_secret = bin2hex(random_bytes(32));
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'code_secret' => 'encrypted',
            'check_in_opens_at' => 'datetime',
            'check_in_closes_at' => 'datetime',
            'late_after' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Period, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    /**
     * @return BelongsTo<Division, $this>
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Regenerate the event secret so leaked QR codes stop working immediately.
     */
    public function rotateSecret(): void
    {
        $this->update([
            'code_secret' => bin2hex(random_bytes(32)),
        ]);
    }

    /**
     * Compute the current check-in window status at a given moment.
     */
    public function status(?Carbon $at = null): EventStatus
    {
        $now = $at ?? now();

        if ($now->lt($this->check_in_opens_at)) {
            return EventStatus::Upcoming;
        }

        if ($now->lte($this->check_in_closes_at)) {
            return EventStatus::Open;
        }

        return EventStatus::Closed;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * Scope to non-archived events.
     *
     * @param  Builder<Event>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * Scope to archived events.
     *
     * @param  Builder<Event>  $query
     */
    public function scopeArchived(Builder $query): void
    {
        $query->whereNotNull('archived_at');
    }
}
