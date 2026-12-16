# Add a contextual guide

This example connects an Inventory item list to its Help Center article.
Start with the [installed plugin](index.md) and an existing `view inventory`
ability registered with Laravel's Gate.

To link to another guide in the same panel, use Markdown such as
`[Find a label](?guide=scan)`. In a drawer this opens the Help Center
in a new tab so the current form stays open. Link only to guides whose
titles are appropriate for the current audience. The destination checks
access again.

## Write the procedure

Create `resources/documentation/find-items.md` in the host. Describe what
the user can do, how to check success and how to recover from a missing
result. Keep provider setup and developer instructions in `docs/`.

## Describe where it appears

Create `app/Help/InventoryGuides.php`. Match the route pattern to a real
route from `php artisan route:list`.

```php
<?php

namespace App\Help;

use OpenSuiteMod\FilamentGuidance\Contracts\DocumentationProvider;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationGuide;

final class InventoryGuides implements DocumentationProvider
{
    public function guides(): array
    {
        return [new DocumentationGuide(
            slug: 'find-items',
            title: 'Find an item',
            category: 'Inventory',
            summary: 'Look up an item by its stock code.',
            audiences: ['Stockroom staff'],
            permissions: ['view inventory'],
            contextRoutes: ['filament.inventory.resources.items.*'],
            actionRoute: null,
            actionLabel: 'Open items',
            checklist: ['Confirm the warehouse', 'Check the stock code'],
            contentPath: resource_path('documentation/find-items.md'),
            updatedOn: '2026-09-01',
        )];
    }
}
```

When several visible guides match a route, the first guide supplies the
header button. Configured categories come first in the panel's category
order. Within each priority, lower numeric `sort` values come first,
including negative values. Titles break ties. Narrow route patterns help
avoid overlapping guides.

On wide screens the guide docks beside the form so users can
keep editing. On smaller screens it opens as a dialog. Minimize it to
restore the guide later on the same page. The full guide opens in a new tab and includes the
checklist and action. An `actionRoute` must accept GET and work without record
parameters. Guidance supplies the current Filament tenant for a `{tenant}`
parameter. Your visibility policy must check access in that tenant.
Guidance hides links that cannot be generated, including inaccessible
Filament pages and resources. Authorize the destination itself as well.
With no match, the header opens the Help Center. If the user has no
visible guides, the help links disappear.

Use package-relative paths for content shipped by a library. A slug must be
unique in one panel, even when several providers supply guides. Another panel
can reuse it. Use lowercase letters, digits, hyphens and underscores, starting
with a letter or digit. Omit `updatedOn` if there is no verified update date.

A checklist remembers progress in the current browser for that panel, guard,
tenant and user. Editing the article or its checklist starts a new version. The
article remains usable if browser storage is blocked.

## Guide users through a page

Enable `->tours()` on the panel's existing Guidance plugin and run
`php artisan filament:assets` after upgrading. The package serves Driver.js
locally and loads its script when a user requests a tour or a single highlight.
No frontend build or database migration is required in the application.

For example, if the Inventory edit page has a field named `sku` and an
action named `save`, import `OpenSuiteMod\FilamentGuidance\Support\GuideStep`
and add this named argument to the guide above.

```php
tours: [
    'filament.inventory.resources.items.edit' => [
        new GuideStep('field:sku', 'Check the stock code', 'Compare the code with the shelf label.'),
        new GuideStep('action:save', 'Save the item', 'Review your changes before saving.',
            when: fn ($actor) => $actor->can('update inventory')),
    ],
],
```

The first matching tour pattern supplies the steps for the current page.
The page must also match the guide's `contextRoutes`.
Use distinct targets and plain text. Users can select **Start guided tour**
or choose one control under **Show me on this page**. A tour never fills
fields, clicks the action or marks a checklist complete. **Done** closes
Help.

From an individual highlight, choose **Back to help** to reopen the guide
at the same scroll position and return focus to the selected control in the
list. The server checks access again before showing the guide. **×**,
**Escape** and clicking outside close Help without leaving a shortcut.

Press **Escape** or close a multi-step tour to pause. **Resume tour** shows
the current position, such as **Step 2 of 5**. The ring counts only earlier
steps. Resuming checks access and finds the control by name. If a required
field was cleared, the tour returns to it. If the paused control is no
longer available, Help opens with the current guide or an access notice.
Dismiss the shortcut or reopen Help to start over. A pause lasts only on
the current page and disappears on reload.

| Target | How the plugin finds it |
|---|---|
| `field:sku` | The wrapper of a Filament field such as `TextInput::make('sku')` |
| `action:save` | A Filament action such as `Action::make('save')` |
| `column:sku` | The table header for `TextColumn::make('sku')` |
| `entry:quantity` | The infolist wrapper for `TextEntry::make('quantity')` |
| `tab:stock` | The visible button for `Tab::make('Stock')->key('stock')` |
| `element:shelf` | A custom element with `data-guidance="element:shelf"` |

When adding custom attributes to a field wrapper, action, column header
or entry wrapper, pass `merge: true` to preserve the automatic tag.
Use an explicit element for custom markup. Names can contain
letters, digits, dots, hyphens and underscores. For repeated fields the first
visible match is highlighted. Missing controls are skipped.

The server checks the current provider, guide and step visibility again
when starting or resuming a tour or highlighting a control. Use `when` to withhold
restricted instructions. Hiding a control in the browser does not protect
its instructions. Continue to authorize every operation in the application.

## Follow a user action

Choose how each step advances. Individual highlights always stay read-only.
The panel announces when the current tour requires input.

