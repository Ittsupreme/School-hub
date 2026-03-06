<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'student_id',
        'name',
        'description',
        'price',
        'stock',
        'sold_count',
        'category',
        'status',
    ];

    protected $casts = [
        'price' => 'float',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Recalculate status based on current stock.
     */
    public function refreshStatus(): void
    {
        if ($this->stock <= 0) {
            $status = 'sold_out';
        } elseif ($this->stock <= 5) {
            $status = 'low_stock';
        } else {
            $status = 'active';
        }

        if ($this->status !== $status) {
            $this->update(['status' => $status]);
        }
    }
}
