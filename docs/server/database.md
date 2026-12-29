---
description: "The MySQL database and SQL files of Open ATS."
---

# Database and SQL files

Your records are in your own MySQL server. The installer makes the database and all tables. Usually you do not need the SQL files.

## Which database the app uses

These lines in the file `.env` decide it:

```ini
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=open_ats
DB_USERNAME=root
DB_PASSWORD=
```

The values here are the standard values. MySQL from Homebrew has the user `root` without a password. On a server, make a separate user with a strong password.

## The SQL files

If you cannot run commands on your server, use the files in the folder `database/sql`:

| File | Content |
|---|---|
| `schema.sql` | All 82 tables, without records |
| `demo.sql` | The records of the [sample agency](/start/sample). Its password is public. Do not use it on a public server |

## Import the files

1. Make an empty MySQL 8 database.
2. Import `schema.sql`, with phpMyAdmin or with this command:

```bash
mysql -u root -p open_ats < database/sql/schema.sql
```

3. For the sample records, import `demo.sql` in the same way. The dates in this file do not change, so the sample activities are in the past.

After `schema.sql` you still need a first user. Run `php artisan app:install`.

## How the tables work

| Table | Content |
|---|---|
| `accounts` | The workspace. Each main table has an `account_id` |
| `users`, `roles`, `permissions` | People who can sign in, and what they can do |
| `organizations` | Clients or departments |
| `jobs` | Jobs |
| `candidates` | Candidates. Details are in `candidate_experiences`, `candidate_educations` and `candidate_skills` |
| `matches` | One candidate on one job, with its stage |
| `match_stage_history` | Each move from stage to stage |
| `contacts` | Contacts and guests |
| `activities`, `notes`, `attachments` | They belong to any record through `entity_type` and `entity_id` |
| `history_log`, `audit_logs` | Who did what |

Foreign keys protect the relations between tables. The columns with `entity_id` have an index but no foreign key, because one column points to different tables.

## Speed

We tested the main lists with 100,000 candidates and 100,000 matches on one computer. The database found one page of each list in less than 1 millisecond. A search for a part of a name took about 0.1 second.
