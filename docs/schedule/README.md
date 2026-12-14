# Модуль «Учебное расписание» (две недели + ежедневные кабинеты)

Реализация концепции ИС управления учебным расписанием от 02.12.2026.

## Структура модуля

| Слой | Файлы |
|---|---|
| Контроллеры | `StudyScheduleController` (просмотр, панель управления, импорт), `ScheduleLessonController` (ручное добавление/правка/удаление, назначение кабинетов) |
| FormRequest | `app/Http/Requests/Schedule/*`: `ImportScheduleRequest`, `StoreScheduleLessonRequest`, `UpdateScheduleLessonRequest`, `AssignRoomsRequest` |
| Сервисы | `ScheduleAccessService` (права и доступные режимы), `ScheduleService` (выборки, CRUD занятий, конфликты, кабинеты), `ScheduleImportService` (сценарий импорта) |
| Импорт | `app/Services/Schedule/Import/`: `ScheduleImportReader` (чтение .xlsx/.csv), `ScheduleImportListParser` (разбор списка), `ScheduleGroupRegistrar` (группы и курс из названия), `ScheduleImportWriter` (конфликты и запись в базу) |
| Модели | `ScheduleLesson`, `ScheduleImport`, `ScheduleChangeLog`, `Schedule` (экзамены, `exam_schedules`) |
| Разбор файлов | `app/Support/ScheduleGridParser` (файл-«сетка»), `app/Support/XlsxReader` (.xlsx без внешних библиотек), `app/Support/ScheduleDate` (русские даты) |
| Шаблоны | `resources/views/study-schedule/`: `index`, `manage`, `create`, `edit`, `partials/{alerts,form,room-badge}` |

## Что сделано

| Требование концепции | Реализация |
|---|---|
| Импорт Excel на 2 недели для всех групп (дата, пара, предмет, преподаватель, кабинет, группа) | `ScheduleImportService`, `POST /schedule/import`, экран «1. Импорт расписания» |
| Статус импорта: успех / ошибка с номером строки | flash `import_success` / `import_error` + `import_errors`, запись в `schedule_imports` |
| Ручное добавление, правка, удаление | `ScheduleLessonController`, `StoreScheduleLessonRequest` / `UpdateScheduleLessonRequest` |
| Ежедневное назначение кабинетов преподавателям без постоянного | экран «2. Назначение кабинетов», `POST /schedule/rooms/assign`, `ScheduleService::assignRooms()` |
| Расписание на сегодня / текущую неделю / две недели / отдельный день | `StudyScheduleController@index`, режимы `today`, `week`, `two-weeks`, `day` |
| Роли: УЧ — полный доступ; куратор — чтение 2 недели и по дням; курсант — сегодня и текущая неделя | `ScheduleAccessService` + `role:study_office,admin` на маршрутах управления |

## Маршруты

| Метод | URI | Имя | Доступ |
|---|---|---|---|
| GET | `/schedule` | `study-schedule.index` | все авторизованные |
| GET | `/schedule/day/{date?}` | `study-schedule.day` | все авторизованные |
| GET | `/schedule/manage` | `study-schedule.manage` | study_office, admin |
| POST | `/schedule/import` | `study-schedule.import` | study_office, admin |
| GET/POST | `/schedule/lessons/create`, `/schedule/lessons` | `study-schedule.lessons.*` | study_office, admin |
| GET | `/schedule/lessons/{lesson}/edit` | `study-schedule.lessons.edit` | study_office, admin |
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

Поддерживаются `.xlsx` (своим ридером `XlsxReader` — нужно только расширение PHP `zip`,
PhpSpreadsheet не требуется) и `.csv`. Файлы старого формата `.xls` не читаются:
их нужно пересохранить как `.xlsx` или `.csv` (вопрос к учебной части).

CSV работает без дополнительных зависимостей — удобно для проверки.
Заголовки распознаются по русским и английским названиям колонок,
даты — `ДД.ММ.ГГГГ` или `ГГГГ-ММ-ДД` (в том числе Excel-сериалы).

### Группы

Группы учебной части постоянны: создаются один раз, дальше каждый год меняется
только состав курсантов. Если в файле есть группа, которой нет в системе, импорт
сообщает её название и отказывает. Галочка «Создать отсутствующие группы»
создаёт их автоматически; курс берётся из названия («11 ММ» — 1, «31 ИСП» — 3).

### Проверки при импорте

- обязательные колонки: Дата, Номер пары, Предмет, Преподаватель, Группа (Кабинет — опционально);
- дата и номер пары (1–12), подгруппа 0/1/2;
- существование группы (или явное согласие на создание отсутствующих);
- дубли пар у группы и занятость преподавателя в один день и пару — ошибка, импорт отменяется целиком;
- пересечение кабинетов (две группы в одном кабинете в одну дату и пару, в том числе
  внутри файла) — предупреждение: импорт проходит, список пересечений показывается
  в результате и вверху страницы;
- при замене занятия групп из файла на даты из файла обновляются или удаляются,
  поэтому повторная загрузка того же файла не конфликтует сама с собой.
