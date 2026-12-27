<?php

namespace App\Modules\Reading\Models;

use Illuminate\Database\Eloquent\Model;

/** Meta anual de leitura: minutos por dia e livros por ano. */
class Goal extends Model
{
    protected $table = 'reading_goals';

    protected $guarded = ['id'];

    protected $casts = [
        'year' => 'integer',
        'minutes' => 'integer',
        'books' => 'integer',
    ];
}
