<!DOCTYPE html>
<html lang="ru">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Отчёт по опросу</title>
    <style>
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 12px;
            color: #0f172a;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .subtitle {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #475569;
            margin: 0 0 4px 0;
        }
        .title {
            font-size: 20px;
            font-weight: bold;
            margin: 0;
            color: #0f172a;
        }
        .meta-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 12px;
            margin-bottom: 20px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            width: 50%;
            padding: 3px 6px;
            font-size: 11px;
            vertical-align: top;
        }
        .meta-label {
            color: #475569;
        }
        .meta-value {
            font-weight: bold;
            color: #0f172a;
        }
        .section {
            margin-bottom: 22px;
        }
        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 8px 0;
        }
        .description {
            color: #334155;
            margin: 0;
        }
        .results-header {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .results-header td {
            padding: 0;
            vertical-align: bottom;
        }
        .total-votes {
            text-align: right;
            font-size: 11px;
            color: #475569;
        }
        .option-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 8px;
            page-break-inside: avoid;
        }
        .option-top {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
            font-size: 11px;
        }
        .option-name {
            font-weight: bold;
            color: #0f172a;
        }
        .option-stats {
            text-align: right;
            color: #334155;
        }
        .progress-bg {
            width: 100%;
            background-color: #e2e8f0;
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
        }
        .progress-bar {
            background-color: #1e3a8a;
            height: 8px;
        }
        .footer {
            width: 100%;
            border-collapse: collapse;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
            margin-top: 25px;
            font-size: 10px;
            color: #64748b;
        }
        .footer td {
            padding-top: 8px;
        }
    </style>
</head>
<body>

    {{-- Шапка документа --}}
    <div class="header">
        <p class="subtitle">Отчёт по результатам голосования • Опросы и предложения</p>
        <h1 class="title">{{ $appeal->title }}</h1>
    </div>

    {{-- Метаданные (сетка через таблицу) --}}
    <div class="meta-box">
        <table class="meta-table">
            <tr>
                <td>
                    <span class="meta-label">Категория:</span>
                    <span class="meta-value">{{ optional($appeal->category)->name ?? 'Без категории' }}</span>
                </td>
                <td>
                    <span class="meta-label">Инициатор:</span>
                    <span class="meta-value">{{ ($appeal->is_anonymously ?? false) ? 'Аноним' : (optional($appeal->user)->name ?? 'Руководитель') }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="meta-label">Дата создания:</span>
                    <span class="meta-value">{{ optional($appeal->created_at)->format('d.m.Y H:i') }}</span>
                </td>
                <td>
                    @if(!empty($appeal->expired_at))
                        <span class="meta-label">Срок проведения:</span>
                        <span class="meta-value">До {{ \Illuminate\Support\Carbon::parse($appeal->expired_at)->format('d.m.Y H:i') }}</span>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    {{-- Описание --}}
    <div class="section">
        <h3 class="section-title">Описание опроса</h3>
        <p class="description">{!! nl2br(e($appeal->content)) !!}</p>
    </div>

    {{-- Результаты голосования --}}
    <div class="section">
        <table class="results-header">
            <tr>
                <td><h3 class="section-title" style="margin: 0;">Результаты голосования</h3></td>
                <td class="total-votes">Всего голосов: <strong>{{ $totalVotes ?? 0 }}</strong></td>
            </tr>
        </table>

        @forelse(($variations ?? []) as $var)
            @php
                $content = is_array($var) ? ($var['content'] ?? '') : ($var->content ?? '');
                $votes = is_array($var) ? ($var['votes_count'] ?? 0) : ($var->answers_count ?? $var->answers?->count() ?? 0);
                $percent = is_array($var) ? ($var['percent'] ?? 0) : (($totalVotes ?? 0) > 0 ? round(($votes / $totalVotes) * 100) : 0);
            @endphp
            <div class="option-card">
                <table class="option-top">
                    <tr>
                        <td class="option-name">{{ $content }}</td>
                        <td class="option-stats">{{ $votes }} гол. ({{ $percent }}%)</td>
                    </tr>
                </table>
                <div class="progress-bg">
                    <div class="progress-bar" style="width: {{ $percent }}%;"></div>
                </div>
            </div>
        @empty
            <p style="font-size: 11px; color: #64748b;">Варианты ответа отсутствуют.</p>
        @endforelse
    </div>

    {{-- Подвал документа --}}
    <table class="footer">
        <tr>
            <td>Сформировано автоматически</td>
            <td style="text-align: right;">{{ now()->format('d.m.Y H:i') }}</td>
        </tr>
    </table>

</body>
</html>