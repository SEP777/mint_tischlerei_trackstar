<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Textbaustein für den „nächsten Schritt“. Pflege im Adminbereich, Auswahl beim Erfassen. */
class TextTemplate extends Model
{
    protected $fillable = ['text'];
}
