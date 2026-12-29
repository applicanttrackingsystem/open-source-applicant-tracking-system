---
description: "The Open ATS API and webhooks."
---

# API and webhooks

The API lets other software read and add records.

## Turn on the API

1. Turn on **Open API** in **Administration > Features**.
2. Open **Administration > Open API** and make a key.
3. Copy the key immediately. The app shows it only one time.

A key has the same permissions as the user who made it. It can add records only if you turn on that option.

## Send a request

```bash
curl -H "Authorization: Bearer YOUR_KEY" \
  "https://jobs.example.com/api/v1/candidates?search=laravel"
```

| Request | Result |
|---|---|
| `GET /api/v1/candidates` | List of candidates |
| `GET /api/v1/jobs` | List of jobs |
| `GET /api/v1/clients` | List of clients or departments |
| `GET /api/v1/matches` | List of matches. Add `job_id` for one job |
| `GET /api/v1/candidates/12` | One record. This works for all four types |
| `POST /api/v1/candidates` | Adds a candidate. `full_name` is required |
| `POST /api/v1/matches` | Puts a candidate on a job. Send `candidate_id` and `job_id` |

Lists accept `search`, `page` and `per_page` (maximum 100). The limit is 120 requests each minute.

Example that adds a candidate:

```bash
curl -X POST "https://jobs.example.com/api/v1/candidates" \
  -H "Authorization: Bearer YOUR_KEY" \
  -H "Accept: application/json" \
  -d "full_name=Jane Doe" -d "email=jane@example.com"
```

## Webhooks

A webhook sends a message to your address when something occurs. Make one in **Administration > Webhooks**. The address must start with `https://` and must be public.

| Event | When |
|---|---|
| `candidate.created` | A candidate is created |
| `job.created` | A job is created |
| `job.status_changed` | The status of a job changes |
| `match.created` | A candidate is added to a job |
| `match.stage_changed` | A candidate changes stage |
| `match.dropped` | A candidate is dropped |

The header `X-OpenATS-Signature` has `sha256=` and an HMAC of the message body, made with the secret of the webhook. Calculate the same value and compare it. If it is different, do not trust the message.

## AI assistants (MCP)

An AI assistant that supports MCP can read your records at `/api/mcp`. It cannot change them. Read **Settings > AI assistants** for the steps.
