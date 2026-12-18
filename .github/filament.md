# Guidance for Filament 5

Give users help beside the form they’re editing. Write the instructions in
Markdown, connect them to a page and choose who can read them. Add
interactive tours, searchable guides, checklists and release notes to your panel.

## Features

- **Contextual help.** Dock the guide beside a form on desktop. On small screens, open a dialog and return to the same draft.
- **Field highlights.** Point out a single field or action without asking the user to complete a tour.
- **Interactive tours.** Follow tabs, modals, wizards and page changes. Wait for input, pause a step and resume it.
- **Help Center.** Search articles and check off tasks. Progress stays in the reader’s browser.
- **Access rules.** Filter guides by panel and reader. Recheck access when a user opens a saved link.
- **Guide generation.** Run `php artisan make:guide` to create a Markdown file and provider for a page.
- **Module guides.** Keep help with each module and [set visibility for a group of guides](https://github.com/opensuitemod/suitemod-filament-guidance/blob/main/docs/guides.md#combine-modules).
- **Workflow checks.** Use an Artisan command to flag missing task sections in CI.
- **Release notes.** Combine module updates in What's New.
- **Notifications.** Deliver the latest visible announcement through [optional Laravel database notifications](https://github.com/opensuitemod/suitemod-filament-guidance/blob/main/docs/releases.md#enable-notifications-only-when-needed).
- **Optional MCP integration.** Allow read-only search and retrieval under the same guide visibility rules.

English and Spanish interface labels, dark mode and locally served tour assets
are included. The plugin works independently of other Suitemod packages.

## Help and tours in action

The demo uses a fictional stockroom app built with Filament. The app supplies
the stock count form. Guidance opens the guide beside it, highlights the
quantity field and waits for a valid entry before the tour continues.

![A user opens Help beside a form, follows the tour to the quantity field and reviews the result without losing their edits.](https://raw.githubusercontent.com/opensuitemod/suitemod-filament-guidance/main/docs/images/stockroom.gif)

[Watch the walkthrough](https://github.com/opensuitemod/suitemod-filament-guidance/blob/main/docs/images/stockroom.mp4) · [Try the local demo](https://github.com/opensuitemod/suitemod-filament-guidance#try-the-demo) · [Read the manual](https://github.com/opensuitemod/suitemod-filament-guidance/blob/main/docs/index.md)

## Install

Use PHP 8.5+, Laravel 13, Livewire 4 and Filament 5.
[Check the exact minimum versions](https://github.com/opensuitemod/suitemod-filament-guidance/blob/main/docs/index.md#requirements).

```sh
composer require opensuitemod/suitemod-filament-guidance:^1.0
php artisan filament:assets
```

## Example · Help on a count sheet

Replace the route with your Filament page name from `php artisan route:list`.

```sh
php artisan make:guide count-stock --title="Count stock" --route=filament.inventory.pages.count-sheet
```

Write the instructions in `resources/documentation/count-stock.md`.
Set the [access rules](https://github.com/opensuitemod/suitemod-filament-guidance/blob/main/docs/guides.md#enforce-visibility)
in the generated provider. Register it in your panel.

```php
use App\Help\CountStockGuide;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;

$panel->plugin(FilamentGuidancePlugin::make()
    ->providers([CountStockGuide::class])
    ->tours());
```

Open the count sheet as an authorized user. Enter a number, open Help,
then press Escape. The number should still be there.

## Example · Wait for a valid count

In the [guide definition](https://github.com/opensuitemod/suitemod-filament-guidance/blob/main/docs/guides.md#guide-users-through-a-page),
import `OpenSuiteMod\FilamentGuidance\Support\GuideStep` and add these tour steps.

```php
tours: [
    'filament.inventory.pages.count-sheet' => [
        new GuideStep('field:quantity', 'Enter the count',
            'Count individual rolls, including loose ones.', advanceOn: 'valid'),
        new GuideStep('action:review', 'Review the difference',
            'Compare your count with the number on record.'),
    ],
],
```

[See the working panel](https://github.com/opensuitemod/suitemod-filament-guidance/blob/main/tests/Demo/InventoryPanel.php)
for a tour that opens a wizard and continues on the next page.

## More examples

- [Check required instructions in CI](https://github.com/opensuitemod/suitemod-filament-guidance/blob/main/docs/coverage.md)
- [Publish release notes and notifications](https://github.com/opensuitemod/suitemod-filament-guidance/blob/main/docs/releases.md)
- [Connect a read-only MCP client](https://github.com/opensuitemod/suitemod-filament-guidance/blob/main/docs/mcp.md)

![Stockroom Help Center with a checklist in progress](https://raw.githubusercontent.com/opensuitemod/suitemod-filament-guidance/main/docs/images/help-center.png)
