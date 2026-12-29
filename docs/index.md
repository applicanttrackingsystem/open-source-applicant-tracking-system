---
layout: home
hero:
  name: Open ATS
  text: Hire people. Keep your data.
  tagline: A free applicant tracking system for companies and recruitment agencies. You install it on your own server.
  actions:
    - { theme: brand, text: Install in 5 steps, link: /start/install }
    - { theme: alt, text: See what it does, link: /start/what-it-does }
features:
  - { title: Jobs and pipeline, details: 'See each candidate and stage in a list or on a board.', link: /use/pipeline }
  - { title: Candidates, details: 'Upload resumes, find duplicates, sort people into folders and search all of them.', link: /use/candidates }
  - { title: Career page, details: 'Show your open jobs on a public page. Applications go directly to the job.', link: /admin/career-page }
  - { title: Company or agency, details: 'Work with departments and employees, or with clients and placements. The words change with your choice.', link: /start/sign-in }
  - { title: Reports, details: 'See your funnel, your sources and the time to hire. Download each report as a file.', link: /use/reports }
  - { title: AI if you want it, details: 'Connect Claude, ChatGPT, Gemini or a model on your own computer. All other parts work without AI.', link: /admin/ai }
---

<div class="shot">

![Home: key numbers, the hiring funnel, your team and your next activities](/images/home.webp)

</div>

<div class="shot">

## Every job in one list

![The list of jobs with client, stage, salary and owner](/images/jobs.webp)

</div>

<div class="shot">

## Every detail of a candidate on one page

![The page of one candidate](/images/candidate.webp)

</div>

<div class="shot">

## Ready in four commands

```bash
git clone https://github.com/applicanttrackingsystem/open-source-applicant-tracking-system.git open-ats
cd open-ats && composer install && composer setup
php artisan app:install --demo
composer start
```

Then open `http://127.0.0.1:8000/login`. The sample email is `demo@openats.test` and the password is `password`. [All steps](/start/install)

</div>
