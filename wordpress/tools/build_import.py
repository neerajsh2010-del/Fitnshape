#!/usr/bin/env python3
"""Build a WordPress WXR import file (Tools > Import > WordPress) from the
posts fetched from the public REST API of the original site, with clean categories.
Usage: build_import.py posts.json out.xml"""
import json, sys, re, html
from xml.sax.saxutils import escape

CATS = {  # slug: (name, keywords)
 'geopolitics': ('Geopolitics', ['geopolit','ukraine','china','rafale','maritime','diplomac','war','superpower','indian ocean','maldives','neocolon','border','tibet']),
 'earth-environment': ('Earth & Environment', ['glof','himalaya','glacier','river','climate','disaster','ocean','geolog','earthquake','monsoon','environment','water']),
 'governance-policy': ('Governance & Policy', ['modi','election','govern','policy','civil serv','budget','2047','economy','development','vishwa guru','bureaucr']),
 'science-technology': ('Science & Technology', ['reactor','energy','ethanol','ai ','technology','science','space','nuclear','isro']),
 'culture-society': ('Culture & Society', ['kerala','culture','heritage','kannadi','society','women','education','youth']),
}
def pick(text):
    t = text.lower()
    scores = {k: sum(t.count(w) for w in v[1]) for k, v in CATS.items()}
    k = max(scores, key=scores.get)
    return k if scores[k] else 'governance-policy'

def cd(s): return '<![CDATA[' + s.replace(']]>', ']]]]><![CDATA[>') + ']]>'

posts = json.load(open(sys.argv[1]))
out = ['<?xml version="1.0" encoding="UTF-8"?>',
 '<rss version="2.0" xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:wfw="http://wellformedweb.org/CommentAPI/" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:wp="http://wordpress.org/export/1.2/">',
 '<channel><title>K Siddhartha</title><link>https://www.ksiddhartha.com</link><description></description><language>en-US</language><wp:wxr_version>1.2</wp:wxr_version>',
 '<wp:author><wp:author_id>1</wp:author_id><wp:author_login>%s</wp:author_login><wp:author_email>admin@example.com</wp:author_email><wp:author_display_name>%s</wp:author_display_name></wp:author>' % (cd('ksiddhartha'), cd('K Siddhartha'))]
for k, (n, _) in CATS.items():
    out.append('<wp:category><wp:category_nicename>%s</wp:category_nicename><wp:category_parent></wp:category_parent><wp:cat_name>%s</wp:cat_name></wp:category>' % (cd(k), cd(n)))
def clean(b):
    """Tidy imported body markup so it validates: drop Elementor/inline cruft, fix p/span nesting, heading order, bad imgs."""
    b = re.sub(r'<style\b.*?</style>', '', b, flags=re.S)
    b = re.sub(r'</?span\b[^>]*>', '', b)                       # inline-styled spans only carried foreign CSS vars
    b = re.sub(r'\sstyle="[^"]*"', '', b)
    b = re.sub(r'<img\b(?![^>]*\ssrc=)[^>]*>', '', b)          # img without src
    def dedupe(m):
        seen, out = set(), []
        for a in re.findall(r'\s[\w-]+(?:="[^"]*")?', m.group(0)[4:-1]):
            k = a.split('=')[0].strip()
            if k not in seen: seen.add(k); out.append(a)
        return '<img' + ''.join(out) + '>'
    b = re.sub(r'<img\b[^>]*>', dedupe, b)
    b = re.sub(r'(<img\b[^>]*?)\ssizes="auto[^"]*"', r'\1', b)
    b = re.sub(r'</?div\b[^>]*>', '', b)                        # Elementor wrapper divs (cause stray </p> after wpautop)
    b = re.sub(r'(<img\b[^>]*?)\s(?:decoding|loading|sizes|fetchpriority)="[^"]*"', r'\1', b)
    b = re.sub(r'(<img\b[^>]*?)\s(?:decoding|loading|sizes|fetchpriority)="[^"]*"', r'\1', b)
    b = re.sub(r'<img\b(?=[^>]*\ssrcset=)([^>]*?)>', r'<img sizes="(max-width: 740px) 100vw, 740px"\1>', b)
    b = re.sub(r'<p>\s*</p>', '', b)
    # heading levels: article h1 is the title, so body headings become h2 (h3 stays only after an h2)
    b = re.sub(r'<(/?)h[3-6]\b', r'<\1h2', b)
    # balance paragraphs: remove </p> that has no open <p>
    out, depth = [], 0
    for t in re.split(r'(</?p\b[^>]*>)', b):
        if re.match(r'<p\b', t):
            if depth: out.append('</p>')
            depth = 1
        elif t == '</p>':
            if depth == 0: continue
            depth = 0
        out.append(t)
    return ''.join(out) + '</p>' * depth

pid = 1000
for p in posts:
    pid += 1; att = pid + 5000
    title = html.unescape(p['title']['rendered'])
    body = clean(p['content']['rendered'])
    ex = re.sub(r'<[^>]+>', '', html.unescape(p['excerpt']['rendered'])).strip()
    cat = pick(title + ' ' + re.sub(r'<[^>]+>', ' ', body))
    img = (p.get('_embedded', {}).get('wp:featuredmedia') or [{}])[0].get('source_url')
    date = p['date'].replace('T', ' ')
    out.append('<item><title>%s</title><link>%s</link><dc:creator>%s</dc:creator><content:encoded>%s</content:encoded><excerpt:encoded>%s</excerpt:encoded>'
      '<wp:post_id>%d</wp:post_id><wp:post_date>%s</wp:post_date><wp:post_date_gmt>%s</wp:post_date_gmt><wp:post_name>%s</wp:post_name><wp:status>publish</wp:status><wp:post_type>post</wp:post_type>'
      '<category domain="category" nicename="%s">%s</category>%s</item>' % (
      cd(title), escape(p['link']), cd('ksiddhartha'), cd(body), cd(ex), pid, date, date, escape(p['slug']), cat, cd(CATS[cat][0]),
      ('<wp:postmeta><wp:meta_key>_thumbnail_id</wp:meta_key><wp:meta_value>%d</wp:meta_value></wp:postmeta>' % att) if img else ''))
    if img:
        out.append('<item><title>%s</title><link>%s</link><dc:creator>%s</dc:creator><wp:post_id>%d</wp:post_id><wp:post_date>%s</wp:post_date><wp:post_date_gmt>%s</wp:post_date_gmt><wp:post_name>%s</wp:post_name><wp:status>inherit</wp:status><wp:post_parent>%d</wp:post_parent><wp:post_type>attachment</wp:post_type><wp:attachment_url>%s</wp:attachment_url></item>' % (
          cd(title), escape(img), cd('ksiddhartha'), att, date, date, escape(p['slug']) + '-image', pid, escape(img)))
out.append('</channel></rss>')
open(sys.argv[2], 'w', encoding='utf8').write('\n'.join(out))
print(len(posts), 'posts written')
