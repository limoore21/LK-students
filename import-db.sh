#!/bin/bash
set -e

DUMP_FILE="lk_students.sql"
DB_NAME="${DB_DATABASE:-lk_students}"
DB_USER="${DB_USERNAME:-root}"
DB_PASS="${DB_PASSWORD:-}"

if [ -z "$DB_HOST" ]; then
    if [[ "$OSTYPE" == "msys" || "$OSTYPE" == "win32" ]]; then
        DB_HOST="127.0.1.19"
    else
        DB_HOST="127.0.0.1"
    fi
fi

echo "Начинаю импорт эталонной БД..."
echo "Внимание: Это полностью перезапишет базу '$DB_NAME'!"

if [ ! -f "$DUMP_FILE" ]; then
    echo "Файл дампа не найден: $DUMP_FILE"
    echo "Положите файл $DUMP_FILE в корень проекта."
    exit 1
fi

MYSQL_BIN="${DB_MYSQL_BIN:-}"

if [ -n "$MYSQL_BIN" ] && [ -f "$MYSQL_BIN" ]; then
    echo "Используется указанный клиент: $MYSQL_BIN"
elif command -v mysql &> /dev/null; then
    MYSQL_BIN=$(command -v mysql)
    echo "Найден MySQL в PATH: $MYSQL_BIN"
else
    echo "MySQL не найден в PATH. Пробуем стандартные пути OSPanel/Docker..."

    if [[ "$OSTYPE" == "msys" || "$OSTYPE" == "win32" ]]; then
        for path in \
        "/C/OSPanel/modules/MariaDB-11.4/bin/mysql.exe" \
        "/C/OSPanel/modules/MariaDB-10.11/bin/mysql.exe" \
        "/C/OSPanel/modules/MariaDB-10.8/bin/mysql.exe" \
        "/C/OSPanel/modules/MariaDB-10.6/bin/mysql.exe" \
        "/C/OSPanel/modules/MariaDB-10.5/bin/mysql.exe" \
        "/C/OSPanel/modules/MariaDB-10.4/bin/mysql.exe" \
        "/C/OSPanel/modules/MariaDB-10.3/bin/mysql.exe" \
        "/C/OSPanel/modules/MySQL-8.4/bin/mysql.exe" \
        "/C/OSPanel/modules/MySQL-8.0/bin/mysql.exe"; do
            if [ -f "$path" ]; then
                MYSQL_BIN="$path"
                break
            fi
        done
    else
        for path in \
            "/usr/bin/mysql" \
            "/usr/local/bin/mysql" \
            "/opt/homebrew/bin/mysql" \
            "/snap/bin/mysql"; do
            if [ -f "$path" ]; then
                MYSQL_BIN="$path"
                break
            fi
        done
    fi
fi

if [ -z "$MYSQL_BIN" ]; then
    echo "Не найден клиент MySQL/MariaDB ни в PATH, ни в стандартных папках!"
    echo "Установите MySQL-client или укажите путь через переменную DB_MYSQL_BIN"
    exit 1
fi

SSL_ARG=""
if "$MYSQL_BIN" --version 2>&1 | grep -qi "MariaDB"; then
    SSL_ARG="--skip-ssl"
fi

PASS_ARG=""
if [ -n "$DB_PASS" ]; then
    PASS_ARG="-p${DB_PASS}"
fi

echo "Пересоздаю базу '$DB_NAME' для полной перезаписи ($DB_HOST)..."
"$MYSQL_BIN" $SSL_ARG -h "$DB_HOST" -u "$DB_USER" $PASS_ARG -e "DROP DATABASE IF EXISTS \`$DB_NAME\`; CREATE DATABASE \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

echo "Импортирую $DUMP_FILE в базу '$DB_NAME' ($DB_HOST)..."
"$MYSQL_BIN" $SSL_ARG -h "$DB_HOST" -u "$DB_USER" $PASS_ARG "$DB_NAME" < "$DUMP_FILE"

if [ $? -eq 0 ]; then
    echo "БД успешно импортирована!"
    echo "Теперь запустите: php artisan cache:clear, а потом: php artisan config:clear"
else
    echo "Ошибка импорта! Проверьте подключение к БД и права доступа."
    exit 1
fi
