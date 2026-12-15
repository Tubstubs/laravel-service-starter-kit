# Workflow rules

    - Plan first (3-5 bullets) and wait for approval before touching code.
    - Never run `migrate:fresh` or `migrate:fresh --seed` anywhere but the local dev database.
    - Once a migration has run on staging or production, never edit it: change the schema with a new migration.
    - Run `composer run ci:check` before calling anything done. Larastan runs at level max: no baseline, no ignores.
    - Every business rule gets a Pest test the same day it's built.

    - No raw SQL (`DB::raw()`, `DB::select()`, `whereRaw()`, `selectRaw()`…) outside `app/Reports`. Use Eloquent. No repository layer over Eloquent.
    - Eager-load every relationship a page or loop uses (`with()`). Lazy loading throws outside production. List-page tests create at least 3 rows.

    - Access: check permissions, never role names. `can('categories.view')`, never `hasRole('Staff')`. Permission names are `<module>.<action>` in kebab-case. A new page gets a test: an allowed role gets 200, another role gets 403.

    - Files: every upload goes on the private `local` disk and out through a route that checks login or the policy. The `public` disk means anyone with the address, signed in or not, so it is only for poster-safe files (the site's own logos). Never put there: employee photos, IDs, signatures, incident report attachments, HR request attachments, files named after people or ids, exports. Path columns are `$hidden`; pages get a `{thing}_url` that points at the route. Private `response()->file()` calls chain `->setPrivate()`.

    - Where logic goes: MVC plus Services only. There is no `app/Actions` folder (`tests/ArchTest.php` enforces it). Controllers stay thin: a Form Request validates, the controller calls a Service, then returns a page. Business rules and transactions go in `app/Services/<Thing>Service.php`, so controllers, jobs and Artisan commands run the same rule. Slow or retryable work (imports, syncs, email) is a queued Job in `app/Jobs`, dispatched with `afterCommit()`. One model's own data → a model method or scope. No Service for a one-line save.

    - Controllers take the signed-in user as `#[CurrentUser] User $user`, not `$request->user()`. Read input with typed helpers (`$request->string()`, `config()->string()`).
