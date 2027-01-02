---
description: "Add users and set roles and permissions."
---

# Users and roles

## Add a user

1. Open **Administration > Users**.
2. Click **Create User**.
3. Enter the name, email and a first password.
4. Choose a role.
5. Click **Create**. Tell the person the address and the password in a safe way.

![Add a user](/images/create-user.webp)

Ask the person to change the password in their profile.

## Roles

| Role | Can do |
|---|---|
| Admin | Everything, and all of Administration |
| Manager | See, make, change, delete, import and export every record and module. See reports. No Administration |
| Consultant | Work jobs and candidates: see, make, change and export them, source, interview and score. Cannot make clients or delete |
| Recruiter | See, make, change and export records. Cannot delete, transfer owners or archive clients. No reports |
| Account Manager | Own the clients and the commercial side: clients, contacts, jobs, vendors, referrals, placements and requisitions |
| Hiring Manager | Review and move candidates on their jobs. Score and request interviews. No client access, no deletion |
| Coordinator | Schedule interviews and move candidates. No client, deletion or publishing rights |
| Viewer | See records and reports. Cannot change anything |

![The roles](/images/roles.webp)

To make your own role, open **Administration > Roles** and click **Create Role**. Pick **Start from an existing role** to copy its permissions as a starting point, then choose each permission.

Permissions are grouped by module (candidates, jobs, clients, contacts, matches, activities, folders, email templates, reports, placements, job requisitions, referrals, vendors, sourcing, inbox, scorecards and interviews) and by action. Jobs and clients also have fine-grained actions: **publish** a job, **transfer** a job or client owner, and **archive** a client — so you can let someone edit a job without letting them publish it, for example.

## Stop access

Edit the user and turn off **Active**. The person cannot sign in anymore. Their records stay.

## Groups

A group is a team of users. Make groups in **Administration > Groups**.
