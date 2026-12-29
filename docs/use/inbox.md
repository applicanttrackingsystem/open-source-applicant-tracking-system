---
description: "Read and send candidate email from your own mailbox."
---

# Inbox

The Inbox shows your email with candidates and contacts.

![The Inbox](/images/inbox.webp)

## Connect your mailbox

1. Click **My mailboxes**, then **Connect mailbox**.
2. Choose your provider: Gmail, Yahoo, iCloud, Zoho or another provider with IMAP.
3. Make an **app password** at your provider and enter it. Do not use your normal password.
4. Click **Check mail** to get new messages.

The app gets only the email of people who are in your database. All other email stays in your mailbox. The app does not change it.

Your team can see these messages on the page of the candidate.

::: info
Outlook and Microsoft 365 mailboxes do not work. Microsoft does not permit app passwords for them.
:::

## Send email

1. Click **Compose**.
2. Choose the receiver and a template if you want one.
3. Write the message and send it.

If you have no mailbox, the app uses the [mail server](/admin/email) of your workspace. If there is no mail server, the message stays in **Drafts**.

## Use templates

Click **Manage templates**. You can put names into a template, for example <code v-pre>{{candidate.full_name}}</code>. The app fills them when you send.

## Send to many candidates

Select people in the candidate list and choose **Send email**. The app does not send to people who refused email.
