<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Status extends Model
{
    protected $table = 'statuses';

    protected $fillable = [
        'code',       // 'Н', 'У', 'Б'
        'name',       // 'Неуважительная', 'Уважительная', 'Болезнь'
        'is_excused', // 1 или 0 (уважительная или нет)
    ];
}