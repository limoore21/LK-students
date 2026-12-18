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

    type Totals = { total: number; excused: number; unexcused: number };

    type LogEntry = {
        time: string;
        actor: string;
        cadet: string;
        date: string;
        lesson: number | null;
        action_text: string;
    };

    type AttendanceResponse = {
        message: string;
        cadet: Totals & { id: number };
        day: Totals & { date: string };
        week: Totals;
        codes: Record<string, number>;
        log: LogEntry | null;
    };

    type ErrorBody = {
        message?: string;
        errors?: Record<string, string[]>;
    };

    /** Сколько последних записей показывает история изменений */
    const LOG_LIMIT = 30;

    /** Через сколько миллисекунд скрывать сообщение о сохранении */
    const STATUS_TIMEOUT = 4000;

    let statusTimer: number | undefined;

    function query<T extends Element>(selector: string): T | null {
        return document.querySelector<T>(selector);
    }

    function setText(element: Element | null, value: number | string): void {
        if (element !== null) {
            element.textContent = String(value);
        }
    }

    function classesOf(list: string | undefined): string[] {
        return (list ?? '').split(/\s+/).filter((name) => name !== '');
    }

    /** Снимает классы всех состояний и ставит классы выбранного состояния */
    function switchClasses(element: HTMLElement, add: string | undefined, remove: Array<string | undefined>): void {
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
    function setFlag(element: HTMLElement | null, attribute: string, value: boolean): void {
        if (element === null) {
            return;
        }

        element.dataset[attribute] = value ? 'true' : 'false';

        const on = element.dataset.classTrue;
        const off = element.dataset.classFalse;

        switchClasses(element, value ? on : off, [on, off]);
    }

    /** Тон ячейки дня: неуважительные важнее уважительных, пустой день — нейтральный */
    function setTone(cell: HTMLElement, totals: Totals): void {
        const tone = totals.unexcused > 0 ? 'unexcused' : totals.excused > 0 ? 'excused' : 'empty';

        cell.dataset.hasUnexcused = totals.unexcused > 0 ? 'true' : 'false';
        cell.dataset.hasExcused = totals.excused > 0 ? 'true' : 'false';

        const variants: Record<string, string | undefined> = {
            unexcused: cell.dataset.classUnexcused,
            excused: cell.dataset.classExcused,
            empty: cell.dataset.classEmpty,
        };

        switchClasses(cell, variants[tone], Object.values(variants));
    }

    function applyTotals(data: AttendanceResponse): void {
        const cadetId = String(data.cadet.id);
        const hasUnexcused = data.cadet.unexcused > 0;

        setText(query(`[data-cadet-total="${cadetId}"]`), data.cadet.total);
        setText(query(`[data-cadet-excused="${cadetId}"]`), data.cadet.excused);

        const cadetUnexcused = query<HTMLElement>(`[data-cadet-unexcused="${cadetId}"]`);
        setText(cadetUnexcused, data.cadet.unexcused);
        setFlag(cadetUnexcused, 'hasUnexcused', hasUnexcused);
        setFlag(query<HTMLElement>(`[data-cadet-name="${cadetId}"]`), 'hasUnexcused', hasUnexcused);

        const day = query<HTMLElement>(`[data-day="${data.day.date}"]`);

        if (day !== null) {
            setText(day.querySelector('[data-day-total]'), data.day.total);

            const details = day.querySelector<HTMLElement>('[data-day-details]');

            if (details !== null) {
                details.textContent = `уваж. ${data.day.excused}, неуваж. ${data.day.unexcused}`;
                details.hidden = data.day.total === 0;
            }

            setTone(day, data.day);
        }

        const weekUnexcused = query<HTMLElement>('[data-week-unexcused]');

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

    function showStatus(message: string, level: 'success' | 'error'): void {
        const box = query<HTMLElement>('[data-attendance-status]');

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
    function prependLog(log: LogEntry | null): void {
        const body = query<HTMLElement>('[data-log-body]');

        if (log === null || body === null) {
            return;
        }

        const values = [log.time, log.actor, log.cadet, `${log.date} / ${log.lesson ?? '—'} пара`, log.action_text.trim()];
        const base = body.dataset.cellClass ?? '';
        const cellClasses = [base, base, base, body.dataset.cellClassDate ?? base, body.dataset.cellClassLast ?? base];
        const row = document.createElement('tr');

        values.forEach((value, index) => {
            const cell = document.createElement('td');
            cell.className = cellClasses[index] ?? base;
            cell.textContent = value;
            row.appendChild(cell);
        });

        body.prepend(row);

        while (body.children.length > LOG_LIMIT) {
            body.lastElementChild?.remove();
        }

        const table = query<HTMLElement>('[data-log-table]');
        const empty = query<HTMLElement>('[data-log-empty]');

        if (table !== null) {
            table.hidden = false;
        }

        if (empty !== null) {
            empty.hidden = true;
        }
    }

    function errorText(body: unknown, status: number): string {
        if (status === 419) {
            return 'Сессия истекла. Обновите страницу.';
        }

        if (status === 403) {
            return 'Нет прав на изменение этой отметки.';
        }

        if (body !== null && typeof body === 'object') {
            const errors = (body as ErrorBody).errors;

            if (errors !== undefined) {
                for (const messages of Object.values(errors)) {
                    if (messages.length > 0) {
                        return messages[0];
                    }
                }
            }

            const message = (body as ErrorBody).message;

            if (typeof message === 'string' && message !== '') {
                return message;
            }
        }

        return 'Не удалось сохранить отметку.';
    }

    async function save(form: HTMLFormElement, select: HTMLSelectElement): Promise<void> {
        // Данные снимаем до блокировки: disabled-поля в FormData не попадают
        const payload = new FormData(form);
        const previous = select.dataset.previousValue ?? select.value;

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
            let body: unknown = null;

            try {
                body = text === '' ? null : JSON.parse(text);
            } catch {
                body = null;
            }

            if (!response.ok) {
                throw new Error(errorText(body, response.status));
            }

            const data = body as AttendanceResponse;

            select.dataset.previousValue = select.value;
            applyTotals(data);
            prependLog(data.log ?? null);
            showStatus(data.message, 'success');
        } catch (error) {
            select.value = previous;
            showStatus(error instanceof Error ? error.message : 'Не удалось сохранить отметку.', 'error');
        } finally {
            select.disabled = false;
            delete form.dataset.saving;
        }
    }

    /** Переключает поля формы экспорта: неделя или месяц */
    function initExportPeriod(): void {
        const period = query<HTMLSelectElement>('select[data-export-period]');

        if (period === null) {
            return;
        }

        const week = query<HTMLElement>('[data-export-week]');
        const month = query<HTMLElement>('[data-export-month]');

        const sync = (): void => {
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

    function init(): void {
        for (const select of Array.from(document.querySelectorAll<HTMLSelectElement>('select[data-attendance-select]'))) {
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
    } else {
        init();
    }
})();
