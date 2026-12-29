import { defineConfig } from 'vitepress'

const repo = 'https://github.com/applicanttrackingsystem/open-source-applicant-tracking-system'
const base = process.env.DOCS_BASE ?? '/open-source-applicant-tracking-system/'
const site = `https://applicanttrackingsystem.github.io${base}`
const summary = 'Open ATS is a free, open source applicant tracking system (ATS) and recruitment software that you host on your own server.'
const page = (text: string, link: string) => ({ text, link })

export default defineConfig({
  title: 'Open ATS',
  titleTemplate: ':title | Open ATS, open source applicant tracking system',
  description: summary,
  lang: 'en',
  // A custom domain or a root site needs DOCS_BASE=/
  base,
  cleanUrls: true,
  lastUpdated: true,
  sitemap: { hostname: site },
  head: [
    ['link', { rel: 'icon', type: 'image/svg+xml', href: `${base}favicon.svg` }],
    ['meta', { name: 'keywords', content: 'open source applicant tracking system, open source ATS, free ATS, self-hosted ATS, recruitment software, hiring software, Laravel ATS' }],
    ['meta', { property: 'og:type', content: 'website' }],
    ['meta', { property: 'og:site_name', content: 'Open ATS' }],
    ['meta', { property: 'og:image', content: `${site}images/home.webp` }],
    ['meta', { name: 'twitter:card', content: 'summary_large_image' }],
  ],
  transformPageData(data) {
    const url = site + data.relativePath.replace(/(^|\/)index\.md$/, '$1').replace(/\.md$/, '')
    const title = data.frontmatter.layout === 'home' ? 'Open ATS, open source applicant tracking system' : `${data.title} | Open ATS`
    data.frontmatter.head ??= []
    data.frontmatter.head.push(
      ['link', { rel: 'canonical', href: url }],
      ['meta', { property: 'og:url', content: url }],
      ['meta', { property: 'og:title', content: title }],
      ['meta', { property: 'og:description', content: data.description || summary }],
    )
    if (data.relativePath === 'index.md') {
      data.frontmatter.head.push(['script', { type: 'application/ld+json' }, JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'SoftwareApplication',
        name: 'Open ATS',
        description: summary,
        url: site,
        applicationCategory: 'BusinessApplication',
        operatingSystem: 'Linux, macOS, Windows',
        license: `${repo}/blob/main/LICENSE`,
        offers: { '@type': 'Offer', price: 0, priceCurrency: 'USD' },
      })])
    }
  },
  themeConfig: {
    search: { provider: 'local' },
    socialLinks: [{ icon: 'github', link: repo }],
    editLink: { pattern: `${repo}/edit/main/docs/:path`, text: 'Correct this page' },
    footer: { message: 'MIT License' },
    nav: [
      page('Install', '/start/install'),
      page('How it works', '/start/how-it-works'),
      page('Use', '/use/daily-work'),
      page('Administration', '/admin/users'),
      page('Server', '/server/go-live'),
      page('Help', '/help/problems'),
    ],
    sidebar: [
      { text: 'Start', items: [page('What Open ATS does', '/start/what-it-does'), page('How it works', '/start/how-it-works'), page('Install', '/start/install'), page('Sign in for the first time', '/start/sign-in'), page('Try the sample agency', '/start/sample')] },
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
