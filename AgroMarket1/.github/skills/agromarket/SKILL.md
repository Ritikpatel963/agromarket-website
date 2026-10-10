---
name: agromarket
description: Maintain and extend the AgroMarket PHP website, including the active Main/Agro storefront and legacy OldAgaro application.
---

# AgroMarket repository skill

Use this skill when changing, debugging, reviewing, or adding functionality to this repository.

## Repository map

- `Main/Agro/` is the active storefront. Pages are standalone PHP entry points that commonly include `includes/header.php` and `includes/footer.php`.
- `Main/Agro/config.php` defines shared site metadata, contact details, and `ASSETS`.
- `Main/Agro/assets/` contains the active CSS, JavaScript, images, webfonts, and SCSS source.
- `OldAgaro/` is the legacy storefront and admin application. It is not automatically equivalent to the active site.
- `OldAgaro/admin/` contains login, dashboard, database, lead, and blog management code.
- `OldAgaro/assets/` contains its separate legacy CSS, JavaScript, and images.
- `documentation/` is a separate static documentation site and should not be changed unless the task explicitly targets it.

## Working rules

1. Determine whether the requested change belongs to `Main/Agro`, `OldAgaro`, or `documentation` before editing.
2. Keep active and legacy implementations separate. Do not copy a fix from one site to the other without confirming its behavior and dependencies.
3. Preserve the existing PHP include pattern. Set `$pageTitle` before including shared headers, and use paths relative to the page being rendered.
4. Treat `config.php`, database connection files, admin code, and any credential-bearing values as sensitive. Never print, log, commit, or expose secrets.
5. Prefer small, focused changes. Do not reformat unrelated pages, assets, or generated files.
6. Keep the frontend and backend behavior consistent. Check links, form actions, AJAX endpoints, database queries, and client-side behavior together.

## PHP conventions

- Use PHP 7.4+ syntax compatible with the existing codebase unless the task requires otherwise.
- Use `require_once` for shared includes and `__DIR__` when constructing paths.
- Escape user-controlled output with `htmlspecialchars()` and escape database values through prepared statements.
- Validate and normalize input before use. Reject missing or malformed values with clear errors.
- Use `exit` or `http_response_code()` consistently for unauthorized and failed requests; do not render an unhandled error page as a successful response.
- Avoid inline scripts and inline styles when an existing asset or shared include provides the correct place.
- Preserve accessibility: provide meaningful labels, alt text, semantic landmarks, and keyboard-accessible controls.

## Active storefront changes

- Keep page titles and metadata in the page that renders them.
- Use `ASSETS` only when the page is expected to load assets from the active site's `assets` directory.
- Keep shared navigation, footer, and contact information sourced from `config.php` rather than duplicating values.
- If modifying a page under `Main/Agro`, verify that its relative asset and include paths still resolve from that page.
- Prefer existing CSS/JS classes and asset naming patterns; do not introduce a second styling or scripting framework.
- For new pages, include the shared header and footer in the same way as neighboring pages and add the page to the navigation only when it is intended to be public.

## Legacy application changes

- Treat `OldAgaro/admin` as a separate application with its own database and session model.
- Preserve `requireLogin()` and session protections for admin-only routes.
- Use prepared statements for all database operations. Avoid constructing SQL with untrusted input.
- Verify CSRF protection for state-changing admin requests and validate form fields server-side.
- Do not hard-code database usernames, passwords, tokens, or API keys. Use environment variables or deployment configuration when available.
- Keep the legacy storefront and admin code compatible with the existing database schema unless the task includes a migration.

## Validation workflow

1. Identify the exact affected files and determine whether the change is public-facing, admin-facing, or shared.
2. Run a focused PHP syntax check for every changed PHP file:

   ```powershell
   Get-ChildItem -Path . -Recurse -Filter *.php -File | ForEach-Object {
       php -l $_.FullName
   }
   ```

3. If the change affects database behavior, inspect the relevant SQL and verify the query with the actual schema. Do not invent columns or table names.
4. If the change affects forms or AJAX, test the success, validation-error, and unauthorized paths.
5. If the change affects frontend rendering, verify links, image paths, responsive layout, and browser console errors.
6. Run the repository's existing test or lint command when one is added. If no automated test exists, report that validation was manual or syntax-only.
7. Review the final diff for accidental generated-file changes, secret additions, broken paths, and unrelated formatting.

## Common validation commands

Use these commands from the repository root:

```powershell
# Syntax-check changed PHP files
php -l Main/Agro/path/to/file.php
php -l OldAgaro/path/to/file.php

# Check all PHP files in one project
Get-ChildItem Main/Agro -Recurse -Filter *.php -File | ForEach-Object { php -l $_.FullName }
Get-ChildItem OldAgaro -Recurse -Filter *.php -File | ForEach-Object { php -l $_.FullName }

# Inspect a local PHP installation when needed
php -v
```

Avoid running a local web server or connecting to production data unless the user explicitly requests it.

## Review checklist

Before completing a task, confirm:

- The correct site was modified.
- Shared configuration and paths remain correct.
- No credentials or private data were added to code, logs, or diffs.
- PHP syntax is valid for every changed PHP file.
- Forms and routes are validated and protected where required.
- Frontend references resolve to existing files.
- The change is scoped and does not alter unrelated legacy or documentation content.