| Intent | GuideStep option | What the user does |
|---|---|---|
| Explain a control | Omit `advanceOn` | Read, then choose **Next** or **Done**. |
| Offer practice | `advanceOn: 'change'` | Change the field or skip it with **Next**. |
| Reveal another control | `advanceOn: 'click'` | Select the highlighted tab, modal opener or wizard button. |
| Require a value | `advanceOn: 'valid'` | Enter or keep a valid value, then choose **Next** or **Done**. |

Use required input only when the task depends on it. A required Filament
field can still have an informational step. Use a native input, textarea,
select or choice group inside a `field:` wrapper. The tour checks for a
nonblank value or checked choice, browser constraints such as `min` and
`step`, and visible validation state marked with `aria-invalid`. Zero is
a value. Typing does not advance the tour. Keep server validation and
authorization in the application. Use read-only guidance for custom widgets
that do not expose a native value and for actions that save or delete records.

For an item list with a **Create** link, use two route entries in the same
guide. The create form has a Stock tab with a quantity field and a note.

```php
tours: [
    'filament.inventory.resources.items.index' => [
        new GuideStep('column:sku', 'Check the code', 'Look for an existing item first.'),
        new GuideStep('action:create', 'Add an item', 'Select Create to continue.',
            when: fn ($actor) => $actor->can('create inventory'),
            nextRoute: 'filament.inventory.resources.items.create'),
    ],
    'filament.inventory.resources.items.create' => [
        new GuideStep('tab:stock', 'Open Stock', 'Select Stock to see the opening quantity.',
            advanceOn: 'click'),
        new GuideStep('field:quantity', 'Opening quantity', 'Enter a whole number of units, including zero.',
            advanceOn: 'valid', deferred: true),
        new GuideStep('field:note', 'Add a note', 'Record anything that might explain a difference.',
            advanceOn: 'change', deferred: true),
        new GuideStep('action:create', 'Review the item', 'Check the count before saving.'),
    ],
],
```

- Optional steps advance on the browser's `change` event. For text inputs,
  this usually happens when the user leaves the field after editing it.
- Set `deferred: true` on controls that appear after an interaction.
  The tour waits up to four seconds for each one. If it never appears,
  the tour ends and the user can restore Help. Individual highlights
  only list visible controls and never advance to another page.
- In a Filament modal, **Escape** pauses the tour and leaves the form open.
  Closing the modal clears its resume shortcut.
  **Back** is available only while the previous control remains reachable.
- Set `nextRoute` on the last step only. The user follows an existing
  same-origin link in the same tab. Give its exact route name, including
  the panel ID. Both pages must open the same guide from the header.
  The destination checks access again. Normal links still work if
  session storage is blocked.

Continuation uses a single-use browser session entry with the destination
path and query, route name, scope and a 30-second expiry. The scope covers
the guide, panel, guard, tenant and account. Use ordinary application URLs
without sensitive query values. The tour stores no form values.

## Enforce visibility

Create `app/Help/InventoryVisibility.php`. This example checks only the
declared permissions. If your application uses feature flags or restricted
role audiences, check those here too. Audience labels alone grant no access.

```php
<?php

namespace App\Help;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use OpenSuiteMod\FilamentGuidance\Contracts\DocumentationVisibility;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationGuide;

final class InventoryVisibility implements DocumentationVisibility
{
    public function visible(DocumentationGuide $guide, Authenticatable $actor): bool
    {
        if ($guide->feature !== null || $guide->roleAudiences !== []) {
            return false;
        }

        return $guide->permissionsSatisfiedBy(
            fn ($permission) => Gate::forUser($actor)->allows($permission),
        );
    }
}
```

`PermissionMatch::Any` is the default. Set `permissionMatch` to
`PermissionMatch::All` when every listed permission is required. A guide
with an empty permissions list passes this check.

Replace the plugin registration in the panel provider with the following.

```php
use App\Help\InventoryGuides;
use App\Help\InventoryVisibility;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;

$plugin = FilamentGuidancePlugin::make()
    ->productName('Inventory')
    ->providers([InventoryGuides::class])
    ->visibility(InventoryVisibility::class);

$panel->plugin($plugin);
```

### Recheck grants after a role change

For Eloquent users with loaded role or permission relationships, supply a
resolver as the second argument to `visibility()`. In this host example,
configure the plugin before registering it with the panel.

```php
$plugin->visibility(
    InventoryVisibility::class,
    resolveActor: static fn (\App\Models\User $actor) => $actor->fresh(),
);
```

The registry resolves the current account once per lookup before provider
conditions and article checks. Returning `null` hides all guides. Keep
release visibility independent and recheck the account in the release policy.

## Combine modules

Call `providers()` again on the same plugin to add another module. For
example, a host with a warehouse module can restrict the whole group before
loading its guides. The panel policy still checks each article.

```php
$plugin->providers(
    [WarehouseGuides::class],
    when: fn ($actor): bool => Gate::forUser($actor)->allows('enter warehouse'),
);
```

Here `$plugin` is the instance registered above. Import the host's
`WarehouseGuides` and `Illuminate\Support\Facades\Gate` in the panel provider.
For display, call `$registry->visibleTo($actor)` on an instance of
`OpenSuiteMod\FilamentGuidance\Support\DocumentationRegistry`. Reserve `all()` and `allRegistered()` for maintenance tools.

## Search and navigation

A search checks only guides the current user may read. All words must match,
in any order. A title match comes first, followed by metadata such as the
summary and checklist, then Markdown body text. Use familiar task names in
titles. Search does not need a database, an index build or a network service.

## Verify the direct link

With an authorized account, open the items page and follow contextual help.
For a panel mounted at `/inventory`, the article is also available at
`/inventory/help?guide=find-items`. Revoke the ability and open the same link.
The article should disappear from both the direct view and search results.
Reopen the drawer on a page loaded before revocation. It must also refuse
to show the article.
Check the underlying item resource independently.
