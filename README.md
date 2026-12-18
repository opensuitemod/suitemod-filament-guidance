# Suitemod Filament Guidance

[![Latest stable version](https://img.shields.io/packagist/v/opensuitemod/suitemod-filament-guidance.svg)](https://packagist.org/packages/opensuitemod/suitemod-filament-guidance)
[![Verify](https://github.com/opensuitemod/suitemod-filament-guidance/actions/workflows/verify.yml/badge.svg?branch=main)](https://github.com/opensuitemod/suitemod-filament-guidance/actions/workflows/verify.yml)
[![PHP line coverage](docs/images/coverage.svg)](#development-and-verification)
[![License](https://img.shields.io/packagist/l/opensuitemod/suitemod-filament-guidance.svg)](LICENSE)

Add contextual Markdown help, interactive tours and a searchable Help Center
to Filament 5. Users can keep editing a form while they read its guide.
Publish release notes by module and check for missing instructions in CI.

[Install](#install) · [Try the demo](#try-the-demo) · [Documentation](docs/index.md) · [Examples](#examples)

## Capabilities

| Feature | What you can do |
| --- | --- |
| [Contextual help](docs/guides.md) | Match a guide to a named route. Dock it beside a form or open it as a dialog on small screens. |
| [Field highlights](docs/guides.md#guide-users-through-a-page) | Point out a field, column or action from a guide and return to the same place in the article. |
| [Interactive tours](docs/guides.md#guide-users-through-a-page) | Walk through tabs, modals, wizard steps and pages. Pause and resume without clearing edits. |
| [Input checks](docs/guides.md#follow-a-user-action) | Wait for valid input or a user action before moving on. |
| [Help Center](docs/guides.md#search-and-navigation) | Search guides and check off tasks. A reader can return to their checklist after a reload. |
| [Access rules](docs/guides.md#enforce-visibility) | Choose visible content by panel, tenant and reader. Recheck access when someone follows a bookmark. |
| [Guide generation](docs/coverage.md) | Create the Markdown file and PHP provider for a page with `php artisan make:guide`. |
| [Module guides](docs/guides.md#combine-modules) | Register each module’s providers independently. Limit access to a whole group of guides. |
| [Workflow coverage](docs/coverage.md) | Declare tasks independently of articles. Fail CI when a required section disappears. |
| [Release notes](docs/releases.md) | Combine dated announcements from multiple modules in What's New. |
| [Notifications](docs/releases.md#enable-notifications-only-when-needed) | Optionally deliver the latest visible update through Laravel database notifications on selected panel routes. |
| [Read-only MCP](docs/mcp.md) | Let an authorized client search and fetch guides using the panel's visibility rules. |

No other Suitemod packages or hosted documentation service are required.
The [interface](docs/index.md#language-and-appearance) supports dark mode,
English and Spanish. Your application supplies the guides and their translations.

## Help and tours in action

The demo uses a fictional stockroom app built with Filament. The app supplies
the stock count form. Guidance opens the guide beside it, highlights the
quantity field and waits for a valid entry before the tour continues.

![A user opens Help beside a form, follows the tour to the quantity field and reviews the result without losing their edits.](docs/images/stockroom.gif)

[Open the video](https://github.com/opensuitemod/suitemod-filament-guidance/blob/main/docs/images/stockroom.mp4) · [View a full-size screenshot](docs/images/guide-drawer.png)

## Install

In an existing Filament 5 panel on PHP 8.5+ and Laravel 13, run

```sh
composer require opensuitemod/suitemod-filament-guidance:^1.0
php artisan filament:assets
```

Register the plugin in your panel provider and [create your first guide](docs/coverage.md).

```php
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;

$panel->plugin(FilamentGuidancePlugin::make()->productName('Inventory'));
```

See the [requirements and source installation](docs/index.md) for local development.

## Try the demo

Use a Git checkout with PHP 8.5 or 8.6, Composer 2 and PDO SQLite. The
Composer distribution excludes the demo and test files. From the checkout run

```sh
composer install
composer demo
```

Open [the count sheet](http://127.0.0.1:8000/inventory) and choose **Help**
beside the page heading. On small screens, tap the question mark.
Under **Show me on this page**, choose a control for a read-only preview.
Choose **Back to help** to return to the same place in the guide. To close
Help completely, use **×**, press **Escape** or click outside the preview.

For practice, choose **Start guided tour**. Enter a whole number such as
27 to enable **Next**. Try adding a note or skip it. **Done** closes the
tour. Press **Escape** to pause. The floating **Resume tour** button shows
your current step and lets you continue on this page with your edits intact.

![The guided tour highlights the quantity field](docs/images/count-tour.png)

For the interactive tour, start at [Stock Review](http://127.0.0.1:8000/inventory/stock-review).
Choose **Help → Start guided tour**. Select **Location**, open **Prepare count**
and follow the wizard to the count sheet. The tour continues when you follow
the link. Finish the tour, then select **Review count** to compare your
count with the 24 units on record. The demo saves no inventory.

Open the full guide in a new tab to try the checklist, or search for
`label leading` to find the barcode instructions. Open **What's New**
from the user menu.

The stockroom includes a movement history. Trace transfer TR-2081 from
30 rolls to 24, count 27 rolls and review the difference of +3.
Open **Trace a transfer** or **Request a recount** in the Help Center
to see the follow-up procedures.

The local Testbench demo uses a fictional user. It has no login or inventory
database. Keep it on loopback and stop it with Ctrl+C. To ask about the
fictional stock count from a local client, [start the optional MCP demo](docs/mcp.md#try-the-stockroom-demo-locally).

## Examples

### Create help for a count sheet

Use a real route from `php artisan route:list`. The example uses an Inventory panel.

```sh
php artisan make:guide count-stock --title="Count stock" --route=filament.inventory.pages.count-sheet
```

Write the procedure in `resources/documentation/count-stock.md`. Set the
audience and access rules in `app/Help/CountStockGuide.php`. Register the
generated provider on the panel's existing plugin instance.

```php
use App\Help\CountStockGuide;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;

$panel->plugin(FilamentGuidancePlugin::make()
    ->providers([CountStockGuide::class])
    ->tours()
    ->workflows([
        'filament.inventory.pages.count-sheet' => ['Record the quantity', 'If the numbers differ'],
    ]));
```

Add those two headings and their instructions, then run
`php artisan guidance:check --panel=inventory --strict`. Remove one heading
to see the check fail. It checks the declared structure. A reviewer still
needs to verify the instructions. [Full example](docs/coverage.md).

### Wait for a valid quantity

In the guide's `tours` argument, target the Filament field by its name.
Import `OpenSuiteMod\FilamentGuidance\Support\GuideStep`.

```php
tours: [
    'filament.inventory.pages.count-sheet' => [
        new GuideStep('field:quantity', 'Enter the count',
            'Count individual rolls, including loose ones.', advanceOn: 'valid'),
        new GuideStep('action:review', 'Review the difference',
            'Compare your total with the number on record.'),
    ],
],
```

See the [working inventory panel](tests/Demo/InventoryPanel.php) for the
cross-page tour, [guide definition](docs/guides.md) for permissions, and
[extended documentation](https://github.com/opensuitemod/suitemod-filament-guidance/blob/main/docs/index.md) for the released package.

![The Help Center in a stockroom panel](docs/images/help-center.png)

## Development and verification

Use the [contribution guide](https://github.com/opensuitemod/.github/blob/main/CONTRIBUTING.md)
and the [private reporting process](https://github.com/opensuitemod/.github/blob/main/SECURITY.md)
for security issues. Include the affected package versions and a small
reproduction with fictional data when reporting a bug.

```sh
composer validate --strict
composer install
composer audit --locked
composer test -- --fail-on-skipped
```

To inspect uncovered lines, download the `php-coverage-<commit>` artifact
from a successful PHP 8.5 job within seven days. Open `html/index.html` or
use `clover.xml` with an analysis tool for that same revision. This measures
PHPUnit execution of `src/`. Browser tests run separately.

To generate both reports locally with PCOV enabled, replace the test command above with

```sh
composer test -- --fail-on-skipped --coverage-text --coverage-clover coverage/clover.xml --coverage-html coverage/html
```

The line coverage badge is generated from the same Clover report as the
PHP 8.5 job. Run `php scripts/coverage-badge.php` after the coverage command
and include the refreshed SVG if the percentage changes. Browser tests and
documentation coverage are separate measures.

For browser tests use Node.js 22 or later. The tests start their own
loopback demo. Applications receive the bundled [Driver.js](https://driverjs.com/)
assets and [license](resources/driver/LICENSE) through Composer. The build
command copies the pinned distribution when maintainers update Driver.js.

```sh
npm ci --ignore-scripts
npm run build
vendor/bin/testbench guidance:check --strict
npx playwright install --with-deps chromium firefox webkit --only-shell
npm run test:browser -- --browser=all
```

Use `npm run test:browser` for a quick Chromium pass.
The [verification workflow](.github/workflows/verify.yml) checks PHPUnit
discovery with Suitemod PHP Quality and tests PHP 8.5 and 8.6. Notification
tests use in-memory SQLite. See the [changelog](CHANGELOG.md) for changes.

To refresh the walkthrough, start `composer demo` in a separate terminal
and run `node scripts/record-demo.mjs` with Chromium and FFmpeg installed.
It records the loopback panel and replaces the PNG, GIF and MP4 demo files.
Set `DEMO_PORT` if the demo uses another port.

## License

Original Suitemod code and documentation in this repository are licensed under
the [MIT license](LICENSE), copyright Julian Marin. Third-party code, assets and
tools retain their respective licenses and notices.
