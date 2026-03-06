<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'balance',
        'total_earned',
        'total_spent',
        'pending_payout',
    ];

    protected $casts = [
        'balance' => 'float',
        'total_earned' => 'float',
        'total_spent' => 'float',
        'pending_payout' => 'float',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function credit(float $amount, string $description, ?string $mpesaRef = null): Transaction
    {
        $this->increment('balance', $amount);
        $this->increment('total_earned', $amount);

        return $this->transactions()->create([
            'type' => 'credit',
            'amount' => $amount,
            'description' => $description,
            'reference' => 'TXN-' . strtoupper(uniqid()),
            'mpesa_reference' => $mpesaRef,
            'status' => 'completed',
        ]);
    }

    public function debit(float $amount, string $description, ?string $mpesaRef = null): Transaction
    {
        $this->decrement('balance', $amount);
        $this->increment('total_spent', $amount);

        return $this->transactions()->create([
            'type' => 'debit',
            'amount' => $amount,
            'description' => $description,
            'reference' => 'TXN-' . strtoupper(uniqid()),
            'mpesa_reference' => $mpesaRef,
            'status' => 'completed',
        ]);
    }
}
