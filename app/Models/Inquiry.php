<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Eine Kundenanfrage. Jede offene Anfrage hat einen nächsten Schritt mit Fälligkeitsdatum. */
class Inquiry extends Model
{
    use SoftDeletes; // Löschen setzt nur deleted_at – die Anfrage bleibt nachvollziehbar erhalten

    public const CHANNELS = [
        'telefon' => 'Telefon',
        'email' => 'E-Mail',
        'website' => 'Website',
        'whatsapp' => 'WhatsApp',
        'persoenlich' => 'Persönlich',
    ];

    public const STATUSES = [
        'neu' => 'Neu',
        'in_arbeit' => 'In Arbeit',
        'wartet' => 'Wartet auf Kunde',
        'erledigt' => 'Erledigt',
    ];

    protected $fillable = [
        'customer_name', 'phone', 'email', 'address',
        'channel', 'subject', 'description', 'status',
        'employee_id', 'next_step', 'due_date',
    ];

    protected $casts = [
        'due_date' => 'date:Y-m-d',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** Wer die Anfrage gelöscht hat. */
    public function deletedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function updatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class)->latest();
    }

    public function scopeOpen(Builder $query): void
    {
        $query->where('status', '!=', 'erledigt');
    }

    public function scopeOverdue(Builder $query): void
    {
        $query->open()->whereDate('due_date', '<', today());
    }

    /** Anfragen eines Mitarbeiters. Ohne Mitarbeiter: keine (nicht die unzugewiesenen!). */
    public function scopeAssignedTo(Builder $query, ?int $employeeId): void
    {
        $employeeId === null
            ? $query->whereRaw('1 = 0')
            : $query->where('employee_id', $employeeId);
    }

    public function scopeSearch(Builder $query, string $term): void
    {
        $query->where(function (Builder $query) use ($term) {
            foreach (['customer_name', 'phone', 'email', 'address', 'subject', 'description'] as $column) {
                $query->orWhereLike($column, "%{$term}%"); // ohne Groß-/Kleinschreibung, auch unter Postgres
            }
        });
    }
}
