---
description: "Import clients, jobs, contacts and candidates from CSV files."
---

# Import data

You can bring clients, jobs, contacts and candidates from CSV files.

![Data import](/images/import.webp)

1. Open **Administration > Data import**.
2. Click **Download template** and choose the record type.
3. Fill the file. Do not change the first row.
4. Click **Upload file**.
5. Read the result. The page shows the number of added and skipped rows, and the reason for each skipped row.

## The correct order

Import in this order, because jobs and contacts look for the client by name:

1. Clients
2. Jobs
3. Contacts
4. Candidates

## Columns

| File | Columns |
|---|---|
| Clients | `name`, `website`, `location`, `address`, `description` |
| Jobs | `position_name`, `client`, `location`, `headcount`, `description` |
| Contacts | `full_name`, `client`, `email`, `phone`, `location` |
| Candidates | `full_name`, `email`, `phone`, `location`, `current_position`, `current_company`, `description` |

To add resumes, upload the files on the [candidate list](/use/candidates).
