<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Group extends Model
{
    protected $fillable = ['name', 'grade', 'teacher_id', 'monthly_fee', 'schedule', 'active'];

    protected function casts(): array
    {
        return [
            'monthly_fee' => 'decimal:2',
            'schedule' => 'array',
            'active' => 'boolean',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class)->withPivot('joined_at')->withTimestamps();
    }

    /** Groups the given user may see: teachers only see their own. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->role === \App\Enums\Role::Teacher
            ? $query->where('teacher_id', $user->id)
            : $query;
    }
}
