<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'parent_phone',
        'name',
        'nis',
        'room',
        'balance',
    ];

    public static function normalizePhone(?string $phone): ?string
    {
        if (!$phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '0' . $digits;
        }

        return $digits;
    }

    public static function findParentByPhone(?string $phone): ?User
    {
        $normalized = self::normalizePhone($phone);
        if (!$normalized) {
            return null;
        }

        return User::where('role', 'parent')
            ->whereNotNull('phone')
            ->get()
            ->first(fn (User $u) => self::normalizePhone($u->phone) === $normalized);
    }

    public static function linkStudentsToParent(User $parent): int
    {
        $normalized = self::normalizePhone($parent->phone);
        if (!$normalized) {
            return 0;
        }

        $matchedIds = self::whereNull('parent_id')
            ->whereNotNull('parent_phone')
            ->get()
            ->filter(fn (self $s) => self::normalizePhone($s->parent_phone) === $normalized)
            ->pluck('id');

        if ($matchedIds->isEmpty()) {
            return 0;
        }

        return self::whereIn('id', $matchedIds)->update([
            'parent_id' => $parent->id,
            'parent_phone' => $normalized,
        ]);
    }

    protected $casts = [
        'balance' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'student_id');
    }

    public function getFormattedBalanceAttribute(): string
    {
        return 'Rp ' . number_format($this->balance, 0, ',', '.');
    }
}
