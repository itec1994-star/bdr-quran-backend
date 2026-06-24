<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function groups()
    {
        return $this->belongsToMany(Group::class, 'group_permission');
    }

    protected function slug(): Attribute
    {
        return Attribute::make(get: fn () => $this->attributes['slug'] ?? $this->attributes['name']);
    }
}
