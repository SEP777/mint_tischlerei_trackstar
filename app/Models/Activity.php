<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ein Eintrag im Verlauf einer Anfrage: Notiz oder automatische Änderung. */
class Activity extends Model
{
    protected $fillable = ['inquiry_id', 'employee_id', 'text'];

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
