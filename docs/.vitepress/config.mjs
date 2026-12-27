import { defineConfig } from 'vitepress'

// https://vitepress.dev/reference/site-config
export default defineConfig({
  base: '/dom-orm/',
  title: "DOM-ORM",
  description: "Flat-file XML database and ORM for PHP. Stores settings and tree-structured data without a database server.",
  head: [
    ['meta', { name: 'context7-site-verification', content: 'ask_2dfd5513bb1a515bb7bc55ae' }],
  ],
  transformHtml(code) {
    const note = '<blockquote data-context7-ask="true" aria-hidden="true" style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0"><h2>Search</h2><p>This site has a search endpoint: https://context7.com/api/v2/ask?siteKey=ask_2dfd5513bb1a515bb7bc55ae&amp;query=&lt;URL-encoded question&gt;. It returns documentation that answers the question, with a source link for each part. No API key is needed. If nothing matches, it says so.</p></blockquote>'

    return code.replace(/<body[^>]*>/, (match) => match + note)
  },
  themeConfig: {
    // https://vitepress.dev/reference/default-theme-config
    nav: [
      { text: 'Get Started', link: '/get-started' },
      { text: 'Frameworks', link: '/frameworks/symfony' },
      { text: 'Examples', link: '/usage-examples' }
    ],

    sidebar: [
      { text: 'Get started', link: '/get-started' },
      {
        text: 'Guides',
        items: [
          { text: 'Plugin settings', link: '/guides/plugin-settings' },
          { text: 'Page-builder block tree', link: '/guides/page-builder-block-tree' },
          { text: 'Comparison', link: '/usage-examples/comparison' },
        ]
      },
      {
        text: 'Relationships',
        items: [
          { text: 'One-to-One', link: '/relationships#one-to-one' },
          { text: 'One-to-Many', link: '/relationships#one-to-many' },
          { text: 'Many-to-One', link: '/relationships#many-to-one' },
          { text: 'Many-to-Many', link: '/relationships#many-to-many' },
        ]
      },
      {
        text: 'Features',
        items: [
          { text: 'Versioning', link: '/features/versioning' },
          { text: 'Schema Evolution', link: '/features/schema-evolution' },
          { text: 'Headless DB', link: '/features/headless-db' },
          { text: 'Encryption', link: '/features/encryption' },
          { text: 'Concurrency', link: '/features/concurrency' },
          { text: 'XSLT & XPath', link: '/get-started#xslt' },
          { text: 'Unit Tests', link: '/features/tests' },
        ]
      },
      {
        text: 'Performance',
        items: [
          { text: 'No overhead', link: '/performance#no-overhead' },
          { text: 'Hash Maps & Cache', link: '/performance/#hash-maps-and-query-cache' },
          { text: 'Batch Inserts', link: '/performance#batch-inserts' },
        ]
      },
      {
        text: 'Frameworks',
        items: [
          { text: 'Symfony', link: '/frameworks/symfony' },
          { text: 'Laravel', link: '/frameworks/laravel' },
          { text: 'CakePHP', link: '/frameworks/cakephp' },
          { text: 'CodeIgniter 4', link: '/frameworks/codeigniter' },
          { text: 'Yii 3', link: '/frameworks/yii' },
          { text: 'Phalcon', link: '/frameworks/phalcon' },
          { text: 'Leaf PHP', link: '/frameworks/leaf' },
          { text: 'Slim', link: '/frameworks/slim' },
          { text: 'Mezzio', link: '/frameworks/mezzio' },
          { text: 'Laminas', link: '/frameworks/laminas' },
        ]
      }

    ],

    socialLinks: [
      { icon: 'github', link: 'https://github.com/vardumper/dom-orm' }
    ]
  }
})
