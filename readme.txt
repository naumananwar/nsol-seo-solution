=== NSOL SEO Solution ===
Contributors: nsol
Tags: seo, competitor analysis, ai seo, keyword research, seo audit, on-page seo, technical seo, seo suggestions, openai, seo dashboard
Requires at least: 5.6
Tested up to: 7.1
Stable tag: 1.1.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Advanced WordPress SEO plugin with AI-powered competitor analysis, smart suggestions, keyword research, and automated audits.

== Description ==

NSOL SEO Solution is a complete WordPress SEO toolkit that not only analyzes your website but also compares it against competitors, providing actionable AI-powered suggestions to improve rankings, traffic, and visibility.

= Key Features =

* **Competitor Analysis** - Crawl and compare competitor websites against yours. Analyze keywords, backlinks, speed, content, meta tags, schema, and more with side-by-side comparison reports.
* **AI-Powered Suggestions** - Uses OpenAI API to generate meta descriptions, titles, alt text, blog outlines, keyword clusters, and plain-language competitor strategy explanations.
* **Complete SEO Audit** - 30+ checks covering on-page SEO (titles, meta, headings, alt tags, internal links), technical SEO (speed, mobile, sitemap, robots.txt, canonicals, schema), and off-page SEO (backlinks, domain authority).
* **Keyword Research & Content Optimization** - Discover trending keywords in your niche, get content length and readability recommendations, and receive semantic keyword suggestions.
* **Interactive Dashboard** - Modern TailwindCSS-based dashboard with Chart.js visualizations, priority breakdowns, competitor comparison charts, and real-time stats.
* **Automation & Alerts** - Weekly SEO health reports via email, real-time alerts for broken links, missing meta tags, or indexing issues, and optional auto-fix for simple issues.
* **Export Reports** - Export comprehensive SEO reports to PDF or CSV with a single click.
* **User Roles** - Admin (full control), Editor (view and apply fixes), Viewer (read-only access).

= No Coding Required =

Everything is managed through an intuitive WordPress admin interface. No developer skills needed.

== Installation ==

1. Upload the `nsol-seo-solution` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to NSOL SEO > Settings to configure your OpenAI API key (optional, for AI features)
4. Run your first SEO audit from the Dashboard
5. Start analyzing competitors from the Competitor Analysis page

== Frequently Asked Questions ==

= Do I need an OpenAI API key? =

The plugin works without AI features. To use AI-powered suggestions (meta descriptions, titles, content outlines), add your OpenAI API key in NSOL SEO > Settings.

= Is the competitor analysis accurate? =

The competitor analysis crawls public HTML and meta data. Domain authority estimates are based on publicly available signals. For best results, combine with dedicated SEO tools.

= Can I export reports? =

Yes. From the Reports page, export comprehensive SEO reports to PDF or CSV format.

== Changelog ==

= 1.1.0 =
* Shop SEO screen: shop facts, delivery, returns, automatic text and pages to keep out of Google
* Title, description and heading for the shop page, categories and tags
* Product data: brand, all photos, condition, delivery cost and time, returns, start date
* Shop and website data on the home page
* Cart, checkout, account, search, filtered lists and empty categories stay out of Google and the sitemap
* One title, description, canonical and robots tag per page; doubles from a theme are taken out
* Products are shared as products, with photo and price
* Fixed: opening an editor no longer calls the AI service
* Fixed: Auto-Fix no longer changes the site name, saved descriptions or web addresses
* Fixed: robots.txt and advice point to the sitemap WordPress makes
* Fixed: boxes on the Settings screen can be switched off again
* Fixed: user roles are set up once per version, not on every page load

= 1.0.0 =
* Initial release
* Competitor analysis with side-by-side comparison
* AI-powered SEO suggestions (OpenAI integration)
* Complete on-page, technical, and off-page SEO audit
* Keyword research and content optimization
* Automated weekly email reports
* Real-time alerts and auto-fix capabilities
* PDF and CSV report export
* Role-based access control
* Interactive Chart.js dashboard
* TailwindCSS modern UI
* WP-Cron automation for daily audits and weekly reports
