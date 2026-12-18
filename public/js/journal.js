"use strict";
/**
 * Журнал старшины: отметки сохраняются без перезагрузки страницы.
 *
 * Исходник: resources/js/journal.ts
 * Сборка:   npm run build:journal  ->  public/js/journal.js
 * Подключение: страница журнала подключает собранный файл через <script src>.
 *
 * Без скрипта работает запасной вариант: у каждой клетки есть onchange,
 * который отправляет форму обычным способом. Скрипт снимает onchange,
 * отправляет форму через fetch и обновляет итоги из ответа сервера.
 */
(() => {
    'use strict';
    /** Сколько последних записей показывает история изменений */
    const LOG_LIMIT = 30;
    /** Через сколько миллисекунд скрывать сообщение о сохранении */
    const STATUS_TIMEOUT = 4000;
    let statusTimer;
    function query(selector) {
        return document.querySelector(selector);
    }
    function setText(element, value) {
        if (element !== null) {
            element.textContent = String(value);
        }
    }
    function classesOf(list) {
        return (list !== null && list !== void 0 ? list : '').split(/\s+/).filter((name) => name !== '');
    }
    /** Снимает классы всех состояний и ставит классы выбранного состояния */
    function switchClasses(element, add, remove) {
        for (const list of remove) {
            for (const name of classesOf(list)) {
                element.classList.remove(name);
            }
        }
        for (const name of classesOf(add)) {
            element.classList.add(name);
        }
    }
    /**
     * Атрибут true/false плюс классы из data-class-true и data-class-false.
     * Тесты смотрят на атрибут, а не на цвет, поэтому палитру можно менять.
     */
    function setFlag(element, attribute, value) {
        if (element === null) {
            return;
        }
        element.dataset[attribute] = value ? 'true' : 'false';
        const on = element.dataset.classTrue;
        const off = element.dataset.classFalse;
        switchClasses(element, value ? on : off, [on, off]);
    }
    /** Тон ячейки дня: неуважительные важнее уважительных, пустой день — нейтральный */
    function setTone(cell, totals) {
        const tone = totals.unexcused > 0 ? 'unexcused' : totals.excused > 0 ? 'excused' : 'empty';
        cell.dataset.hasUnexcused = totals.unexcused > 0 ? 'true' : 'false';
        cell.dataset.hasExcused = totals.excused > 0 ? 'true' : 'false';
        const variants = {
            unexcused: cell.dataset.classUnexcused,
            excused: cell.dataset.classExcused,
            empty: cell.dataset.classEmpty,
        };
        switchClasses(cell, variants[tone], Object.values(variants));
    }
    function applyTotals(data) {
        const cadetId = String(data.cadet.id);
        const hasUnexcused = data.cadet.unexcused > 0;
        setText(query(`[data-cadet-total="${cadetId}"]`), data.cadet.total);
        setText(query(`[data-cadet-excused="${cadetId}"]`), data.cadet.excused);
        const cadetUnexcused = query(`[data-cadet-unexcused="${cadetId}"]`);
        setText(cadetUnexcused, data.cadet.unexcused);
        setFlag(cadetUnexcused, 'hasUnexcused', hasUnexcused);
        setFlag(query(`[data-cadet-name="${cadetId}"]`), 'hasUnexcused', hasUnexcused);
        const day = query(`[data-day="${data.day.date}"]`);
        if (day !== null) {
            setText(day.querySelector('[data-day-total]'), data.day.total);
            const details = day.querySelector('[data-day-details]');
            if (details !== null) {
                details.textContent = `уваж. ${data.day.excused}, неуваж. ${data.day.unexcused}`;
                details.hidden = data.day.total === 0;
            }
            setTone(day, data.day);
        }
        const weekUnexcused = query('[data-week-unexcused]');
        setText(query('[data-week-total]'), data.week.total);
        setText(query('[data-week-excused]'), data.week.excused);
        setText(weekUnexcused, data.week.unexcused);
        setFlag(weekUnexcused, 'hasUnexcused', data.week.unexcused > 0);
        for (const [code, count] of Object.entries(data.codes)) {
            setText(query(`[data-summary-code="${code}"]`), count);
        }
        setText(query('[data-summary-total]'), data.week.total);
        setText(query('[data-summary-excused]'), data.week.excused);
        setText(query('[data-summary-unexcused]'), data.week.unexcused);
    }
    function showStatus(message, level) {
        const box = query('[data-attendance-status]');
        if (box === null) {
            return;
        }
        box.textContent = message;
        box.dataset.level = level;
        switchClasses(box, level === 'error' ? box.dataset.classError : box.dataset.classSuccess, [
            box.dataset.classError,
            box.dataset.classSuccess,
        ]);
        box.hidden = false;
        if (statusTimer !== undefined) {
            window.clearTimeout(statusTimer);
        }
        statusTimer = window.setTimeout(() => {
            box.hidden = true;
        }, STATUS_TIMEOUT);
    }
    /** Добавляет запись в начало истории изменений */
    function prependLog(log) {
        var _a, _b, _c, _d, _e;
        const body = query('[data-log-body]');
        if (log === null || body === null) {
            return;
        }
        const values = [log.time, log.actor, log.cadet, `${log.date} / ${(_a = log.lesson) !== null && _a !== void 0 ? _a : '—'} пара`, log.action_text.trim()];
        const base = (_b = body.dataset.cellClass) !== null && _b !== void 0 ? _b : '';
        const cellClasses = [base, base, base, (_c = body.dataset.cellClassDate) !== null && _c !== void 0 ? _c : base, (_d = body.dataset.cellClassLast) !== null && _d !== void 0 ? _d : base];
        const row = document.createElement('tr');
        values.forEach((value, index) => {
            var _a;
            const cell = document.createElement('td');
            cell.className = (_a = cellClasses[index]) !== null && _a !== void 0 ? _a : base;
            cell.textContent = value;
            row.appendChild(cell);
        });
        body.prepend(row);
        while (body.children.length > LOG_LIMIT) {
            (_e = body.lastElementChild) === null || _e === void 0 ? void 0 : _e.remove();
        }
        const table = query('[data-log-table]');
        const empty = query('[data-log-empty]');
        if (table !== null) {
            table.hidden = false;
        }
        if (empty !== null) {
            empty.hidden = true;
        }
    }
    function errorText(body, status) {
        if (status === 419) {
            return 'Сессия истекла. Обновите страницу.';
        }
        if (status === 403) {
            return 'Нет прав на изменение этой отметки.';
        }
        if (body !== null && typeof body === 'object') {
            const errors = body.errors;
            if (errors !== undefined) {
                for (const messages of Object.values(errors)) {
                    if (messages.length > 0) {
                        return messages[0];
                    }
                }
            }
            const message = body.message;
            if (typeof message === 'string' && message !== '') {
                return message;
            }
        }
        return 'Не удалось сохранить отметку.';
    }
    async function save(form, select) {
        var _a, _b;
        // Данные снимаем до блокировки: disabled-поля в FormData не попадают
        const payload = new FormData(form);
        const previous = (_a = select.dataset.previousValue) !== null && _a !== void 0 ? _a : select.value;
        select.disabled = true;
        form.dataset.saving = 'true';
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: payload,
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            const text = await response.text();
            let body = null;
            try {
                body = text === '' ? null : JSON.parse(text);
            }
            catch (_c) {
                body = null;
            }
            if (!response.ok) {
                throw new Error(errorText(body, response.status));
            }
            const data = body;
            select.dataset.previousValue = select.value;
            applyTotals(data);
            prependLog((_b = data.log) !== null && _b !== void 0 ? _b : null);
            showStatus(data.message, 'success');
        }
        catch (error) {
            select.value = previous;
            showStatus(error instanceof Error ? error.message : 'Не удалось сохранить отметку.', 'error');
        }
        finally {
            select.disabled = false;
            delete form.dataset.saving;
        }
    }
    /** Переключает поля формы экспорта: неделя или месяц */
    function initExportPeriod() {
        const period = query('select[data-export-period]');
        if (period === null) {
            return;
        }
        const week = query('[data-export-week]');
        const month = query('[data-export-month]');
        const sync = () => {
            const isMonth = period.value === 'month';
            if (week !== null) {
                week.hidden = isMonth;
            }
            if (month !== null) {
                month.hidden = !isMonth;
            }
        };
        period.addEventListener('change', sync);
        sync();
    }
    function init() {
        for (const select of Array.from(document.querySelectorAll('select[data-attendance-select]'))) {
            const form = select.form;
            if (form === null) {
                continue;
            }
            select.dataset.previousValue = select.value;
            select.removeAttribute('onchange');
            select.addEventListener('change', () => {
                void save(form, select);
            });
        }
        initExportPeriod();
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    }
    else {
        init();
    }
})();
