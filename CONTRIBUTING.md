# Help the project

Thank you for your time. You can report a problem, correct the manual or change the program.

## Report a problem

Open an issue. Write what you did, what you expected and what you saw. Remove names, emails and passwords.

## Change the program

1. Follow [Install](docs/start/install.md) with `php artisan app:install --demo`.
2. Make a branch.
3. Make your change and add a test for it.
4. Run these commands:

```bash
vendor/bin/pint --dirty
php artisan test
```

5. Open a pull request. Write what changed and why.

Tests use a database in memory. They do not touch your records. One test needs a real AI model and does not run without it.

## Where things are

| Path | Content |
|---|---|
| `app/Filament/Resources`, `Pages`, `Widgets` | Screens |
| `app/Filament/Career`, `Guest`, `Interview`, `Vendor` | Public pages |
| `app/Services` | Business logic |
| `app/Support` | Settings, options and shared helpers |
| `app/Models` | Database models |
| `tests/Feature` | Tests |

## Rules

- **Keep accounts apart.** Use the account scope of the models. Filter each direct query by `account_id`.
- **Check permissions** on each new page and action.
- **Do not write "client" or "placement" in text that users see.** Use `Terminology::text('No :clients yet')`. A company sees "department" and "employee". A test fails if you forget this.
- **Use Filament components** for new screens.
- **Ask before you add a package.**
- **Do not commit secrets** or data of real people.

## If you change a table

Add a migration. Then make `database/sql/schema.sql` again from a database that has all migrations and no other data. A test checks that no migration is missing.

```bash
mysqldump --no-data --skip-comments --no-tablespaces --set-gtid-purged=OFF -u root -p open_ats | sed -E 's/ AUTO_INCREMENT=[0-9]+//' > database/sql/schema.sql
mysqldump --no-create-info --skip-comments --no-tablespaces --set-gtid-purged=OFF -u root -p open_ats migrations >> database/sql/schema.sql
```

## Change the manual

The manual is in `docs`. To see it on your computer:

```bash
cd docs
npm install
npm run dev
```

We write in simple technical English, like an aircraft manual (ASD-STE100):

- Write one instruction in one sentence.
- Use a maximum of 20 words in an instruction.
- Start with the verb: "Click **Save**."
- Use one word for one thing. The list is in `docs/help/words.md`.
