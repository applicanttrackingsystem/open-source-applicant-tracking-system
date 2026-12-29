---
description: "Candidate privacy, personal data and activity logs."
---

# Privacy and logs

Candidate data is personal data. The law in your country can give people the right to see, correct and delete it.

## Consent

Each candidate has two consent fields: data consent and email consent. **Administration > GDPR tracking** lists the candidates and their data consent.

## Who did what

![Logs](/images/logs.webp)

- **Administration > Logs** shows changes to records.
- **Administration > Security log** shows changes to users, roles and settings.

## Archived data

**Administration > Archived data** shows records that users archived. You can put them back.

## What leaves your server

Open ATS sends nothing to its makers. Data goes to another company only when you use one of these functions:

| Function | What goes out | To |
|---|---|---|
| AI provider on the internet | The question and the attached records | The provider that you chose |
| Voice to text on the internet | The recording | The service that you chose |
| SMS | The phone number and the text | Twilio |
| Find email | The name and the company | Hunter |
| Web search | Your search words | The site that you open |
| Webhooks | The record that changed | The address that you entered |
