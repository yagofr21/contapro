<?php

namespace App\Modules\Finance\Models;

use App\Models\User;
use Database\Factories\SavingsPotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $account_id
 * @property int|null $category_id
 * @property numeric-string|null $cdi_percentage
 * @property numeric-string $tax_rate
 * @property bool $is_automatic
 * @property Carbon $accrued_through Last CDI date already reflected in the account balance.
 * @property User $user
 * @property FinancialAccount $account
 */
#[Fillable(['user_id', 'account_id', 'category_id', 'cdi_percentage', 'tax_rate', 'is_automatic', 'accrued_through'])]
#[UseFactory(SavingsPotFactory::class)]
class SavingsPot extends Model
{
    /** @use HasFactory<SavingsPotFactory> */
    use HasFactory;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<FinancialAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'account_id');
    }

    protected function casts(): array
    {
        return [
            'cdi_percentage' => 'decimal:3',
            'tax_rate' => 'decimal:2',
            'is_automatic' => 'boolean',
            'accrued_through' => 'date',
        ];
    }
}
