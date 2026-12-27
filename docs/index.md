---
# https://vitepress.dev/reference/default-theme-home-page
layout: home

hero:
  name: "DOM-ORM"
  text: "XML-based Object Relational Mapping"
  tagline: '<a href="https://packagist.org/packages/vardumper/dom-orm" rel="nofollow"><img src="https://poser.pugx.org/vardumper/dom-orm/v/stable" alt="Latest Stable Version" style="display:inline;" /></a>&nbsp;<a href="https://packagist.org/packages/vardumper/dom-orm" rel="nofollow"><img src="https://img.shields.io/packagist/dt/vardumper/dom-orm" alt="Total Downloads" style="display:inline;" /></a>&nbsp;<img src="https://img.shields.io/badge/license-mit-red" alt="License" style="display:inline;" />&nbsp;<a href="https://github.com/vardumper/dom-orm/actions/workflows/ci.yaml"><img src="https://github.com/vardumper/dom-orm/actions/workflows/ci.yaml/badge.svg" alt="CI" style="display:inline;"></a>&nbsp;<img src="https://raw.githubusercontent.com/vardumper/dom-orm/refs/heads/main/coverage.svg"style="display:inline;">&nbsp;<a href="https://dtrack.erikpoehler.us/projects/4e028df9-0be3-4c3d-b383-7b1468262c27"><img src="https://dtrack.erikpoehler.us/api/v1/badge/vulns/project/4e028df9-0be3-4c3d-b383-7b1468262c27" style="display:inline;"></a><br />Flat-file XML database and ORM for PHP. Stores settings and tree-structured data without a database server.'
  actions:
    - theme: brand
      text: Getting started
      link: /get-started
    - theme: alt
      text: Usage Examples
      link: /usage-examples
  features:
    - title: Settings & tree data
      details: Typed entities for plugin settings, navigations, and self-nesting page-builder blocks — persisted in one XML file, no database server.
      link: /guides/plugin-settings
      linkText: Plugin settings guide
    - title: Honest limits
      details: ~100K records, local file locking only, no transactions. See exactly where DOM-ORM wins and where SQLite or Doctrine is the better tool.
      link: /usage-examples/comparison#when-not-to-use-this
      linkText: When not to use this
---
