<?php

namespace App\Http\Controllers\Journal\Api;

use OpenApi\Attributes as OA;

/**
 * Схемы ответов API старшинского журнала для Swagger.
 *
 * Описаны один раз и подключаются по ссылке (#/components/schemas/...),
 * чтобы структура JSON была видна в /api/documentation.
 */
#[OA\Schema(
    schema: 'JournalGroup',
    type: 'object',
    description: 'Учебная группа',
    required: ['id', 'name'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 3),
        new OA\Property(property: 'name', type: 'string', example: 'ИС-21'),
    ]
)]
#[OA\Schema(
    schema: 'JournalStatus',
    type: 'object',
    description: 'Статус отсутствия из справочника',
    required: ['id', 'code', 'name', 'is_excused'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 2),
        new OA\Property(property: 'code', type: 'string', example: 'Б'),
        new OA\Property(property: 'name', type: 'string', example: 'Болезнь'),
        new OA\Property(property: 'is_excused', type: 'boolean', example: true),
    ]
)]
#[OA\Schema(
    schema: 'JournalTotals',
    type: 'object',
    description: 'Итоги по отметкам: всего, уважительных, неуважительных',
    required: ['total', 'excused', 'unexcused'],
    properties: [
        new OA\Property(property: 'total', type: 'integer', example: 5),
        new OA\Property(property: 'excused', type: 'integer', example: 3),
        new OA\Property(property: 'unexcused', type: 'integer', example: 2),
    ]
)]
#[OA\Schema(
    schema: 'JournalRecord',
    type: 'object',
    description: 'Отметка отсутствия за одну пару',
    required: ['id', 'user_id', 'group_id', 'date', 'lesson_number', 'subject_name', 'status_id'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 15),
        new OA\Property(property: 'user_id', type: 'integer', example: 7),
        new OA\Property(property: 'user_name', type: 'string', nullable: true, example: 'Иванов И.И.'),
        new OA\Property(property: 'group_id', type: 'integer', example: 3),
        new OA\Property(property: 'date', type: 'string', format: 'date', example: '2026-12-14'),
        new OA\Property(property: 'lesson_number', type: 'integer', example: 2),
        new OA\Property(property: 'subject_name', type: 'string', example: 'Тактическая подготовка'),
        new OA\Property(property: 'status_id', type: 'integer', example: 2),
        new OA\Property(property: 'status_code', type: 'string', nullable: true, example: 'Б'),
        new OA\Property(property: 'status_name', type: 'string', nullable: true, example: 'Болезнь'),
        new OA\Property(property: 'is_excused', type: 'boolean', nullable: true, example: true),
        new OA\Property(property: 'document_id', type: 'integer', nullable: true, example: 4),
    ]
)]
#[OA\Schema(
    schema: 'JournalDocument',
    type: 'object',
    description: 'Справка или рапорт курсанта',
    required: ['id', 'user_id', 'status_id', 'date_from', 'date_to', 'validation_status'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 4),
        new OA\Property(property: 'user_id', type: 'integer', example: 7),
        new OA\Property(property: 'user_name', type: 'string', nullable: true, example: 'Иванов И.И.'),
        new OA\Property(property: 'status_id', type: 'integer', example: 2),
        new OA\Property(property: 'status_code', type: 'string', nullable: true, example: 'Б'),
        new OA\Property(property: 'status_name', type: 'string', nullable: true, example: 'Болезнь'),
        new OA\Property(property: 'date_from', type: 'string', format: 'date', example: '2026-12-14'),
        new OA\Property(property: 'date_to', type: 'string', format: 'date', example: '2026-12-16'),
        new OA\Property(property: 'validation_status', type: 'string', enum: ['pending', 'approved', 'rejected'], example: 'approved'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', nullable: true, example: '2026-12-14T10:15:00+00:00'),
    ]
)]
#[OA\Schema(
    schema: 'JournalRemark',
    type: 'object',
    description: 'Замечание по дисциплине',
    required: ['id', 'date', 'text'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 9),
        new OA\Property(property: 'user_id', type: 'integer', nullable: true, example: 7),
        new OA\Property(property: 'user_name', type: 'string', nullable: true, example: 'Иванов И.И.'),
        new OA\Property(property: 'date', type: 'string', format: 'date', example: '2026-12-14'),
        new OA\Property(property: 'text', type: 'string', example: 'Опоздал на построение'),
        new OA\Property(property: 'commander_id', type: 'integer', nullable: true, example: 12),
        new OA\Property(property: 'commander_name', type: 'string', nullable: true, example: 'Петров П.П.'),
        new OA\Property(property: 'signed_at', type: 'string', format: 'date-time', nullable: true, example: '2026-12-14T10:20:00+00:00'),
    ]
)]
#[OA\Schema(
    schema: 'JournalError',
    type: 'object',
    description: 'Ошибка: текст сообщения',
    required: ['message'],
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'Список групп доступен только сотрудникам.'),
    ]
)]
#[OA\Schema(
    schema: 'JournalValidationError',
    type: 'object',
    description: 'Ошибка проверки параметров: сообщение и список ошибок по полям',
    required: ['message', 'errors'],
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'Поле group_id обязательно.'),
        new OA\Property(
            property: 'errors',
            type: 'object',
            additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string'))
        ),
    ]
)]
class JournalSchemas
{
}