# K Siddhartha – Premium WordPress Theme

Theme folder: `wp-content/themes/ksiddhartha-premium`

## Install
1. Zip the `ksiddhartha-premium` folder, then WordPress Admin → Appearance → Themes → Add New → Upload Theme → Activate.
2. On activation the theme creates **Home**, **Journal** (blog) and **About** pages, sets them as front page / posts page, and builds the primary menu.
3. Appearance → Customize → **Site Details**: set contact email (receives enquiries), social links, optional newsletter form URL.
4. Add blog posts under Posts → Add New (featured image + category recommended). The Journal page shows a featured post, category chips, search, pagination; single posts have reading progress, share buttons, author box, related posts and comments.

## Content source
Copy, quotes, book covers and social links come from https://www.ksiddhartha.com/. The ten existing articles (e.g. "Many GLOFs Are Waiting To Burst", "India Of Future – How Good How Bad") are not imported; re-add them as posts or use Tools → Import from the old site.

## Notes
- No plugins required. Contact form uses wp_mail (use an SMTP plugin for reliable delivery).
- Fonts: Inter + Playfair Display via Google Fonts. Colours are CSS variables at the top of style.css.
- Only PHP-linted and previewed with stubbed functions; test on a real WordPress install before launch.
