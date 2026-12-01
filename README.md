# Ping Digital Marketing (pingdigitalmarketing.com)

Elite AI-Powered Digital Marketing, Generative Engine Optimization (GEO), Omnichannel Video Distribution, and Conversion Funnel Architecture Agency.

## Core Features
- **Modern 2026 3D Tech Aesthetics:** Custom electric indigo, royal violet, and cyber cyan design system (`pdm-premium.css`).
- **Automated Enterprise SEO:** Full Schema.org JSON-LD (DigitalMarketingAgency, WebSite, BlogPosting, Breadcrumbs), Open Graph, Twitter Cards, dynamic meta tags.
- **Performance & Security:** Inlined critical CSS for 100/100 Core Web Vitals, XML-RPC disabled, author scanning blocked, version stripping.
- **Curated 2026 Growth Playbooks:** 4 comprehensive, authoritative guides with matching 3D tech illustrations.
- **cPanel & Git Ready:** Document root `/home/earningin/pingdigitalmarketing.com`, database `earningin_pingdigital` (prefix `pdm_`), live SQL database included.

## Content & AdSense setup (Dec 2026)
- **Content lives in git:** guides in `wp-content/themes/twentytwentyfive/inc/content/posts/`, trust pages (About, Contact, Privacy, Terms, Disclaimer, Editorial Guidelines) in `inc/content/pages/`. `inc/content-seeder.php` publishes them on the first request after deploy (once per `PDM_CONTENT_VERSION`; bump it to re-sync). Posts edited in wp-admin afterwards are never overwritten.
- **Featured images:** `wp-content/uploads/pdm-featured/<slug>.webp` (1200×675, ~20–90 KB).
- **AdSense:** set `PDM_ADSENSE_CLIENT` (e.g. `ca-pub-1234567890123456`) at the top of the theme's `functions.php` or in `wp-config.php`. This adds the verification meta tag + Auto ads script and serves `/ads.txt` automatically. Optional `PDM_ADSENSE_INARTICLE_SLOT` adds one in-article unit after the 3rd paragraph.
