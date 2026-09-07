<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class RecurringBill extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'account_id',
        'person_id',
        'description',
        'default_amount',
        'due_day',
        'installment_total',
        'installment_start',
        'start_date',
        'end_date',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'default_amount' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
            'active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Data de vencimento correspondente ao due_day desta conta recorrente
     * dentro do mês/ano informado (por padrão, o mês atual), com o dia
     * ajustado para o último dia do mês quando o mês não tiver o due_day
     * (ex.: due_day 31 em fevereiro).
     */
    public function dueDateFor(?Carbon $month = null): Carbon
    {
        $month ??= now();

        return $month->copy()->startOfMonth()->addDays(min($this->due_day, $month->daysInMonth) - 1);
    }

    public function hasTransactionFor(Carbon $month): bool
    {
        return $this->transactions()
            ->whereBetween('competency_date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->exists();
    }
}
