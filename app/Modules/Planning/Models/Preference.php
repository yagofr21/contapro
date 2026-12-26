<?php

namespace App\Modules\Planning\Models;

use App\Models\User;
use App\Modules\Planning\Services\TypeCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Preference extends Model
{
    protected $table = 'planning_preferences';

    protected $guarded = ['id'];

    protected $attributes = [
        'review_day' => 'sunday',
        'review_time' => '19:00',
        'review_reminder' => true,
    ];

    protected $casts = [
        'review_reminder' => 'boolean',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Preferências da pessoa. No primeiro acesso ao módulo, cria também o catálogo de tipos. */
    public static function for(User $user): self
    {
        return self::query()->where('user_id', $user->id)->first() ?? DB::transaction(function () use ($user): self {
            $preference = self::query()->createOrFirst(['user_id' => $user->id]);

            if ($preference->wasRecentlyCreated) {
                app(TypeCatalog::class)->installDefaults($user);
            }

            return $preference;
        }, 3);
    }
}
