# Architecture and reuse rules

These rules sit beside `workflow.md` and `frontend.md`. Where a Boost skill says something else, these win.

## 0. Industry standards first

- Every code choice and every recommendation follows the official docs or a recognized standard, not habit or a blog post. In order: the project's own rules, then the official docs for the installed version (Laravel, Inertia, Vue, Tailwind, shadcn-vue, Pest; use Boost's `search-docs`), then recognized standards: PER Coding Style (PHP), WCAG 2.2 AA (accessibility), OWASP ASVS and Top 10 (security).
- When you propose something new (a package, a pattern, a folder), say which doc or standard it follows. If you can't name one, say so and ask before building it.
- Prefer the framework's own way (Form Requests, Policies, Eloquent scopes, Inertia deferred props) over a custom one.
- A new dependency needs approval (see Boost's rules) and must be maintained, widely used and permissively licensed.

## 1. Look before you write

- Before writing a component, composable, helper, Service method, Form Request rule or scope, search for one that already does the job: `resources/js/components`, `resources/js/composables`, `resources/js/lib`, `resources/js/types`, `app/Services`, `app/Models` (scopes), `app/Concerns`, `app/Enums`.
- Reuse it as is, or extend it with a prop or an option. Don't copy it and change the copy.
- Ready-made pieces to use, not rebuild (the page pieces are listed under "Shared components" in `frontend.md`):
    - `Button :loading` for every save. `TableSkeleton` while a deferred prop loads.
    - `Heading` for a page title block, `InputError` under a field, `PasswordInput`, `SegmentedControl`, `TextLink`, `ThemeColorPicker`.
    - `AuditLogService` for anything the audit trail should show, `SystemSettingService` for app-wide settings.
    - `flashToast` (server toasts), `useInitials`, `useCurrentUrl`, `useDisplaySettings`, `cn()` from `lib/utils`.
    - Status, role and option lists come from `app/Enums`, never a string typed again in a controller or a page.

## 2. When to extract (rule of three)

- The second time the same thing appears, note it. The third time, extract it, and replace every copy in the same change.
- Extract on the second copy when the copy carries a business rule, a permission check, a calculation or a long block (about 15+ lines). Two copies of a rule will drift.
- Same intent, not same look: two blocks that only happen to look alike stay separate.
- Don't build a shared piece for a use that doesn't exist yet. Duplication is cheaper than the wrong abstraction.
- An extracted piece gets a clear name, typed inputs, and a test (a Pest test for PHP; the page's feature test must still pass for Vue).

## 3. Where each kind of shared code goes

| What repeats                                                                             | Where it goes                                                                                |
| ---------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------- |
| Markup used on 2+ pages of one module                                                    | `resources/js/components/<module>/` (for example `components/categories/CategoryForm.vue`) |
| Markup used across modules                                                               | `resources/js/components/`                                                                   |
| shadcn-vue primitives                                                                    | `resources/js/components/ui/` (added with the CLI only; wrap them, never edit them)          |
| Stateful or side-effect logic (filters, debounced search, polling, a form's extra state) | `resources/js/composables/use<Thing>.ts`                                                     |
| Pure functions (format a date, an amount, a reference number)                         | `resources/js/lib/<topic>.ts`                                                                |
| Shared TypeScript types for page props                                                   | `resources/js/types/`                                                                        |
| A business rule, a multi-step save, a transaction                                        | a method on `app/Services/<Thing>Service.php`                                                |
| A query used in 2+ places                                                                | a local scope on the model (`scopeActive()`), not a copied `where()` chain                   |
| One model's own data or a derived value                                                  | a model method or attribute cast                                                             |
| The same validation rule in 2+ Form Requests                                             | a Rule class in `app/Rules`, or a shared method on a base Form Request                       |
| The same page payload shape from 2+ controllers                                          | one method that builds it (a Service method or a `JsonResource` in `app/Http/Resources`)     |
| A fixed set of values (statuses, types, levels)                                          | a backed enum in `app/Enums` with a `label()` method                                         |
| Behavior shared by several models                                                        | a trait in `app/Concerns`                                                                    |
| A number that might change (a cutoff day, a grace period)                                   | `config/` or `SystemSettingService`, never a magic number in code                            |
| Who may do what                                                                          | a Policy or a permission check, written once, never copied into each controller              |

## 4. Vue components

- A page composes; it doesn't do everything. Split a page or component when it has more than one clear job, 3+ separate sections, or passes about 200 lines.
- Props down, events up. Typed props with `defineProps<{...}>()` and typed `defineEmits`. No reaching into a child's internals.
- Slots for layout pieces whose content varies (a panel with a header action), props for data.
- Composables return refs and functions with a small typed API, accept `MaybeRefOrGetter` inputs where it helps, and clean up their own listeners.
- Use Inertia's `<Form>` or `useForm` for forms, and deferred props plus `TableSkeleton` for slow lists. Don't build a second fetch layer with axios.
- No global store unless state is truly shared across pages; Inertia page props and shared props are the default source of data.

## 5. Laravel backend

- MVC plus Services only: there is no `app/Actions` folder (`tests/ArchTest.php` enforces it). If a Boost skill says "Action class", write a Service method instead.
- One Service per domain thing (`CategoryService`, `InvoiceService`), methods named for the business operation (`create()`, `approve()`). Split a Service that passes about 300 lines or mixes two domains.
- Inject dependencies through the constructor. No `app()` or `resolve()` where injection works.
- Depend on an interface only at a real boundary (a payment gateway, an AI provider, mail), so tests can swap it.
- Controllers: Form Request in, Service call, Inertia page or redirect out. No queries with business rules, no loops over models, no transactions in a controller.
- Slow or retryable work (imports, syncs, email) is a queued Job in `app/Jobs`, dispatched with `afterCommit()`. Jobs and Artisan commands call the same Service a controller does.
- No Service for a one-line save; one model's own data goes in a model method or scope.
- Fire an event only when more than one unrelated thing reacts; otherwise call the Service directly.
- Keep each class to one reason to change (SOLID's single responsibility). Prefer composition (inject a Service) over inheritance.

## 6. Tests

- Factories with states (`->inactive()`, `->archived()`) instead of building the same model by hand in each test.
- Pest datasets for the same check over many inputs (for example each role's 200 or 403).
- A setup used in 3+ test files goes in a helper in `tests/Pest.php`.
- Architecture rules that can be checked go in `tests/ArchTest.php` (Services suffix, no Actions folder, no debug calls).

## 7. Before calling it done

- Re-read your diff for copies: the same markup, the same query, the same rule in two places. Extract per section 2.
- Run `/simplify` (a built-in Claude Code review for reuse and simplification) on the diff, then `composer run ci:check`.
- For Vue work, the `vue-best-practices` skill has the detailed splitting and composable guidance. Where it and these rules differ (shadcn-vue, Inertia props, Wayfinder), these rules win.
