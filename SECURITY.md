# Security

## Report a security problem

Do not open a public issue. On GitHub, open the **Security** tab and click **Report a vulnerability**. Only the maintainers can read your report.

Write the steps that show the problem, and what an attacker can do with it.

## Supported version

We correct security problems in the newest version only.

## How Open ATS protects data

- Passwords are hashed. Keys and mailbox passwords are encrypted with `APP_KEY`.
- Resumes, attachments and candidate photos are private. The app makes a link that stops after a short time.
- Each account sees only its own records. Roles control each action.
- Users can turn on two-factor authentication.
- Other websites cannot show the app in a frame.
- The app does not send names or files to other companies, unless you connect an outside service.

## What you must do

- Set `APP_ENV=production` and `APP_DEBUG=false` on a server.
- Use HTTPS.
- Point the web server to the folder `public` only.
- Use a strong password for the database.
- Never load the sample records on a public server. Their password is public.
- Install updates. Run `composer audit` and `npm audit` to find old packages.
- Check what your law says about candidate data.

## Known limits

- The public forms use a small sum and a limit on requests. This stops simple robots only.
- Guest, interview and vendor pages open with a private link. Each person who has the link can open the page.
- Logos and photos of clients and users are public files.
