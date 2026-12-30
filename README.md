# Laravel Service Starter Kit

A starting point for internal web apps on **Laravel 12, Inertia 2, Vue 3 and shadcn-vue**, organized as
**MVC plus a service layer** (Services only, no Actions folder). It is built on the official Laravel 12 Vue
starter kit and adds what these apps need on day one: username accounts created by an admin, roles and a
Roles page, a Users page, a sign-in lock, an idle timeout, an audit trail, Excel and PDF exports, display
settings, strict code checks, CI and AI coding rules.

A worked example module, **Categories**, shows the pattern to copy: route, Form Request, thin controller,
Service, model, Vue page and tests.

## Installation

From cloning the repository to logging in, on a Windows PC with Laragon. Do the steps in order.

### What you need

- **Laragon** with **PHP 8.3+** and **MySQL 8**
- **Composer 2**, **Node 22** (with npm) and **Git**

### 1. Clone the repository

Clone into Laragon's web folder under your new project's name. Laragon serves the folder name as the site
address, so `my-app` becomes **http://my-app.test**.

```bash
cd C:\laragon\www
git clone https://github.com/Tubstubs/laravel-service-starter-kit.git my-app
cd my-app
```

To start a new project with its own history instead of this kit's, remove the link to the kit and point
`origin` at the new project's empty repository:

```bash
git remote remove origin
git remote add origin https://github.com/<you>/my-app.git
git push -u origin main
```

### 2. Create the database

In Laragon, click **Start All**. Then create an empty database (the **Database** button opens HeidiSQL;
right-click the connection > Create new > Database). Use the `utf8mb4_unicode_ci` collation.

### 3. Create the `.env` file

```bash
copy .env.example .env        # macOS/Linux: cp .env.example .env
```

Set `APP_NAME` (it shows in the sidebar and the browser tab), `APP_URL` (`http://my-app.test`) and
`DB_DATABASE` (the database from step 2). The other defaults match a fresh Laragon: MySQL on
`127.0.0.1:3306`, user `root` with no password. Sessions, cache and the queue use the database, and email is
written to the log (`MAIL_MAILER=log`).

### 4. Install the packages and generate the app key

```bash
composer install
php artisan key:generate
npm install
```

### 5. Create the tables and the seed data

```bash
php artisan migrate --seed
```

This creates every table, the roles and permissions and, on a local machine (`APP_ENV=local`), the demo
accounts in step 8 and a few example categories.

### 6. Build the front end

```bash
npm run build                 # also generates the Wayfinder route files
```

Run this at least once on a fresh clone. The TypeScript check and the tests need the generated Wayfinder files.

If you use an AI coding tool (Claude Code), also run this once per computer:

```bash
php artisan boost:install
```

### 7. Start the app

```bash
composer run dev              # web server, queue worker, logs and Vite together
```

`composer run dev` serves at http://127.0.0.1:8000. With Laragon's Apache already running you can run only
`npm run dev` instead and open **http://my-app.test**.

### 8. Log in

Log in as **`admin` / `password`** (Super Admin). Locally the seeder also creates **`staff` / `password`**
(the example Staff role), so you can see a menu with fewer items.

### 9. Check that everything works

```bash
composer run ci:check
```

This runs the same lint, type, Larastan and Pest checks as GitHub. If it passes, the install is complete.

### On a real server

When `APP_ENV` is not `local`, the seeder creates the roles but no users. After `php artisan migrate --seed`,
create the first account yourself:

```bash
php artisan app:create-super-admin
```

It asks for a name, username, optional email and a password (typed twice, hidden).

### After pulling new changes

```bash
git pull
composer install
npm install
php artisan migrate
npm run build
```

Start over with a clean database: `php artisan migrate:fresh --seed`.

---

## Contents

