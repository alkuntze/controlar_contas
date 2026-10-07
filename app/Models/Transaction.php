<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPE_INCOME = 'income';

    public const TYPE_EXPENSE = 'expense';

    public const TYPE_TRANSFER = 'transfer';

    public const TYPE_LABELS = [
        self::TYPE_INCOME => 'Entrada',
        self::TYPE_EXPENSE => 'Saída',
        self::TYPE_TRANSFER => 'Movimentação de conta',
    ];

    public const STATUS_PAID = 'paid';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_OVERDUE = 'overdue';

    public const STATUS_PENDING = 'pending';

    public const STATUS_TRANSFERRED = 'transferred';

    public const STATUS_LABELS = [
        self::STATUS_PAID => 'Pago',
        self::STATUS_RECEIVED => 'Recebido',
        self::STATUS_OVERDUE => 'Atrasado',
        self::STATUS_PENDING => 'Pendente',
        self::STATUS_TRANSFERRED => 'Concluída',
    ];

    public const STATUS_BADGE_CLASSES = [
        self::STATUS_PAID => 'bg-green-100 text-green-800',
        self::STATUS_RECEIVED => 'bg-green-100 text-green-800',
        self::STATUS_OVERDUE => 'bg-red-100 text-red-800',
        self::STATUS_PENDING => 'bg-gray-100 text-gray-700',
        self::STATUS_TRANSFERRED => 'bg-blue-100 text-blue-800',
    ];

    protected $fillable = [
        'type',
        'person_id',
        'account_id',
        'destination_account_id',
        'category_id',
        'recurring_bill_id',
        'source_transaction_id',
        'description',
        'competency_date',
        'due_date',
        'paid_at',
        'installment_number',
        'installment_total',
        'amount',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'competency_date' => 'date',
            'due_date' => 'date',
            'paid_at' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function destinationAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'destination_account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function recurringBill(): BelongsTo
    {
        return $this->belongsTo(RecurringBill::class);
    }

    public function sourceTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'source_transaction_id');
    }

    public function generatedTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'source_transaction_id');
    }

    public function status(): string
    {
        if ($this->type === self::TYPE_TRANSFER) {
            return self::STATUS_TRANSFERRED;
        }

        if ($this->paid_at !== null) {
            return $this->type === self::TYPE_INCOME ? self::STATUS_RECEIVED : self::STATUS_PAID;
        }

        if ($this->due_date !== null && $this->due_date->isPast() && ! $this->due_date->isToday()) {
            return self::STATUS_OVERDUE;
        }

        return self::STATUS_PENDING;
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type];
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status()];
    }

    public function statusBadgeClass(): string
    {
        return self::STATUS_BADGE_CLASSES[$this->status()];
    }

    /**
     * "-1.234,56" para saídas, "1.234,56" para entradas — o valor em si é
     * sempre armazenado positivo; o sinal é só de apresentação.
     */
    public function formattedAmount(): string
    {
        return ($this->type === self::TYPE_EXPENSE ? '-' : '').Money::format($this->amount);
    }

    public function amountColorClass(): string
    {
        return match ($this->type) {
            self::TYPE_EXPENSE => 'text-red-700',
            self::TYPE_INCOME => 'text-green-700',
            default => 'text-ink',
        };
    }
}
