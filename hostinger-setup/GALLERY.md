# Gallery dashboard setup

This code is staged for the Hostinger deployment and must not be enabled until it has been reviewed and tested. It adds a single administrator account and a completed-project gallery. The dashboard also includes inquiry viewing, updating basic contact details, and deletion. It also includes a limited page-text editor for plain-text headings and paragraphs, with private backups. Separate editors update the search title and description and replace existing website images with private backups. The text editor covers plain link labels, buttons and simple styled spans. An advanced source editor can modify navigation, sharing metadata and layout, but requires HTML/CSS/JavaScript knowledge and saves directly to website files; it is not a visual page builder.

## Requirements

- PHP with PDO MySQL, sessions, mbstring, fileinfo, and GD with JPEG, PNG and WebP support.
- HTTPS and the private database configuration at `private/hostinger-db.php`.
- Import `gallery-schema.sql` into the existing website database once, after confirming the table names do not already exist.
- Copy `admin-auth.example.php` to `private/admin-auth.php` outside `public_html`. Set the administrator email and a PHP `password_hash()` hash for a new, unique password. Never put a plaintext password or real hash in the repository.
- Ensure PHP can write to `private/project-images`, with access limited to the hosting account. Images are re-encoded to JPEG before storage.
- Deploy `admin/index.php`, `admin/inquiries.php`, `admin/pages.php`, `admin/page-text-lib.php`, `admin/metadata.php`, `admin/metadata-lib.php`, `admin/images.php`, `admin/source.php`, `gallery.php`, `gallery.js`, and the revised inspiration page together. Before making them public, verify login and logout, session expiry, CSRF protection, upload limits, image display, gallery create, edit and delete, inquiry access, editing and deletion, page-text, search metadata, image and source saves, concurrent-edit checks and backup recovery, and unauthorized access. Verify database backup and restore.
- The account email is a dashboard username. It is not Google sign-in or Google account authentication.
- The dashboard requires a securely provisioned password hash and has not yet been tested against the production database.

The existing design-inspiration images remain separate from the completed-project section. The completed section appears only when at least one project is present.