1. [Installation](#installation)
2. [Making it yours](#making-it-yours)
3. [Tech stack](#tech-stack)
4. [Architecture](#architecture)
5. [Folder map](#folder-map)
6. [Login and accounts](#login-and-accounts)
7. [Roles and permissions](#roles-and-permissions)
8. [Front end and design](#front-end-and-design)
9. [Everyday commands](#everyday-commands)
10. [Tests and code checks](#tests-and-code-checks)
11. [Conventions](#conventions)
12. [Adding a module](#adding-a-module)
13. [Removing the Categories example](#removing-the-categories-example)
14. [AI coding rules](#ai-coding-rules)

---

## Making it yours

1. Set `APP_NAME`, `APP_URL` and `DB_DATABASE` in `.env` and `.env.example`.
2. Change `name` and `description` in `composer.json`.
3. Fill in `.claude/rules/project.md` with the app's modules, roles, ground rules and glossary.
4. Swap the logo in `resources/js/components/AppLogoIcon.vue` and the favicons in `public/`.
5. Replace the **Staff** role in `RolesAndPermissionsSeeder` with the project's roles.
6. Build your first module (see [Adding a module](#adding-a-module)), then
   [remove the Categories example](#removing-the-categories-example).
7. Rewrite this README's first paragraph to describe the project.

---

## Tech stack

Built on the official **Laravel 12 Vue starter kit**, pinned to its last Laravel 12 commit (`b634812`).

| Layer | Tool | Notes |
| --- | --- | --- |
| Language | PHP 8.3+ | `composer.json` pins the platform to 8.3.0 so packages stay compatible |
| Framework | Laravel 12 | |
| Database | MySQL 8 | Tests use SQLite in memory on your PC, MySQL on GitHub |
| Server to browser | Inertia 2 | Laravel controllers return Vue pages; no separate API |
| Front end | Vue 3 + TypeScript (Composition API, `<script setup>`) | |
| Build | Vite 7 | `npm run dev` for hot reload, `npm run build` for production |
| Styling | Tailwind CSS 4 | Theme tokens live in `resources/css/app.css` |
| Components | shadcn-vue (style `new-york-v4`) on Reka UI | Copied into `resources/js/components/ui/` |
| Icons | Lucide (`lucide-vue-next`) | |
| Toasts | Sonner (`vue-sonner`) | |
| Font | Geist (`@fontsource-variable/geist`) | Bundled, no font CDN |
| Routes in JavaScript | Laravel Wayfinder | Typed route helpers generated into `resources/js/routes/` and `resources/js/actions/` |
| Login | Laravel Fortify (no UI of its own) | Only login and password confirm are on |
| Roles and permissions | `spatie/laravel-permission` 8 | |
| Tests | Pest 4 | |
| Code checks | Pint (PHP style), Larastan at level max (PHP types), ESLint + Prettier, `vue-tsc` | |
| Queue, cache, sessions | Database driver | `composer run dev` starts a queue worker |
| Exports | `openspout/openspout` (Excel) and `barryvdh/laravel-dompdf` (PDF) | Pure PHP: no Node or Chrome needed on the server |
| Mail | `log` driver | |
| AI coding help | Laravel Boost (dev only) | Rules and skills for Claude Code; see [AI coding rules](#ai-coding-rules) |

---

## Architecture

### How a request flows

```
Browser (Vue page)
   │  click a link / submit a form (Inertia visit)
   ▼
routes/web.php ── middleware: auth, can:<module>.<action>
   ▼
Form Request (validates, second permission check)
   ▼
Controller (thin: call a Service, then return a page or redirect)
   ▼
Service in app/Services (business rules, transactions)
   ▼
Eloquent models ── MySQL
   ▲
Controller returns Inertia::render('module/Page', [...props])
   ▼
HandleInertiaRequests adds shared props (user, permissions, display settings)
   ▼
Vue page in resources/js/pages renders inside AppLayout
```

### Where logic goes

**MVC plus a service layer, with Services only (no Actions folder).**

| Kind of code | Goes in | Rule of thumb |
| --- | --- | --- |
| HTTP entry point | `app/Http/Controllers` | Short. No business rules. |
| Input validation | `app/Http/Requests` (Form Requests) | One per form (add and edit can share one). |
| Business rules | `app/Services/*Service.php` | Called from controllers, jobs and Artisan commands, so the same rule runs everywhere. |
| Data and relationships | `app/Models` | Relationships, casts, scopes. |
| Who can do what | Permissions (spatie) and, when needed, Policies | Check permissions, never role names. |
| Background work | `app/Jobs`, scheduled in `routes/console.php` | Imports, syncs, email. |
| Admin tasks | `app/Console/Commands` | `app:create-super-admin` and `app:reset-password`. |
| Shared validation rules | `app/Concerns` | Password and profile rules. |

`tests/ArchTest.php` enforces part of this: there is no `app/Actions` folder, every class in `App\Services`
ends in `Service`, and no `dd`/`dump`/`var_dump`/`ray` is left in the code.

Services in the kit:

| Service | What it does |
| --- | --- |
| `CategoryService` | Example: add, edit and delete categories |
| `RoleService` | Add, rename and delete roles, set their permissions; keeps Super Admin locked |
| `UserService` | Add, edit, deactivate and unlock accounts, reset passwords, change roles |
| `LoginService` | Checks a login, counts wrong passwords and locks the account |
| `SessionService` | The idle timeout: how long it is and what happens when it runs out |
| `AuditLogService`, `AuditTrailService` | Write the audit trail; read it for the Audit Trail page |
| `ListExportService` | Turns a list into an Excel or PDF file |
| `NavigationService` | The menu pages this user may open |
| `DisplaySettingService` | Each user's display settings |
| `SystemSettingService` | App-wide settings (theme color, session timeout, login lock) |

---

## Folder map

Only the parts you will touch most. Everything else is standard Laravel.

```
app/
  Console/Commands/                        app:create-super-admin, app:reset-password
  Http/Controllers/CategoryController.php  example module
  Http/Controllers/Admin/                  Users, Roles, Audit Trail, security, theme color
  Http/Controllers/Settings/               Profile, Security (password), Appearance
  Enums/                                   Permission, NavPage and other fixed lists
  Http/Requests/                           Form Requests, one folder per area
  Http/Middleware/HandleInertiaRequests.php  shared props, incl. auth.can
  Models/                                  User (username login, HasRoles), Category, SystemSetting, AuditLog
  Providers/AppServiceProvider.php         Super Admin gate, password rules, lazy-loading error
  Providers/FortifyServiceProvider.php     login view + login rate limit
  Services/                                business logic, one class per area; TableQueryService runs data tables
config/
  exports.php                              the most rows one export may hold
  fortify.php                              username login, all optional features off
database/
  migrations/                              users, cache, jobs, permissions, display settings, system settings,
                                           audit log, categories
  seeders/RolesAndPermissionsSeeder.php    roles and permissions
  seeders/DatabaseSeeder.php               roles; admin, staff and categories only locally
resources/
  css/app.css                              Tailwind 4 theme: Geist, colors, dark mode, motion
  js/components/                           app shell (sidebar, header, user menu), skeletons
  js/components/shared/                    PageHeader, DataTable, FormField, ConfirmDialog and other page pieces
  js/components/ui/                        shadcn-vue components (generated, keep their style)
  js/layouts/                              AppLayout, AuthLayout, settings layout
  js/pages/                                one folder per module + admin + auth + settings
  js/routes/, js/actions/                  generated by Wayfinder (git-ignored)
routes/
  web.php                                  module routes
  admin.php                                Users, Roles, Audit Trail, security, theme color
  settings.php                             profile, password, appearance
tests/
  ArchTest.php                             architecture rules
  Feature/                                 login, settings, admin pages, categories, commands, seeder
```

---

## Login and accounts

- **Login is username + password.** The admin sets the username. Email is optional.
- **No public sign-up, no email reset link, no two-factor login.** Fortify's `features` list in
  `config/fortify.php` is empty, so those routes do not exist (`/register` and `/forgot-password` return 404).
- **Users change their own password** in My Settings > Security (current password, new password, confirm).
- **The Super Admin resets passwords** on the **Users** page (`/admin/users`). They type a new password or
  click **Generate** for a random one, then hand it over in person. The user is not forced to change it. With
  database sessions, a reset signs the user out of any browser they are logged in on.
  If the Super Admin is locked out, reset that account on the server (the command refuses every other account):

  ```bash
  php artisan app:reset-password <username>
  ```

- **Password rules:** at least 8 characters locally. In production (`APP_ENV=production`) it is 12+ with
  upper and lower case, numbers, symbols, and not found in known leaks.
- **Accounts are added on the Users page** and never deleted: deactivate one instead, with a reason. That signs
  the person out and keeps their history. Nobody can deactivate their own account or the last Super Admin.
- **Wrong passwords lock an account:** 3 in a row lock it for 3 minutes. Anyone with `users.unlock` can unlock it
  sooner. The numbers are `login_max_attempts` and `login_lock_minutes` in `system_settings`.
- **Idle sessions end** after 30 minutes. A message asks 2 minutes before. The Super Admin changes the time under
  System > Security (15 to 480 minutes). There is no "Remember me", because it would sign the person back in.
- Login is also limited to 5 tries per minute per username and IP.

---

## Roles and permissions

Roles get permissions; code checks the permission, never the role name.

| Role | Categories | Export lists | See users, unlock accounts, audit trail | Edit accounts, roles and settings |
| --- | :-: | :-: | :-: | :-: |
| Super Admin | ✓ | ✓ | ✓ | ✓ |
| Staff (example) | ✓ | ✓ | can be given | never |

How it is wired:

- **`app/Enums/Permission.php` lists every permission**, with its label and area for the Roles page. The front end's
  copy is `resources/js/types/permissions.ts`; a test fails if the two differ.
- `RolesAndPermissionsSeeder` creates the roles and permissions. A role that already exists keeps the permissions
  set on the Roles page. Run it again after adding a permission:
  `php artisan db:seed --class=RolesAndPermissionsSeeder`.
- `AppServiceProvider` gives **Super Admin** every permission through `Gate::before`.
- `users.manage`, `roles.manage` and `app-settings.manage` are **Super Admin only**: no role has them, and the
  Roles page won't let you tick them (`Permission::isSuperAdminOnly()`).
- Routes use `->middleware('can:<permission>')`, so a user without it gets 403.
- `HandleInertiaRequests` shares `auth.can` (the permissions as true/false) with every page.
- The menu comes from `app/Enums/NavPage.php`: each page has a label, a route, a permission and, for settings, a
  group. `NavigationService` sends only the pages the user may open.
- `UserPolicy` holds the rules about one account, such as not deactivating yourself. They apply to Super Admin too.

**The Roles page** (`/admin/roles`, Super Admin only) lists every role with what it can do and how many
people have it. The Super Admin can add a role, rename it, tick its permissions and delete it. The Super
Admin role itself is locked, and a role that still has people in it can't be deleted. The seeder is still
the source for a fresh install, so give new roles their first permissions there.

**The Audit Trail** (`/admin/audit-trail`, needs `audit.view`) shows who changed what, with the old and new values,
plus logins, failed logins and exports. Entries can't be edited or deleted. A model is recorded by adding the
`LogsChanges` trait and a case in `AuditModule`. Passwords are never written to it.

---

## Front end and design

- Geist font, flat panels, generous spacing, color only when it means something. Extra theme colors in
  `app.css`: `success`, `warning`, `info`, and `ai` (gold, for AI suggestions only).
- Title Case for buttons, labels, menu items and column headers; sentence case for page titles, headings and toasts (see `.claude/rules/frontend.md`).
- **Display settings** (My Settings → Appearance, and the user menu): theme (system, light, dark), text size,
  contrast and motion. They are columns on `users`, so they follow the account to any device. A cookie keeps
  the last look used in the browser for the login page.
- **Theme color** (System → Theme Color, Super Admin only): blue, teal, plum, graphite, violet, ocean, cocoa or forest, for everyone and
  the login page. Stored in `system_settings`.
- `tests/Unit/ColorContrastTest.php` checks that text is readable in every combination (4.5:1, or 7:1 in high
  contrast). Run it after changing a color in `app.css`.

**UI patterns to reuse** (the Categories, Users and Roles pages use all of them):

- `<Button :loading="processing">` shows a spinner, disables the button and tells screen readers it's busy.
- Lists use the shared `DataTable`: search, filters, sort and paging run on the server (`TableQueryService`), the state lives in the address, and phones get one card per row. Rows load as **deferred props** (`Inertia::defer(...)`) and show `TableSkeleton` until they arrive.
- A list with `:export-url` gets an **Export** button (Excel and PDF) for people with `lists.export`. The file holds the rows the search and filters match; `CategoryController::export` shows how.
- A row without a page of its own opens in a side panel (`useEntryPanel` with `EntryDetailsSheet`).
- Shared page pieces live in `resources/js/components/shared/`: `PageHeader`, `EmptyState`, `StatusPill`, `FormField`, `ConfirmDialog` (with `useConfirm`), `DetailList`, `StatusTimeline`, `FileUpload`, `SearchableSelect`, date pickers. The list and how to use each is in `.claude/rules/frontend.md`.
- Pages fade in and a thin progress bar shows at the top during visits. Both switch off with reduced motion.
- One dialog for add and edit; destructive actions go behind a confirm dialog.

Toasts: the server flashes a toast and the front end shows it after the next visit:

```php
Inertia::flash('toast', ['type' => 'success', 'message' => 'Saved.']);
```

Routes in Vue come from Wayfinder, not hard-coded URLs:

```ts
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
form.submit(CategoryController.store());
```

Adding a shadcn-vue component: `npx shadcn-vue@latest add <name>`. Then check that its imports use
`lucide-vue-next` and `@/lib/utils`, and that it did not overwrite an existing component
(`git diff resources/js/components/ui`).

---

## Everyday commands

| Command | What it does |
| --- | --- |
| `composer run dev` | Server, queue, log viewer and Vite in one terminal |
| `npm run dev` | Vite only (hot reload) |
| `npm run build` | Production assets + Wayfinder route files |
| `php artisan wayfinder:generate --with-form --skip-database` | Regenerate route helpers after changing routes (Vite does this while running) |
| `php artisan migrate:fresh --seed` | Rebuild the database with seed data |
| `php artisan app:create-super-admin` | Create a Super Admin account (first account on a real server) |
| `php artisan app:reset-password <username>` | Super Admin accounts only: set a new password when locked out |
| `php artisan pail` | Watch the log live |
| `php artisan route:list` | See every route and its middleware |

---

## Tests and code checks

**Before every commit:**

```bash
composer run ci:check
```

It runs, in order: ESLint, Prettier check, `vue-tsc` type check, Larastan, Pint check, then all Pest tests.
On a fresh clone run `npm run build` first; the type check needs the generated Wayfinder files.

| Command | Checks |
| --- | --- |
| `php artisan test` | Pest tests (Unit, Feature and Arch suites) |
| `php artisan test --filter=Category` | One test file or test |
| `composer run lint` / `lint:check` | Fix / check PHP style (Pint, Laravel preset) |
| `composer run analyse` | Larastan at level max on `app/`, `database/` and `routes/` |
| `npm run lint` / `lint:check` | Fix / check JS and Vue (ESLint) |
| `npm run format` / `format:check` | Fix / check formatting (Prettier) |
| `npm run types:check` | TypeScript in Vue files |

On your PC, tests run on SQLite in memory with `RefreshDatabase`, so they never touch your database. They
also skip Vite, so a new page does not need a build before its test can pass.

GitHub runs the same `composer run ci:check` on PHP 8.3 for every push and pull request
(`.github/workflows/ci.yml`), with the tests on MySQL 8.

---

## Conventions

- **Permissions, not role names.** Write `can('categories.view')`, never `hasRole('Staff')`. Permission
  names are `<module>.<action>` in kebab-case.
- **Services only.** Business logic goes in `app/Services/<Thing>Service.php`. No `app/Actions`.
- **Thin controllers** with Form Requests for validation.
- **Pages** live in `resources/js/pages/<module-folder>/` in kebab-case folders with PascalCase files.
- **Route names** match the folder: `categories.index`.
- **UI text** in sentence case, plain words, no unexplained abbreviations.
- **shadcn-vue files** in `components/ui/` keep shadcn's own style; don't reformat them by hand.
- **Branch** `main`. **Commits** follow `.claude/rules/commit-standards.md` (`type(scope): description`) and
  never carry AI attribution lines.
- **Don't commit** `.env`, `vendor/`, `node_modules/`, or the generated `resources/js/routes` and
  `resources/js/actions` folders (all git-ignored).

---

## Adding a module

Copy the Categories example. For a new "Reports" module:

1. **Permissions:** add `reports.view` (and `reports.manage` if people change data) to
   `app/Enums/Permission.php` and `resources/js/types/permissions.ts`, give them to the right roles in
   `RolesAndPermissionsSeeder`, and run
   `php artisan db:seed --class=RolesAndPermissionsSeeder`.
2. **Migration, model, factory:** `php artisan make:model Report -mf`. Add the `LogsChanges` trait and a case in
   `AuditModule`, so changes show in the audit trail.
3. **Service:** `app/Services/ReportService.php` with the create, update and delete rules.
4. **Form Request:** `app/Http/Requests/Reports/ReportRequest.php`; `authorize()` checks the permission.
5. **Controller:** `app/Http/Controllers/ReportController.php`; each method calls the Service and returns a
   page or `back()` with a toast.
6. **Routes** in `routes/web.php`, inside the `auth` group, with `can:reports.view` / `can:reports.manage`.
7. **Page** at `resources/js/pages/reports/Index.vue`, wrapped in `AppLayout` with breadcrumbs.
8. **Menu:** add a case to `app/Enums/NavPage.php` and its icon in `resources/js/composables/useNavItems.ts`.
9. **Tests** in `tests/Feature/Reports`: an allowed role gets 200, another role gets 403, guests go to login,
   and each change works.
10. `composer run ci:check`.

---

## Removing the Categories example

Once you have your own module, delete:

- `app/Models/Category.php`, `app/Services/CategoryService.php`, `app/Http/Controllers/CategoryController.php`,
  `app/Http/Requests/Categories/`
- `database/migrations/*_create_categories_table.php`, `database/factories/CategoryFactory.php`,
  `database/seeders/CategorySeeder.php` (and its line in `DatabaseSeeder`)
- `resources/js/pages/categories/`, the Categories case in `app/Enums/NavPage.php` and its icon in `useNavItems.ts`
- the category routes in `routes/web.php`, the `categories.*` permissions in `app/Enums/Permission.php`,
  `resources/js/types/permissions.ts` and `RolesAndPermissionsSeeder`, and the Categories case in `AuditModule`
- `tests/Feature/Categories/`, and update the expected permissions in `tests/Feature/Admin/RoleManagementTest.php`

Then run `php artisan migrate:fresh --seed` and `composer run ci:check`.

---

## AI coding rules

Laravel Boost gives AI coding tools (Claude Code) the facts about this app: package versions, the database
schema, the Laravel docs for those versions, and ready-made skills for Laravel, Inertia, Wayfinder, Pest and
Tailwind. It is a dev-only package and never runs on the server.

| File | What it holds |
| --- | --- |
| `AGENTS.md` (loaded through `CLAUDE.md`) | Boost's general Laravel guidelines |
| `.claude/rules/` | Architecture and reuse, commit standards, workflow, front end, and `project.md` (fill it in per project) |
| `.claude/skills/`, `.claude/agents/` | Skills and agents for Laravel, Inertia/Vue, Vue, permissions, Tailwind, Wayfinder, testing and design |
| `.mcp.json`, `boost.json` | Boost's MCP server and settings |

`composer update` runs `php artisan boost:update`, so the guidelines and skills refresh with the packages.

## License

Open-sourced under the MIT license.
