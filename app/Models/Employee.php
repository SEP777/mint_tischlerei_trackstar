<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = ['name', 'role'];

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }
}
