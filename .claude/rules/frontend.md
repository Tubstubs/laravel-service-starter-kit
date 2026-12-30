# Frontend rules

- shadcn-vue components only. Never a bare `<button>` or ad-hoc Tailwind-only component.
- Theme colors only (the tokens in `resources/css/app.css`). Never `bg-blue-500` or a hex value in a template.
- Default look: Geist font, flat panels, generous spacing. A project can set its own design direction in `.claude/rules/project.md`; follow that when it exists.
- Color only when it means something: `success`, `warning`, `info-soft` and `destructive` for real states. Red is for errors and the final Delete button only.
- AI content (if the project has any) uses the gold `ai` token, a spark icon and the words "Suggested by AI". Nothing else is gold.
- No template look:
    - No all-caps labels, no monospace IDs, no gradients.
    - No boxed badges everywhere: a pill or box only for a real state (a status, a count). A line of details uses middle dots.
    - No row of look-alike KPI cards. Show the few numbers that matter, with what they mean.
    - Drop a label that repeats what is beside it.
    - Title Case for buttons, form and field labels, dropdown menu items, sidebar and menu links, tabs and column headers ("Add Category", "Reset to Default", "Date Created"). Follow Chicago style: keep a, an, the, and, but, or, nor, as, at, by, for, in, of, on, per, to, with lowercase unless first or last. Write the text that way; never the `capitalize` class, which capitalizes every word and only changes the look.
    - Sentence case for page titles, headings, descriptions, placeholders, toasts and screen reader labels ("Incident reports").
    - Plain words, no unexplained abbreviations. Error messages say what to fix, never a field's code name.
- Every wait shows: `Button :loading` while saving; a list loaded with deferred props shows `TableSkeleton` until it arrives. Pages fade in and the top progress bar is brand blue.
- Animate only feedback, short, and switched off by `prefers-reduced-motion`. No decorative motion.
- Light, dark and system themes all come from tokens. Check a new color pair in both.
- Page width is set once, by the layout, never by a page's own `max-w-*`: `<AppLayout width="narrow">` (about `max-w-4xl`) for forms and settings, the default `wide` (`max-w-7xl`) for tables, lists, dashboards and detail pages. Both are centred; the top bar stays full width. Settings pages (the groups in `NavGroup` and My Settings) sit in one frame in `AppSidebarLayout`: always `wide`, with the padding, the tab row and the gap to the content set there. A page inside it sets no outer width or padding; a narrow form limits only its own `max-w-4xl`, aligned left.
- Every page: one `h1`, visible focus, 44px targets for buttons, one main action per area, destructive actions behind a confirm.
- Toasts come from the server: `Inertia::flash('toast', ['type' => 'success', 'message' => 'Saved.'])`.
- Use Wayfinder-generated route helpers, never a hardcoded `/path/string`.
- Files in `resources/js/components/ui/` are shadcn-vue's; keep their style and don't reformat them by hand.
- Reuse before inventing: before adding UI, look at how existing pages do the same job and copy that. Row actions are icon-only buttons (with an `aria-label`) or the three-dots menu (`DataTableRowActions`), never text buttons. A new visual pattern needs the developer's OK first.
- Less text: no description that repeats the title, the columns or the buttons beside it. Add text only if someone would make a mistake without it (a consequence that can't be undone, a format or limit, why something is locked, "Suggested by AI"). One short sentence. A dialog that needs a description for screen readers and has nothing useful to show gets it `sr-only`.
- Design skills may critique and polish, but never change the theme tokens, fonts or layout above.

## Shared components

Reuse these before building a page piece; extend one with a prop instead of copying it. They live in `resources/js/components/shared/`. There is no gallery page: read the component and one page that uses it (`pages/categories/Index.vue` uses most of them).

- `PageHeader`: the page's one `h1`, a description, a `#status` slot beside the title and an `#actions` slot. Every page title uses it.
- `EmptyState`: `variant="empty"` (nothing yet; `#action` slot for "Add the first one") or `variant="no-results"` (nothing matches; emits `reset`). Never a hand-made empty div.
- `StatusPill`: the only pill for a state. Tones are fixed: `neutral`, `info`, `success`, `warning`, `danger`; the label is always text. Map a module's statuses to tones in one place.
- `useConfirm()` + `ConfirmDialog` (already in the app layout): `const { confirm } = useConfirm(); if (await confirm({ title, description, confirmLabel, destructive: true })) { ... }` before any delete or change that is hard to undo.
- `FormField`: label, hint and error for one control, tied with `aria-describedby` and `aria-invalid`. Bind its slot's `field`: `<FormField label="Title" :error="form.errors.title" v-slot="{ field }"><Input v-bind="field" v-model="form.title" /></FormField>`.
- `SearchableSelect`: a dropdown you can type into; one value, or `multiple`. Options are `{ value, label }`.
- `DatePicker` and `DateRangePicker`: ISO strings in and out (`2026-12-17`, `{ start, end }`); the range has "This month" and "Last month". Date helpers are in `lib/dates.ts`.
- `DataTable` (`components/shared/data-table`): every list. The controller runs `TableQueryService` on a query already limited to what the user may see, and sends `rows` (deferred, paginated) and `facets`. Columns come from `dataTableColumns<Row>()`; the column id is the sort and filter name; `meta` gives `label`, `filter` (`faceted` or `dateRange`), `mobile` and `canHide`. On phones every row is the same card, in fixed lines: `mobile: 'title'` is the strong first line (its cell's later lines are left out), `'status'` the pill beside it, `'main'` a line of normal text (two lines at most), `'detail'` an item in the one muted line (joined by middle dots, two lines at most), `'hidden'` left out; empty values are skipped. `mobileText` gives the card its own words ("12 items"; null skips it; on a `title` column it is the main line; on a `status` column it is the pill, with `mobileTone`). Set it on every list, never a page's own card. State lives only in the address (`?search=&filter[status]=a,b&filter[date]=2026-12-01..2026-12-15&sort=-date&page=2&per_page=25`). Row menus go in `#row-actions`, bulk actions in `#bulk-actions` (they get the exact ids; destructive ones use `useConfirm`).
    - `:export-url` adds the Export button; `:row-open` makes a row open a side panel.
- `EntryButton`, `EntryDetailsSheet` and `useEntryPanel()`: a read-only side panel for a row with no page of its own (`pages/categories/Index.vue`).
- `PillTabs`: tabs that are links to pages. `FormSection`: a titled part of a long form.
- `useUnsavedChanges()`: warns before someone leaves a form with changes.
- `DetailList`: a record's label and value pairs as a `<dl>`; an empty value says "Not set".
- `StatusTimeline`: a record's status steps as an ordered list: status pill, time, who, note.
- `FileUpload`: drag and drop or a button, `accept` and `maxSizeMb` checked before sending, progress from Inertia's `form.progress`. The server must still check type and size and store on the private disk.
