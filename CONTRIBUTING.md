# Личный кабинет курсанта

[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)](https://www.php.net)
[![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com)
[![CI](https://github.com/limoore21/LK-students/actions/workflows/main.yml/badge.svg?branch=develop)](https://github.com/limoore21/LK-students/actions/workflows/main.yml)

Веб-приложение, которое заменяет бумажные журналы и заявления: курсант видит свои отметки и расписание, заказывает справки, старшина ведёт журнал, куратор и командир согласуют рапорты, учебное отделение смотрит журналы всех групп и выгружает отчёты.

Проект создан группой **31ИСП** во время учебной практики.

## Тестовый стенд

- Приложение: <http://lk-students-test.duckdns.org>
- Документация API (Swagger): <http://lk-students-test.duckdns.org/api/documentation>

## Возможности

- **Личный кабинет курсанта** — свои отметки за неделю, замечания, справки и рапорты, статистика за всё время.
- **Старшинский журнал** — отметки по парам без перезагрузки страницы, замечания, подписи за день, экспорт за неделю и месяц в Excel.
- **Справки и рапорты** — загрузка оправдательных документов, проверка и автоматическое заполнение журнала.
- **Оценки и посещаемость** — оценки по всем предметам и посещаемость за месяц, экспорт.
- **Учебное расписание** — расписание на день и полное расписание, кабинеты (в том числе для преподавателей без постоянного кабинета), импорт из Excel.
- **Расписание экзаменов и дифзачётов** — по отделению.
- **Расписание звонков** — шаблоны, изменения и уведомления классных руководителей о смене звонков.
- **Достижения** — загрузка курсантом и модерация куратором.
- **Опросы и предложения** — обращения, опросы и голосования.
- **Рапорты** — подача курсантом и согласование куратором, командиром и учебным отделением.
- **Заявки на справки** — курсант заказывает, учебный отдел обрабатывает.
- **Задолженности** — учёт долгов по предметам.
- **Профиль** — данные и аватар с модерацией.
- **Уведомления** — внутри приложения.
- **API** — JSON API с описанием в Swagger.

## Роли

| Роль | Что доступно |
|---|---|
| Курсант (`user`) | личный кабинет, загрузка справок, заявки, рапорты, достижения, опросы |
| Старшина (`sergeant`) | журнал своей группы, замечания, подписи за день, модерация аватаров |
| Куратор (`curator`) | журналы своих групп, рапорты, карточки курсантов, модерация достижений |
| Командир (`commander`) | журналы своих рот, рапорты |
| Учебное отделение (`study_office`) | просмотр журналов всех групп и экспорт, заявки на справки, рапорты, управление расписанием |
| Преподаватель (`teacher`) | оценки, посещаемость, расписание экзаменов |
| Администратор (`admin`) | полный доступ |

## Технологии

- **Backend:** PHP 8.3+ (в CI — 8.5), Laravel 13
- **База данных:** MySQL / MariaDB
- **Frontend:** Blade-шаблоны, Tailwind CSS и Alpine.js через CDN
- **Сборка:** Vite 8 и TypeScript 5.9 — скрипт журнала (`npm run build:journal` → `public/js/journal.js`)
- **Файлы:** `maatwebsite/excel` — выгрузки в XLSX, `barryvdh/laravel-dompdf` — PDF
- **API:** `darkaonline/l5-swagger` — Swagger UI
- **Тесты:** PHPUnit 12.5, Paratest, Laravel Dusk; стиль кода — Laravel Pint
- **Инфраструктура:** Docker (php-fpm 8.5 + nginx + MariaDB 11.4), GitHub Actions

## Требования

- PHP 8.3+ (расширения: `pdo_mysql`, `mbstring`, `gd`, `zip`, `intl`, `bcmath`, `exif`, `pcntl`)
- Composer 2
- MySQL или MariaDB
- Node.js 20+ и npm — только для пересборки фронтенда

## Как запустить локально

### PHP + MySQL

```bash
git clone https://github.com/limoore21/LK-students.git
cd LK-students
git checkout develop

composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

Создайте пустую базу `lk_students`, пропишите доступы в `.env` (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) и выполните:

```bash
php artisan migrate
php artisan db:seed           # справочники и тестовое окружение
php artisan storage:link      # раздача аватаров и документов
php artisan serve
```

Приложение откроется на <http://127.0.0.1:8000>.

### Docker

```bash
cp .env.example .env
```

В `.env` укажите `APP_KEY`, `DB_HOST=db`, `DB_PORT=3306`, `DB_DATABASE=lk_students`, `DB_USERNAME=root`, `DB_PASSWORD=...`, а в `.env.database` — `MARIADB_ROOT_PASSWORD` с тем же паролем. База `lk_students` должна существовать. Дальше:

```bash
docker compose up -d --build
docker compose exec web php artisan migrate --seed
docker compose exec web php artisan storage:link
```

- Приложение: <http://localhost> (nginx, порт 80)
- MariaDB: порт 3307 на хосте

## Демо-аккаунты

```bash
php artisan db:seed --class="Database\Seeders\Journal\DemoAccountsSeeder"
```

| Роль | Логин | Пароль |
|---|---|---|
| Курсант | `cadet@demo.ru` | `password` |
| Старшина | `sergeant@demo.ru` | `password` |
| Куратор | `curator@demo.ru` | `password` |
| Командир | `commander@demo.ru` | `password` |
| Администратор | `admin@demo.ru` | `password` |

Все в группе «ИС-21»: курсант и старшина состоят в ней, куратор закреплён за группой, командир — за ротой.

## Тесты

```bash
php artisan test               # все тесты
php artisan test --parallel    # параллельно
php artisan test --filter=Journal
```

Сейчас в проекте 56 файлов тестов и больше 400 тест-методов. Тесты идут на sqlite в памяти, поднимать базу не нужно. В GitHub Actions они запускаются на каждый push в `develop` и `main` и на каждый PR в `develop`.

## API

- Swagger UI: `/api/documentation`
- JSON API: `/api/v1/...` — журнал, расписание, обращения; `/api/schedules` — расписание экзаменов
- Авторизация — сессия сайта (cookie + CSRF), токены не используются

## Структура проекта

```
app/
  Http/Controllers/   контроллеры по модулям
  Models/             модели Eloquent
  Services/           бизнес-логика (журнал, расписание, достижения, опросы)
  Policies/           права доступа
  Exports/            выгрузки в Excel
database/
  migrations/         миграции
  seeders/            справочники и демо-аккаунты
docs/schedule/        документация модуля «Учебное расписание»
resources/
  views/              Blade-шаблоны
  js/                 исходники скрипта журнала (TypeScript)
routes/               маршруты: web.php и файлы по модулям
tests/                тесты: Feature, Unit, Browser
database.xml          схема БД (открывается в diagrams.net)
```

## Как участвовать

Правила работы описаны в [CONTRIBUTING.md](CONTRIBUTING.md): отдельная ветка на задачу от `develop`, префиксы коммитов `feat:` / `fix:` / `docs:`, работа в парах и тесты перед Pull Request.

## Команда

Над проектом работала группа **31ИСП**.

### Кто работал над модулями

| Модуль | Кто работал |
|---|---|
| Заказ справок и других документов | Вернер Л., Фролова |
| Расписание экзаменов и дифзачётов (отделение) | Жуков, Зеленский |
| Расписание звонков (о смене звонков уведомляется кл. руководитель) | Столбовая, Хидирова |
| Вкладка с оценками по всем предметам и посещаемостью за месяц | Бердиев, Уразгалиев |
| Старшинский журнал в электронном виде | Ахаев, Сапралиева |
| Расписание на неделю: может меняться в течение недели, с кабинетами, в том числе преподавателей без своего кабинета; расписание за текущий день и полное расписание; импортирует кл. руководитель | Арунов, Ланцетов |
| Добавление своих регалий в профиль (модерация кл. руководителя) | Кутлалиев, Кундикеров |
| Опросы: предложения по улучшению | Лидер, Сатенов |

## Обратная связь

- Issues: <https://github.com/limoore21/LK-students/issues>
- Pull Requests: <https://github.com/limoore21/LK-students/pulls>

## Лицензия

Учебный проект, отдельная лицензия не указана.
