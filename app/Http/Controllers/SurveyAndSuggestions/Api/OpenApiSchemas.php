<?php

namespace App\Http\Controllers\SurveyAndSuggestions\Api;

use OpenApi\Attributes as OA;

/**
 * Переиспользуемые компоненты Swagger (OpenAPI) для API модуля «Опросы и предложения».
 *
 * Класс не содержит логики: он нужен только как носитель атрибутов, на которые
 * ссылаются операции API-контроллеров через `#/components/schemas/...`
 * и `#/components/responses/...`. Лежит рядом с контроллерами, потому что
 * l5-swagger сканирует только app/Http/Controllers.
 *
 * При изменении ресурсов (app/Http/Resources/SurveyAndSuggestions) или правил
 * валидации (app/Http/Requests/SurveyAndSuggestions) обновите схемы здесь
 * и перегенерируйте документацию: `php artisan l5-swagger:generate`.
 */

// ---------------------------------------------------------------------------
// Общие ответы API (ошибки /api/* всегда отдаются в JSON, см. bootstrap/app.php)
// ---------------------------------------------------------------------------
#[OA\Schema(
    schema: 'ApiMessage',
    description: 'Ответ с текстовым сообщением',
    required: ['message'],
    properties: [
        new OA\Property(property: 'message', type: 'string'),
    ],
    type: 'object'
)]
#[OA\Schema(
    schema: 'ApiValidationError',
    description: 'Ошибка валидации запроса',
    required: ['message', 'errors'],
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'Поле «Заголовок» обязательно для заполнения.'),
        new OA\Property(
            property: 'errors',
            description: 'Сообщения об ошибках, сгруппированные по полям',
            type: 'object',
            example: ['title' => ['Поле «Заголовок» обязательно для заполнения.']],
            additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string'))
        ),
    ],
    type: 'object'
)]
#[OA\Response(
    response: 'Unauthenticated',
    description: 'Пользователь не авторизован (нет активной сессии)',
    content: new OA\JsonContent(ref: '#/components/schemas/ApiMessage', example: ['message' => 'Unauthenticated.'])
)]
#[OA\Response(
    response: 'Forbidden',
    description: 'Недостаточно прав для выполнения действия',
    content: new OA\JsonContent(ref: '#/components/schemas/ApiMessage', example: ['message' => 'This action is unauthorized.'])
)]
#[OA\Response(
    response: 'NotFound',
    description: 'Запись не найдена',
    content: new OA\JsonContent(ref: '#/components/schemas/ApiMessage', example: ['message' => 'No query results for model [App\\Models\\SurveyAndSuggestions\\AppealSuggestion].'])
)]
#[OA\Response(
    response: 'ValidationError',
    description: 'Ошибка валидации',
    content: new OA\JsonContent(ref: '#/components/schemas/ApiValidationError')
)]

// ---------------------------------------------------------------------------
// Категории и пагинация
// ---------------------------------------------------------------------------
#[OA\Schema(
    schema: 'AppealCategory',
    description: 'Категория обращения',
    required: ['id', 'name', 'sort_order'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Учебный процесс'),
        new OA\Property(property: 'sort_order', description: 'Порядок сортировки', type: 'integer', example: 10),
    ],
    type: 'object'
)]
#[OA\Schema(
    schema: 'AppealCategoryShort',
    description: 'Краткие данные категории обращения',
    required: ['id', 'name'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Учебный процесс'),
    ],
    type: 'object'
)]
#[OA\Schema(
    schema: 'AppealPaginationMeta',
    description: 'Служебные поля постраничного ответа (по 10 записей на страницу)',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer', example: 1),
        new OA\Property(property: 'first_page_url', type: 'string', example: 'http://localhost/api/v1/appeals?page=1'),
        new OA\Property(property: 'from', description: 'Номер первой записи на странице', type: 'integer', example: 1, nullable: true),
        new OA\Property(property: 'last_page', type: 'integer', example: 3),
        new OA\Property(property: 'last_page_url', type: 'string', example: 'http://localhost/api/v1/appeals?page=3'),
        new OA\Property(
            property: 'links',
            description: 'Ссылки для построения пагинации',
            type: 'array',
            items: new OA\Items(
                properties: [
                    new OA\Property(property: 'url', type: 'string', nullable: true),
                    new OA\Property(property: 'label', type: 'string'),
                    new OA\Property(property: 'page', type: 'integer', nullable: true),
                    new OA\Property(property: 'active', type: 'boolean'),
                ],
                type: 'object'
            )
        ),
        new OA\Property(property: 'next_page_url', type: 'string', example: 'http://localhost/api/v1/appeals?page=2', nullable: true),
        new OA\Property(property: 'path', type: 'string', example: 'http://localhost/api/v1/appeals'),
        new OA\Property(property: 'per_page', type: 'integer', example: 10),
        new OA\Property(property: 'prev_page_url', type: 'string', example: null, nullable: true),
        new OA\Property(property: 'to', description: 'Номер последней записи на странице', type: 'integer', example: 10, nullable: true),
        new OA\Property(property: 'total', description: 'Всего записей', type: 'integer', example: 27),
    ],
    type: 'object'
)]

