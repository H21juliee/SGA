<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class State extends Model
{
    protected $fillable = ['name', 'iso_code'];

    public function municipalities(): HasMany
    {
        return $this->hasMany(Municipality::class)->orderBy('name');
    }
}
