# Модуль «Учебное расписание» (две недели + ежедневные кабинеты)

Реализация концепции ИС управления учебным расписанием от 02.12.2026.

## Что сделано

| Требование концепции | Реализация |
|---|---|
| Импорт Excel на 2 недели для всех групп (дата, пара, предмет, преподаватель, кабинет, группа) | `ScheduleImportService`, `POST /schedule/import`, экран «1. Импорт расписания» |
| Статус импорта: успех / ошибка с номером строки | flash `import_success` / `import_error` + `import_errors`, запись в `schedule_imports` |
| Ручное добавление, правка, удаление | `ScheduleLessonController`, `StoreScheduleLessonRequest` / `UpdateScheduleLessonRequest` |
| Ежедневное назначение кабинетов преподавателям без постоянного | экран «2. Назначение кабинетов», `POST /schedule/rooms/assign`, `ScheduleService::assignRooms()` |
| Расписание на сегодня / текущую неделю / две недели / отдельный день | `StudyScheduleController@index`, режимы `today`, `week`, `two-weeks`, `day` |
| Роли: УЧ — полный доступ; куратор — чтение 2 недели и по дням; курсант — сегодня и текущая неделя | `ScheduleAccessService` + `role:study_office,admin` на маршрутах управления |

## JSON API

Для программного доступа добавлен JSON API `/api/v1/schedule` с теми же ограничениями по ролям и группам.
Маршруты, параметры, форматы ответов и правила сессионной авторизации описаны в [API.md](API.md).

## Маршруты

| Метод | URI | Имя | Доступ |
|---|---|---|---|
| GET | `/schedule` | `study-schedule.index` | все авторизованные |
| GET | `/schedule/manage` | `study-schedule.manage` | study_office, admin |
| POST | `/schedule/import` | `study-schedule.import` | study_office, admin |
| GET/POST | `/schedule/lessons/create`, `/schedule/lessons` | `study-schedule.lessons.*` | study_office, admin |
| PUT/DELETE | `/schedule/lessons/{lesson}` | `study-schedule.lessons.update/destroy` | study_office, admin |
| POST | `/schedule/rooms/assign` | `study-schedule.rooms.assign` | study_office, admin |

## Данные

Используются существующие таблицы: `schedule_lessons`, `schedule_imports`, `schedule_change_logs`,
`study_groups`, `subjects`, `teachers`, `rooms`.

Добавлена миграция `2026_12_09_120000_add_unique_index_to_schedule_lessons_table.php`:
уникальный ключ `group_id + date + pair_number + subgroup` и индекс по `date`
(как в схеме БД v2).

Назначение кабинета преподавателю без личного кабинета пишется в `schedule_lessons.room_id`,
каждое изменение фиксируется в `schedule_change_logs`.

## Демо-данные

```bash
php artisan db:seed --class=ScheduleDemoSeeder
```

Создаёт кабинеты, предметы, 8 преподавателей (3 без постоянного кабинета),
группы ИС-31/ИС-32 и расписание на две недели. Такой же набор справочников
без занятий — `ScheduleDirectorySeeder`.

## Импорт файла

Поддерживаются `.xlsx`, `.xls` (через `phpoffice/phpspreadsheet`) и `.csv`.

Если пакет для Excel ещё не установлен:

```bash
composer require phpoffice/phpspreadsheet
```

CSV работает без дополнительных зависимостей — удобно для проверки.
Заголовки распознаются по русским и английским названиям колонок,
даты — `ДД.ММ.ГГГГ` или `ГГГГ-ММ-ДД` (в том числе Excel-сериалы).

## Проверки при импорте

- обязательные колонки: Дата, Номер пары, Предмет, Преподаватель, Группа (Кабинет — опционально);
- дата и номер пары (1–12), подгруппа 0/1/2;
- существование группы (группы не создаются автоматически);
- дубли пар у группы и занятость преподавателя/кабинета в один день и пару;
- при любой ошибке импорт отменяется целиком и возвращает список проблемных строк.
