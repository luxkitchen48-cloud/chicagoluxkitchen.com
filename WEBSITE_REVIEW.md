# Website security and SEO review

This is a draft review only. It is on the `review/blog-security-seo` branch and is not deployed to the public website.

## Prepared draft

- Added `blog.html`, a no-form, no-image, no-third-party-script editorial page with four planning guides for the four offered services.
- The page uses local links and its own small CSS block. It does not load Tailwind or Google Fonts from a third party.
- It avoids presenting generated images as completed customer work.
- Sitewide navigation and the sitemap still need approval and the confirmed public domain before they are updated.

## Findings to resolve before launch

1. **Form privacy: high priority.** On the current `main` branch, the contact form has no `method` or `action`; HTML defaults to GET. The Service Areas ZIP form has the same issue. A submit can put entered values in the URL, browser history, and request logs. The Hostinger branch has a POST contact form and PHP/MySQL endpoint, but it is not live and its database config still needs to be created in hPanel. The Service Areas form should be removed or made to use an approved POST flow before any live release.
2. **Third-party requests.** Existing pages load Tailwind from `cdn.tailwindcss.com` and fonts from Google Fonts. That means visitor browsers contact those providers. The draft blog page adds no such dependencies. For stronger control, build and host the CSS/fonts with the site before adding a strict Content Security Policy; the current CSS setup needs that work to avoid breaking the layout.
3. **Security headers.** `vercel.json` already sets clickjacking, MIME-sniffing, referrer, and permissions headers. It does not set a Content Security Policy or HSTS. HSTS should be added only after the final HTTPS domain and subdomain setup are confirmed.
4. **Robots is not access control.** `robots.txt` disallows a `ZIP WEBSITE` path, but that only asks compliant crawlers not to index it. It does not prevent a visitor from opening it. Verify the archive is not deployed; if it is, remove it or block it at the host.
5. **SEO domain mismatch.** `robots.txt` and `sitemap.xml` currently use `www.chicagoluxekitchen.com`; page canonicals are relative filenames. Confirm the final Hostinger domain before I set absolute canonicals or add the blog URL to the sitemap.
6. **Blog discoverability.** No blog page or blog sitemap entry currently exists. The draft needs a Blog link in desktop/mobile navigation and a sitemap entry once the domain is confirmed.

## Approval needed

Review the draft page and decide whether to approve the blog content and sitewide Blog links. Also provide the exact public Hostinger domain so sitemap, canonical URLs, and HSTS can be set for the right host. The unsafe GET forms and third-party dependencies should be addressed before the new version is published.
