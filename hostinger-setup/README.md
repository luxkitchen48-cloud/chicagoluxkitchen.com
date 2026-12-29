# Hostinger website inquiry storage

This branch adds a Hostinger Web Hosting version of the contact form. It stores inquiries in a MySQL database on your Hostinger account and does not send the form data to Gmail or a form provider.

## Important

This setup is for the Hostinger hosted website. Do not deploy this branch to Vercel: Vercel's static deployment does not execute this PHP endpoint. The current `main` branch is unchanged. Use this branch only when preparing the Hostinger website.

The PHP endpoint expects this layout:

```
domain-root/
  private/
    hostinger-db.php
  public_html/
    api/
      submit.php
    ...website files...
```

The database credentials belong in `private/hostinger-db.php`, outside the public web folder. Do not place real credentials in GitHub or inside `public_html`.

## Hostinger setup

1. In hPanel, create a MySQL database and database user, and grant that user access to the database.
2. Open phpMyAdmin from hPanel, select the new database, and import `hostinger-setup/schema.sql`.
3. On the hosting file manager, make a `private` directory next to `public_html` if it does not already exist.
4. Copy `hostinger-setup/hostinger-db.example.php` to `private/hostinger-db.php`. Replace the database name, username, and password with the values shown in hPanel. Keep this file outside `public_html`.
5. Upload the website files from this branch into `public_html`, including `api/submit.php`. The contact page now posts to that endpoint.
6. Confirm the domain is using HTTPS, then submit a real test inquiry and check the `website_inquiries` table in phpMyAdmin. Delete the test row when done.

The PHP endpoint validates required fields and service choices, checks that the request came from the same website origin, uses prepared SQL statements, and has a hidden spam honeypot. It does not store the visitor's IP address and does not email the submission.

## Viewing inquiries

Use hPanel's phpMyAdmin to view or export the `website_inquiries` table. Limit database and hPanel access to people authorized to handle customer enquiries. Set a retention period and delete old inquiry records when no longer needed.

## Current form fields saved

Name, email, phone, preferred contact method, project ZIP, city/neighborhood, property type, selected service(s), project description, timeline, budget, and consent timestamp via the row's `created_at` value.
