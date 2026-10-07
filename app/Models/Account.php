<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Account extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPES = [
        'checking' => 'Conta corrente',
        'savings' => 'Poupança',
        'cash' => 'Dinheiro',
        'meal_voucher' => 'Vale-alimentação',
        'credit_card' => 'Cartão de crédito',
    ];

    protected $fillable = [
        'name',
        'type',
        'institution',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Movimentações de conta (type='transfer') em que esta conta é o destino
     * — o dinheiro sai de outra conta (via transactions()) e entra aqui.
     */
    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(Transaction::class, 'destination_account_id');
    }

    public function recurringBills(): HasMany
    {
        return $this->hasMany(RecurringBill::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
