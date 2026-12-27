<?php

namespace App\Modules\Dashboard\Models;

use App\Models\User;
use App\Modules\Finance\Models\FinancialGoal;
use Database\Factories\WidgetDeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Aparelho que lê o resumo financeiro em um widget. Sem token, ainda aguarda o pareamento.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $financial_goal_id
 * @property string $name
 * @property bool $hide_values
 * @property string|null $pairing_code_hash
 * @property Carbon|null $pairing_expires_at
 * @property string|null $token_hash
 * @property Carbon|null $paired_at
 * @property Carbon|null $last_used_at
 * @property User $user
 */
#[Fillable(['financial_goal_id', 'name', 'hide_values', 'pairing_code_hash', 'pairing_expires_at', 'token_hash', 'paired_at', 'last_used_at'])]
#[Hidden(['pairing_code_hash', 'token_hash'])]
#[UseFactory(WidgetDeviceFactory::class)]
class WidgetDevice extends Model
{
    /** @use HasFactory<WidgetDeviceFactory> */
    use HasFactory;

    public static function hashSecret(string $secret): string
    {
        return hash_hmac('sha256', $secret, (string) config('app.key'));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<FinancialGoal, $this> */
    public function financialGoal(): BelongsTo
    {
        return $this->belongsTo(FinancialGoal::class);
    }

    protected function casts(): array
    {
        return [
            'hide_values' => 'boolean',
            'pairing_expires_at' => 'datetime',
            'paired_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }
}
