# Schedule JSON API

A JSON API for the schedule module is available at `/api/v1`. It reuses the existing Laravel user accounts and role rules.

## Authentication and request headers

These endpoints use the **same-site web session**, not bearer tokens. Sign in through the existing site first and send the session cookie with API requests. For requests that change data (`POST`, `PUT`, `PATCH`, `DELETE`), also send the Laravel CSRF token, for example in `X-CSRF-TOKEN`.

Send `Accept: application/json` on every request. Send `Content-Type: application/json` for JSON request bodies. File import uses `multipart/form-data`.

This version is intended for the current site/browser. A mobile or third-party client that cannot use the site session would need token authentication as a separate extension.

## Read schedule

`GET /api/v1/schedule`

Query parameters:

- `view`: `today`, `week`, `two-weeks`, or `day`. Defaults to `two-weeks` for curators and `today` for other roles. A role can only request the views allowed to it.
- `date`: `YYYY-MM-DD`; used as the selected day or as the anchor for a week/two-week view. `today` always means the current date.
- `group_id`: optional. The user must already have access to that group.

Example:

```http
GET /api/v1/schedule?view=day&date=2026-12-15
Accept: application/json
```

Success response:

```json
{
  "data": [
    {
      "id": 17,
      "date": "2026-12-15",
      "pair_number": 1,
      "subgroup": 0,
      "group": {"id": 3, "name": "ИС-31"},
      "subject": {"id": 5, "name": "Базы данных"},
      "teacher": {"id": 2, "full_name": "Иванова Е.П.", "default_room_id": null},
      "room": {"id": 4, "number": "215"},
      "is_permanent_room": false,
      "teacher_has_no_default_room": true,
      "source": "manual"
    }
  ],
  "meta": {
    "view": "day",
    "anchor_date": "2026-12-15",
    "from": "2026-12-15",
    "to": "2026-12-15",
    "group_id": null
  }
}
```

The API applies the same group and view restrictions as the schedule website.

## Management endpoints

All endpoints in this section require the `study_office` or `admin` role.

| Method | Path | Purpose |
| --- | --- | --- |
| `GET` | `/api/v1/schedule/directory` | Get groups, subjects, teachers, and rooms for forms |
| `GET` | `/api/v1/schedule/lessons?date=YYYY-MM-DD` | List lessons for the editor; supports `group_id` and `only_unassigned=1` |
| `POST` | `/api/v1/schedule/lessons` | Create a lesson |
| `GET` | `/api/v1/schedule/lessons/{id}` | Get one lesson for the management editor |
| `PUT` / `PATCH` | `/api/v1/schedule/lessons/{id}` | Update a lesson |
| `DELETE` | `/api/v1/schedule/lessons/{id}` | Delete a lesson; returns `204 No Content` |
| `POST` | `/api/v1/schedule/rooms/assign` | Assign rooms to multiple lessons |
| `POST` | `/api/v1/schedule/import` | Import a CSV/XLSX schedule |

Create/update lesson JSON uses the existing form fields: `group_id`, `date`, `pair_number`, `subject_id`; optional fields are `subgroup`, `teacher_id`, and `room_id`.

Room assignment body:

```json
{
  "rooms": {
    "17": 4,
    "18": null
  }
}
```

Import uses multipart fields `file`, `replace` (default `true`), and `create_missing_groups` (default `false`). A successful import returns `200`; a file/business validation failure returns `422` with the import summary and errors.

## Errors

- `401` — no valid site session.
- `403` — the user's role or group access does not permit the operation.
- `419` — missing/invalid CSRF token on a write request.
- `422` — invalid fields or a schedule conflict. Validation details are in `errors`.
- `404` — lesson does not exist.
