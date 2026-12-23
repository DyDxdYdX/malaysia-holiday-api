@php
    use App\Support\MalaysiaStates;

    $baseUrl ??= url('/api/v1');
    $schoolGroups = MalaysiaStates::schoolGroups();
    $stateCodes ??= collect(MalaysiaStates::options())
        ->map(fn (string $name, string $code) => [
            'code' => $code,
            'name' => $name,
            'group' => in_array($code, $schoolGroups['A'], true) ? 'A' : 'B',
        ])
        ->values()
        ->all();
@endphp
# Malaysia Holiday API Documentation (v1)

Public Malaysia public holiday and Ministry of Education (KPM) school holiday data by year, state, and date. All endpoints return JSON and only expose published records.

- **Base URL:** `{!! $baseUrl !!}`
- **Authentication:** None (no API key, account, or bearer token required)
- **Response Format:** `application/json`
- **Rate Limit:** 300 requests per minute per client IP (`Retry-After` header on `429`)
- **Coverage:** All 13 Malaysian states, 3 federal territories, and KPM Group A & B academic calendars

## Quick Start

### cURL

```bash
curl "{!! $baseUrl !!}/holidays?year=2026&state=SBH"
```

### JavaScript

```javascript
const response = await fetch('{!! $baseUrl !!}/holidays?year=2026&state=SBH');
const payload = await response.json();
console.log(payload.data);
```

### Python

```python
import requests

res = requests.get('{!! $baseUrl !!}/holidays', params={'year': 2026, 'state': 'SBH'})
res.raise_for_status()
print(res.json()['data'])
```

## Endpoints

### GET /api/v1/states

Returns every supported Malaysia state and federal territory code.

**Request**

```bash
curl "{!! $baseUrl !!}/states"
```

**Response (200 OK)**

```json
{
  "data": [
    { "code": "JHR", "name": "Johor" },
    { "code": "SBH", "name": "Sabah" },
    { "code": "KUL", "name": "Wilayah Persekutuan Kuala Lumpur" }
  ]
}
```

### GET /api/v1/holidays

Returns published public holidays for a required year, with optional state and source metadata filters.

| Parameter | Required | Allowed values | Description |
| --- | --- | --- | --- |
| `year` | Yes | `2000..2100` | Holiday year. |
| `state` | No | State code or `FED` | Filters records to one state or federal territory. |
| `include_source` | No | `true`, `false`, `1`, `0` | Includes official source metadata when truthy. |

**Request**

```bash
curl "{!! $baseUrl !!}/holidays?year=2026&state=SBH&include_source=1"
```

**Response (200 OK, with `state` filter)**

```json
{
  "data": [
    {
      "name": "Pesta Kaamatan",
      "date": "2026-05-30",
      "day_name": "Saturday",
      "is_subject_to_change": false,
      "source": {
        "source_name": "JPM HKA 2026",
        "source_type": "federal_pdf",
        "source_url": "https://example.gov.my/hka2026.pdf",
        "year": 2026,
        "uploaded_at": "2026-05-19T08:00:00+08:00"
      }
    }
  ],
  "meta": {
    "year": 2026,
    "count": 1,
    "state": "SBH"
  }
}
```

> Note: Without the `state` filter, each item also includes a `state_codes` array.

### GET /api/v1/holidays/check

Checks whether a specific date is a published public holiday, optionally scoped to a state.

| Parameter | Required | Allowed values | Description |
| --- | --- | --- | --- |
| `date` | Yes | `YYYY-MM-DD` | Date to check. |
| `state` | No | State code or `FED` | Limits the check to one state or federal territory. |

**Request**

```bash
curl "{!! $baseUrl !!}/holidays/check?date=2026-05-30&state=SBH"
```

**Response (200 OK)**

```json
{
  "date": "2026-05-30",
  "state_code": "SBH",
  "is_holiday": true,
  "holidays": [
    {
      "name": "Pesta Kaamatan",
      "state_codes": ["SBH"],
      "is_subject_to_change": false
    }
  ]
}
```

### GET /api/v1/school-holidays

