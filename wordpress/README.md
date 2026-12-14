# K Siddhartha – Premium WordPress Theme

Theme folder: `wp-content/themes/ksiddhartha-premium` — or upload the ready-made `ksiddhartha-premium.zip` in this folder (Appearance → Themes → Add New → Upload Theme).

## Install
1. Zip the `ksiddhartha-premium` folder, then WordPress Admin → Appearance → Themes → Add New → Upload Theme → Activate.
2. On activation the theme creates **Home**, **Journal** (blog) and **About** pages, sets them as front page / posts page, and builds the primary menu.
3. Appearance → Customize → **Site Details**: set contact email (receives enquiries), social links, optional newsletter form URL.
4. Add blog posts under Posts → Add New (featured image + category recommended). The Journal page shows a featured post, category chips, search, pagination; single posts have reading progress, share buttons, author box, related posts and comments.

## Import the 50 existing articles
Tools → Import → WordPress (install the importer), choose `import/ksiddhartha-posts.xml`, map the author, and **tick "Download and import file attachments"** so featured images are copied into your Media Library (they are converted to WebP automatically). Articles are sorted into 5 clean categories. To rebuild the file from the live site: `python3 tools/build_import.py posts.json out.xml`.

## SEO and performance (built in, no plugin needed)
- Unique `<title>`, meta description (editable per post/page in the "SEO description" box), canonical URLs, Open Graph and Twitter cards.
- JSON-LD structured data: Person, WebSite (with search), Article and BreadcrumbList on posts.
- Sitemap at `/wp-sitemap.xml` (WordPress core) advertised in robots.txt; search, 404 and paginated pages are `noindex`.
- Images: all theme images are WebP with width/height, lazy-loading and descriptive alt text; hero is preloaded; uploads are auto-converted to WebP.
- Accessible: skip link, landmarks, visible focus, AA contrast, 44px tap targets, reduced-motion support.
- Measured with Lighthouse on a real WordPress 6.9 install (local): Performance 98–100, Accessibility 98–100, Best Practices 100, SEO 100 (mobile and desktop). No horizontal overflow from 320px to 1920px.

## Extra pages
Activation also creates **Videos** (186 YouTube videos from the old site, loaded only on click via privacy-enhanced embeds) and **Photo Gallery** (23 photos, keyboard-friendly lightbox). Both are linked from the Media page. Video titles could not be fetched from YouTube in my environment, so thumbnails carry generic labels; rename in `data/videos.json` if wanted.

## Content source
Copy, quotes, book covers and social links come from https://www.ksiddhartha.com/. Books (41 titles) are bundled in `data/books.json` with optimised covers.

## Notes
- No plugins required. Contact form uses wp_mail (use an SMTP plugin for reliable delivery).
- Fonts: Inter + Playfair Display via Google Fonts. Colours are CSS variables at the top of style.css.
- Tested locally on WordPress 6.9 with the 50 articles loaded; re-run Lighthouse on your live host (caching/CDN/hosting speed affect performance scores). Add a caching plugin or host-level cache and HTTPS in production.
