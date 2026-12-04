<?php

namespace App\Modules\Finance\Models;

use App\Models\User;
use Database\Factories\TransactionTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'name', 'type', 'account_id', 'destination_account_id', 'category_id'])]
#[UseFactory(TransactionTemplateFactory::class)]
class TransactionTemplate extends Model
{
    /** @use HasFactory<TransactionTemplateFactory> */
    use HasFactory;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
