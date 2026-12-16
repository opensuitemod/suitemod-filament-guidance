# Check workflow coverage

Run these commands in a Laravel application that has [registered the plugin](index.md).
The scanner reads the installed panels, their providers and their named routes.
Run it in a trusted development or CI environment with the same modules enabled
as the target installation. Its inventory includes restricted guides.

## Create a guide

```sh
php artisan make:guide count-stock --title="Count stock" --route=filament.inventory.pages.count-sheet
```

This creates `app/Help/CountStockGuide.php` and
`resources/documentation/count-stock.md`. Repeat `--route` for additional
pages. Omit it for a guide that only appears in search. The command refuses to
overwrite either file or follow a symlink at either file path. If a write
fails, it removes the files it created
during that attempt. It leaves registration to the developer.

Replace the placeholder with instructions. Add the guide's summary, category,
audience and access requirements to the provider. An empty permissions list
makes a guide available to all panel users under the default policy. Review
[visibility](guides.md) before registering the provider. For a module, keep the
provider and Markdown in that module and use a package-relative content path.

## Define what the user needs to do

List tasks independently of the articles. Include actions that share a screen,
branches in a wizard, corrections and recovery from common mistakes. Give each
task a heading followed by instructions in the guide.

```markdown
## Record the quantity

Count the units on the shelf. Enter the total in Units counted and select
Review count. Check the difference against the expected stock.

## If the numbers differ

Recount the shelf and check for a transfer before reporting a difference.
```

In the Inventory panel provider, register the guide and the expected headings
on the existing plugin instance. Replace the example route with an exact page
name from `php artisan route:list`.

```php
use App\Help\CountStockGuide;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;

$panel->plugin(FilamentGuidancePlugin::make()
    ->providers([CountStockGuide::class])
    ->workflows([
        'filament.inventory.pages.count-sheet' => [
            'Record the quantity',
            'If the numbers differ',
        ],
    ]));
```

Each module can call `workflows()` on the same instance. Calls merge by route.
Keep these expectations with the module's feature definitions. Deriving them
from existing headings would hide a deleted task. Supply translated headings
when the article changes with the locale.

## Keep module tasks with their provider

For reusable modules, implement
`OpenSuiteMod\FilamentGuidance\Contracts\ProvidesWorkflows` in place of
`DocumentationProvider`. It extends the provider contract. Keep `guides()`
and add this method. Register the provider once on the existing plugin.

```php
public function workflows(): array
{
    return [
        'filament.inventory.pages.count-sheet' => [
            'count-stock' => ['Record the quantity', 'If the numbers differ'],
            'review-count' => ['Approve a discrepancy'],
        ],
    ];
}
```

The keys are exact page names, then contextual guide slugs. A section
must have readable content in the named guide. A manager's approval
instructions cannot satisfy a missing section in the clerk's guide. If
only one guide applies, declare just that guide. Reserve the panel-level
`->workflows()` form for tasks that any matching guide may document.

The scanner includes providers hidden from the current user. Keep host-only
pages in a host provider. Each page, guide and heading combination counts
once. A section shared by several screens contributes to each screen. JSON
groups `workflows` by route and guide slug. An empty slug represents a
panel-level expectation.

## Run the scanner

```sh
php artisan guidance:check
php artisan guidance:check --panel=inventory --strict
php artisan guidance:check --json
```

The first command checks every registered Guidance panel. Repeat `--panel`
to select several. JSON includes the candidate guide slugs for each page in
selection order, declared tasks, coverage counts and findings. A failed
command returns a nonzero exit code in both output formats.

- Errors include missing or unreadable articles, unfinished templates, invalid
  guide definitions, broken Help Center guide references, unusable action
  routes, unmatched contexts, invalid tours and missing task sections.
- Warnings identify unmatched pages, pages without task expectations and
  overlaps where a candidate has no named expectation. `--strict` makes these fail CI. An overlap may be
  intentional for different audiences. Check the actual guide each role sees.
- Pages are named GET routes backed by Filament page classes, including
  resource pages. The plugin's Help Center and What's New pages are excluded.
  A shared guide can reference an exact page in another installed panel.
  Only local matches count towards this panel's coverage.

The scanner checks local declarations. It does not crawl external websites,
discover every dynamic action, verify the truth of instructions or log in as
each role. A page match alone cannot establish that a task is documented.
For important tasks, follow the visible Help button, run the tour, and try a
representative question through [MCP](mcp.md) if enabled. Verify the cited
answer and repeat after revoking access.
