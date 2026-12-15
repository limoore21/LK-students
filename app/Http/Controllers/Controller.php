<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'LK-Students API',
    description: 'Документация API для Личного кабинета курсанта'
)]
#[OA\Server(
    url: '/api',
    description: 'Основной API сервер'
)]
abstract class Controller
{
    //
}
