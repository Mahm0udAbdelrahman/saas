<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Student extends Model
{
    /** Characters for student codes: no 0/O or 1/I, so codes are easy to read aloud. */
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    protected $fillable = ['name', 'phone', 'parent_phone', 'grade', 'notes', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Every student gets a short unique code; it goes on their QR card.
        static::creating(function (Student $student) {
            $student->code ??= static::generateCode();
        });
    }

    public static function generateCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class)->withPivot('joined_at')->withTimestamps();
    }

    /** Students the given user may see: teachers only see students in their groups. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->role === Role::Teacher
            ? $query->whereHas('groups', fn (Builder $q) => $q->where('teacher_id', $user->id))
            : $query;
    }
}