// ---------------------------------------------------------------------------
// Предложения
// ---------------------------------------------------------------------------
#[OA\Schema(
    schema: 'AppealSuggestionStatus',
    description: 'Статус предложения: open — новое, in_progress — на рассмотрении, apply — принято, reject — отклонено',
    type: 'string',
    enum: ['open', 'in_progress', 'apply', 'reject'],
    example: 'open'
)]
#[OA\Schema(
    schema: 'AppealSuggestion',
    description: 'Предложение по улучшению',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 15),
        new OA\Property(property: 'type', description: 'Тип обращения', type: 'string', enum: ['suggestion']),
        new OA\Property(property: 'title', type: 'string', example: 'Продлить работу библиотеки'),
        new OA\Property(property: 'content', type: 'string', example: 'Предлагаю продлить работу библиотеки до 21:00 в период сессии.'),
        new OA\Property(
            property: 'status',
            ref: '#/components/schemas/AppealSuggestionStatus',
            description: 'Статус рассмотрения; в ответе на создание предложения может быть null (тогда действует статус open)',
            nullable: true
        ),
        new OA\Property(property: 'status_label', description: 'Название статуса для отображения', type: 'string', example: 'Новое / Активно'),
        new OA\Property(property: 'status_color', description: 'CSS-классы (Tailwind) для бейджа статуса', type: 'string', example: 'bg-yellow-100 text-yellow-800'),
        new OA\Property(property: 'is_anonymously', description: 'Анонимное обращение', type: 'boolean', example: false),
        new OA\Property(property: 'appeal_category_id', type: 'integer', example: 1),
        new OA\Property(property: 'category', ref: '#/components/schemas/AppealCategoryShort', nullable: true),
        new OA\Property(property: 'author_name', description: 'Имя автора; для анонимных обращений — «Аноним»', type: 'string', example: 'Иванов Иван'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ],
    type: 'object'
)]
#[OA\Schema(
    schema: 'AppealSuggestionPage',
    description: 'Страница списка предложений',
    allOf: [
        new OA\Schema(ref: '#/components/schemas/AppealPaginationMeta'),
        new OA\Schema(properties: [
            new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/AppealSuggestion')),
        ]),
    ]
)]
#[OA\Schema(
    schema: 'AppealComment',
    description: 'Комментарий (ответ) к предложению',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 4),
        new OA\Property(property: 'appeal_suggestion_id', type: 'integer', example: 15),
        new OA\Property(property: 'content', type: 'string', example: 'Предложение принято, график будет изменён.'),
        new OA\Property(property: 'author_name', type: 'string', example: 'Петров Пётр'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ],
    type: 'object'
)]
#[OA\Schema(
    schema: 'AppealSuggestionCreateRequest',
    description: 'Данные для создания предложения',
    required: ['title', 'content', 'appeal_category_id'],
    properties: [
        new OA\Property(property: 'title', type: 'string', maxLength: 100, minLength: 5, example: 'Продлить работу библиотеки'),
        new OA\Property(property: 'content', type: 'string', maxLength: 2000, minLength: 10, example: 'Предлагаю продлить работу библиотеки до 21:00 в период сессии.'),
        new OA\Property(property: 'appeal_category_id', description: 'Идентификатор категории обращения', type: 'integer', example: 1),
        new OA\Property(property: 'is_anonymously', description: 'Отправить анонимно', type: 'boolean', example: false, nullable: true),
        new OA\Property(
            property: 'group_id',
            description: 'Идентификатор учебной группы. Для ролей user и sergeant игнорируется — подставляется группа из профиля',
            type: 'integer',
            example: null,
            nullable: true
        ),
    ],
    type: 'object'
)]
#[OA\Schema(
    schema: 'AppealCommentCreateRequest',
    description: 'Данные комментария к предложению',
    required: ['content'],
    properties: [
        new OA\Property(property: 'content', type: 'string', maxLength: 2000, minLength: 10, example: 'Предложение принято, график будет изменён.'),
        new OA\Property(
            property: 'status',
            ref: '#/components/schemas/AppealSuggestionStatus',
            description: 'Новый статус предложения; если не передан — статус не меняется',
            example: 'apply',
            nullable: true
        ),
    ],
    type: 'object'
)]

