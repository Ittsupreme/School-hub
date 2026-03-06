<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'school_id',
        'student_number',
        'grade',
        'class',
        'seller_level',
        'is_verified',
        'total_sales',
        'seller_rating',
        'events_participated',
        'phone',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'seller_rating' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'seller_id');
    }

    public function payoutRequests(): HasMany
    {
        return $this->hasMany(PayoutRequest::class);
    }

    /**
     * Recalculate and apply seller level based on milestones.
     */
    public function recalculateLevel(): void
    {
        if ($this->total_sales >= 50 && $this->seller_rating >= 4.5 && $this->events_participated >= 5) {
            $level = 'gold';
        } elseif ($this->total_sales >= 20 && $this->seller_rating >= 4.0 && $this->events_participated >= 2) {
            $level = 'silver';
        } else {
            $level = 'bronze';
        }

        if ($this->seller_level !== $level) {
            $this->update(['seller_level' => $level]);
        }
    }

    /**
     * Auto-generate a unique student number.
     */
    public static function generateStudentNumber(): string
    {
        $year = now()->year;
        $count = self::withTrashed()->whereYear('created_at', $year)->count() + 1;
        return 'STU-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }
}
