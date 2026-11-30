<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'icon', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public const ICONS = ['printer', 'truck', 'water', 'squares'];

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }
}