// ---------------------------------------------------------------------------
// Опросы
// ---------------------------------------------------------------------------
#[OA\Schema(
    schema: 'AppealSurvey',
    description: 'Опрос',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 7),
        new OA\Property(property: 'type', description: 'Тип обращения', type: 'string', enum: ['poll']),
        new OA\Property(property: 'title', type: 'string', example: 'Формат дня открытых дверей'),
        new OA\Property(property: 'content', type: 'string', example: 'Выберите удобный формат проведения мероприятия.'),
        new OA\Property(property: 'is_anonymously', description: 'Анонимный опрос', type: 'boolean', example: false),
        new OA\Property(property: 'expired_at', description: 'Дата окончания; null — бессрочный опрос', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'is_expired', description: 'Опрос завершён', type: 'boolean', example: false),
        new OA\Property(property: 'appeal_category_id', type: 'integer', example: 1),
        new OA\Property(property: 'category', ref: '#/components/schemas/AppealCategoryShort', nullable: true),
        new OA\Property(property: 'author_name', description: 'Имя автора; для анонимных опросов — «Аноним»', type: 'string', example: 'Петров Пётр'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ],
    type: 'object'
)]
#[OA\Schema(
    schema: 'AppealSurveyPage',
    description: 'Страница списка опросов',
    allOf: [
        new OA\Schema(ref: '#/components/schemas/AppealPaginationMeta'),
        new OA\Schema(properties: [
            new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/AppealSurvey')),
        ]),
    ]
)]
#[OA\Schema(
    schema: 'AppealSurveyVariation',
    description: 'Вариант ответа. Поля votes_count, percent и is_my_choice приходят только когда результаты раскрыты (show_results = true)',
    required: ['id', 'content'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 21),
        new OA\Property(property: 'content', type: 'string', example: 'Очно'),
        new OA\Property(property: 'votes_count', description: 'Количество голосов', type: 'integer', example: 12),
        new OA\Property(property: 'percent', description: 'Доля голосов в процентах (округлена до целого)', type: 'number', example: 67),
        new OA\Property(property: 'is_my_choice', description: 'Вариант выбран текущим пользователем', type: 'boolean', example: true),
    ],
    type: 'object'
)]
#[OA\Schema(
    schema: 'AppealSurveyDetails',
    description: 'Карточка опроса. Пока пользователь не проголосовал и опрос не завершён, результаты голосования не раскрываются',
    properties: [
        new OA\Property(property: 'survey', ref: '#/components/schemas/AppealSurvey'),
        new OA\Property(property: 'variations', type: 'array', items: new OA\Items(ref: '#/components/schemas/AppealSurveyVariation')),
        new OA\Property(property: 'total_votes', description: 'Всего голосов; null, пока результаты скрыты', type: 'integer', example: 18, nullable: true),
        new OA\Property(property: 'show_results', description: 'Результаты раскрыты (пользователь проголосовал или опрос завершён)', type: 'boolean', example: true),
        new OA\Property(property: 'user_voted_id', description: 'Идентификатор варианта, выбранного пользователем', type: 'integer', example: 21, nullable: true),
        new OA\Property(property: 'can_vote', description: 'Пользователь может проголосовать', type: 'boolean', example: false),
        new OA\Property(property: 'can_moderate', description: 'Пользователь может удалить опрос (curator, admin)', type: 'boolean', example: false),
    ],
    type: 'object'
)]
#[OA\Schema(
    schema: 'AppealSurveyCreateRequest',
    description: 'Данные для создания опроса',
    required: ['title', 'content', 'appeal_category_id', 'variations'],
    properties: [
        new OA\Property(property: 'title', type: 'string', maxLength: 100, minLength: 2, example: 'Формат дня открытых дверей'),
        new OA\Property(property: 'content', type: 'string', minLength: 2, example: 'Выберите удобный формат проведения мероприятия.'),
        new OA\Property(property: 'appeal_category_id', description: 'Идентификатор категории обращения', type: 'integer', example: 1),
        new OA\Property(property: 'is_anonymously', description: 'Анонимный опрос', type: 'boolean', example: false, nullable: true),
        new OA\Property(property: 'group_id', description: 'Идентификатор учебной группы', type: 'integer', example: null, nullable: true),
        new OA\Property(
            property: 'expired_at',
            description: 'Дата окончания (позже текущего момента); если не передана — опрос бессрочный',
            type: 'string',
            format: 'date-time',
            example: '2027-01-31 18:00:00',
            nullable: true
        ),
        new OA\Property(
            property: 'variations',
            description: 'Варианты ответа: от 2 до 6 неповторяющихся строк',
            type: 'array',
            items: new OA\Items(type: 'string', maxLength: 100, minLength: 1),
            maxItems: 6,
            minItems: 2,
            uniqueItems: true,
            example: ['Очно', 'Онлайн', 'Смешанный формат']
        ),
    ],
    type: 'object'
)]
#[OA\Schema(
    schema: 'AppealSurveyVoteRequest',
    description: 'Голос в опросе',
    required: ['answer_variant_id'],
    properties: [
        new OA\Property(property: 'answer_variant_id', description: 'Идентификатор варианта ответа этого опроса', type: 'integer', example: 21),
    ],
    type: 'object'
)]
final class OpenApiSchemas {}