Returns published school term breaks and extra festival days from the Ministry of Education (KPM) academic calendar. Served separately from public holidays.

| Parameter | Required | Allowed values | Description |
| --- | --- | --- | --- |
| `year` | Yes | `2000..2100` | KPM academic year. |
| `state` | No | State code | Filters records to one state or federal territory. |
| `group` | No | `A`, `B` | KPM group. Group A is Kedah, Kelantan, and Terengganu; Group B is all other states. |
| `type` | No | `term_break`, `festival` | Term breaks or extra festival days granted by KPM. |

**Request**

```bash
curl "{!! $baseUrl !!}/school-holidays?year=2027&state=KDH&type=term_break"
```

**Response (200 OK)**

```json
{
  "data": [
    {
      "name": "Cuti Penggal 1",
      "type": "term_break",
      "group": "A",
      "start_date": "2027-03-05",
      "end_date": "2027-03-13",
      "duration_days": 9,
      "state_codes": ["KDH", "KTN", "TRG"],
      "source_url": "https://example.gov.my/kalendar-akademik-2027.pdf"
    }
  ],
  "meta": {
    "year": 2027,
    "count": 1,
    "state": "KDH",
    "type": "term_break"
  }
}
```

> Note: `end_date` is inclusive.

### GET /api/v1/school-holidays/check

Checks whether a date falls inside a published school holiday, optionally scoped to a state. Ordinary weekends and public holidays are not counted.

| Parameter | Required | Allowed values | Description |
| --- | --- | --- | --- |
| `date` | Yes | `YYYY-MM-DD` | Date to check. |
| `state` | No | State code | Limits the check to one state or federal territory. |

**Request**

```bash
curl "{!! $baseUrl !!}/school-holidays/check?date=2027-03-08&state=SGR"
```

**Response (200 OK)**

```json
{
  "date": "2027-03-08",
  "state_code": "SGR",
  "is_school_holiday": true,
  "school_holidays": [
    {
      "name": "Cuti Penggal 1",
      "type": "term_break",
      "group": "B",
      "start_date": "2027-03-06",
      "end_date": "2027-03-14",
      "duration_days": 9,
      "state_codes": ["JHR", "MLK", "NSN", "PHG", "PRK", "PLS", "PNG", "SBH", "SWK", "SGR", "KUL", "LBN", "PJY"],
      "source_url": "https://example.gov.my/kalendar-akademik-2027.pdf"
    }
  ]
}
```

## Supported Regions & KPM Groups

Use these codes in the `state` query parameter. Public holiday endpoints also accept `FED` for federal-only queries. KPM Group A states share Friday-Saturday weekends; Group B states share Saturday-Sunday weekends.

| Code | State / Federal Territory | KPM Group |
| --- | --- | --- |
@foreach ($stateCodes as $state)
| `{!! $state['code'] !!}` | {!! $state['name'] !!} | Group {!! $state['group'] !!} |
@endforeach

## Rate Limiting

All public v1 endpoints are rate limited to **300 requests per minute per client IP**. When exceeded, the API responds with HTTP `429 Too Many Requests`, a `Retry-After` header, and the standard JSON error envelope:

```json
{
  "error": {
    "code": "TOO_MANY_REQUESTS",
    "message": "Too many requests.",
    "details": null
  }
}
```

## Error Responses

Validation, rate-limit, and routing errors all use the same predictable JSON envelope:

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "The given data was invalid.",
    "details": {
      "year": ["The year field is required."]
    }
  },
  "errors": {
    "year": ["The year field is required."]
  }
}
```

| Code | HTTP | Meaning |
| --- | --- | --- |
| `VALIDATION_ERROR` | 422 | Request parameters failed validation. |
| `NOT_FOUND` | 404 | Endpoint or resource was not found. |
| `METHOD_NOT_ALLOWED` | 405 | HTTP method is not supported for the endpoint. |
| `TOO_MANY_REQUESTS` | 429 | Client IP exceeded 300 requests per minute. Check `Retry-After`. |
| `SERVER_ERROR` | 500 | An unexpected server error occurred. |
