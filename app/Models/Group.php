<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    use HasFactory;

    protected $guarded = [];

    public static function namesArray()
    {
        return Group::get('name')->pluck('name')->toArray();
    }

    public function students()
    {
        return $this->hasMany(Student::class, 'group', 'name');
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'group_permission');
    }

    public function teams()
    {
        return $this->hasMany(Team::class);
    }

    public function teacherAssignments()
    {
        return $this->hasMany(GroupTeacherRole::class);
    }

    public function teachers()
    {
        return $this->belongsToMany(Student::class, 'group_teacher_roles')
            ->withPivot('role')
            ->withTimestamps();
    }

    protected function slug(): Attribute
    {
        return Attribute::make(get: fn () => $this->attributes['slug'] ?? $this->attributes['name']);
    }
}
