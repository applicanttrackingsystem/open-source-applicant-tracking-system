import { defineConfig } from 'vitepress'

const repo = 'https://github.com/applicanttrackingsystem/open-source-applicant-tracking-system'
const page = (text: string, link: string) => ({ text, link })

export default defineConfig({
  title: 'Open ATS',
  description: 'A free applicant tracking system. Install it on your own server.',
  lang: 'en',
  // A custom domain or a root site needs DOCS_BASE=/
  base: process.env.DOCS_BASE ?? '/open-source-applicant-tracking-system/',
  cleanUrls: true,
  lastUpdated: true,
  head: [['link', { rel: 'icon', type: 'image/svg+xml', href: `${process.env.DOCS_BASE ?? '/open-source-applicant-tracking-system/'}favicon.svg` }]],
  themeConfig: {
    search: { provider: 'local' },
    socialLinks: [{ icon: 'github', link: repo }],
    editLink: { pattern: `${repo}/edit/main/docs/:path`, text: 'Correct this page' },
    footer: { message: 'MIT License' },
    nav: [
      page('Install', '/start/install'),
      page('Use', '/use/daily-work'),
      page('Administration', '/admin/users'),
      page('Server', '/server/go-live'),
      page('Help', '/help/problems'),
    ],
    sidebar: [
      { text: 'Start', items: [page('What Open ATS does', '/start/what-it-does'), page('Install', '/start/install'), page('Sign in for the first time', '/start/sign-in'), page('Try the sample agency', '/start/sample')] },
      {
        text: 'Use',
        items: [
          page('Daily work, start to finish', '/use/daily-work'), page('Home', '/use/home'), page('Clients or departments', '/use/clients'), page('Jobs', '/use/jobs'),
          page('Candidates', '/use/candidates'), page('Search', '/use/search'), page('Pipeline and matches', '/use/pipeline'), page('Placements or employees', '/use/placements'),
          page('Contacts and guests', '/use/contacts'), page('Activities', '/use/activities'), page('Inbox', '/use/inbox'), page('Interviews and scorecards', '/use/interviews'),
          page('Job requisitions', '/use/requisitions'), page('Sourcing Hub', '/use/sourcing'), page('Reports', '/use/reports'), page('Copilot', '/use/copilot'),
        ],
      },
      {
        text: 'Administration',
        items: [
          page('Users and roles', '/admin/users'), page('Career page and job boards', '/admin/career-page'), page('Customize the workspace', '/admin/customize'), page('Import data', '/admin/import'),
          page('Email', '/admin/email'), page('AI', '/admin/ai'), page('Outside services', '/admin/services'), page('Automations', '/admin/automations'), page('Features', '/admin/features'),
          page('Privacy and logs', '/admin/privacy'),
        ],
      },
      { text: 'Server', items: [page('Go live', '/server/go-live'), page('Update and back up', '/server/maintain'), page('Database and SQL files', '/server/database'), page('API and webhooks', '/server/api')] },
      { text: 'Help', items: [page('Fix a problem', '/help/problems'), page('Limits', '/help/limits'), page('Words we use', '/help/words')] },
    ],
  },
})
