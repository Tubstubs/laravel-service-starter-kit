# Workflow rules

    - Plan first (3-5 bullets) and wait for approval before touching code.
    - One project folder only. Never create a git worktree, a clone or a copy of the project. Use a branch in the same folder. If something must be finished, committed or decided first, stop and tell the developer what is needed instead of working around it with another folder.
    - Do not push unless the developer says to. Commit locally only.
    - Never run `migrate:fresh` or `migrate:fresh --seed` anywhere but the local dev database.
    - Once a migration has run on staging or production, never edit it: change the schema with a new migration.
    - Create every migration with `php artisan make:migration <name> --no-interaction`, so its filename carries the real machine time. Never hand-write a migration filename.
    - Run `composer run ci:check` before calling anything done. Larastan runs at level max: no baseline, no ignores.
    - Every business rule gets a Pest test the same day it's built.
    - No `dev/` pages, preview routes or sample pages. A feature goes on the real page it belongs to. Before building, check the project's technical documentation for the plan and the owner of that page, and tell the developer about overlaps (someone else's task or code) or missing prerequisites (the page, data or permission it needs) instead of building a stand-in.

    - No raw SQL (`DB::raw()`, `DB::select()`, `whereRaw()`, `selectRaw()`…) outside `app/Reports`. Use Eloquent. No repository layer over Eloquent.
    - Eager-load every relationship a page or loop uses (`with()`). Lazy loading throws outside production. List-page tests create at least 3 rows.

    - Access: check permissions, never role names. `can('categories.view')`, never `hasRole('Staff')`. Permission names are `<module>.<action>` in kebab-case and live in one file, `app/Enums/Permission.php` (its front-end copy is `types/permissions.ts`). A new page gets a test: an allowed role gets 200, another role gets 403.

    - Menu pages come from `app/Enums/NavPage.php`, never typed into a Vue component.
    - Audit trail: a model people edit uses the `LogsChanges` trait and has a case in `AuditModule`. A change to a relationship (a role, a permission) or an event (an export) is recorded through `AuditLogService`. Never log passwords or secrets.
    - Exports: a list's Excel and PDF files go through `ListExportService`, use the same query and filters as the page, and need `lists.export` plus the page's own permission.

    - Files: every upload goes on the private `local` disk and out through a route that checks login or the policy. The `public` disk means anyone with the address, signed in or not, so it is only for poster-safe files (the site's own logos). Never put there: employee photos, IDs, signatures, incident report attachments, HR request attachments, files named after people or ids, exports. Path columns are `$hidden`; pages get a `{thing}_url` that points at the route. Private `response()->file()` calls chain `->setPrivate()`.

    - Where logic goes is in `architecture.md`: Form Request, then Service, then page.

    - Controllers take the signed-in user as `#[CurrentUser] User $user`, not `$request->user()`. Read input with typed helpers (`$request->string()`, `config()->string()`).
