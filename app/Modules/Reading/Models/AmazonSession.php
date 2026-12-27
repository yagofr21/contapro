<?php

namespace App\Modules\Reading\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Sessão do histórico exportado pela Amazon.
 *
 * @property string $day data no formato Y-m-d
 */
class AmazonSession extends Model
{
    public $timestamps = false;

    protected $table = 'reading_amazon_sessions';

    protected $guarded = ['id'];

    protected $casts = [
        'start_ms' => 'integer',
        'duration_ms' => 'integer',
        'created_at' => 'immutable_datetime',
    ];

    public static function fingerprint(string $contentId, int $startMs, int $durationMs): string
    {
        return hash('sha256', "$contentId|$startMs|$durationMs");
    }
}
