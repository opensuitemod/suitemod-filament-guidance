# Suitemod Filament Guidance

Give people help while they work in a Filament 5 panel. A button beside the
page heading opens the relevant Markdown guide without leaving a form.
Users can follow a guided tour across pages or highlight a single control. The
Help Center adds search and checklists. What's New collects release notes
from the modules installed in that panel.

![An editable count sheet with a guide docked beside it](docs/images/guide-drawer.png)

Each module supplies its own files and access rules. Guidance checks the
current user before loading an article, including when someone reopens a
drawer or follows a bookmark. No documentation server, content tables or
other Suitemod packages are required. Database notifications are optional.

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

The local Testbench demo uses a fictional user. It has no login or inventory
database. Keep it on loopback and stop it with Ctrl+C. To ask about the
fictional stock count from a local client, [start the optional MCP demo](docs/mcp.md#try-the-stockroom-demo-locally).

## Use in an application

- [Install and register a panel](docs/index.md) with Laravel 13 and Livewire 4.
- [Connect a page and enforce visibility](docs/guides.md) with a guide provider.
- [Add an optional tour](docs/guides.md#guide-users-through-a-page) using Filament component names.
- [Generate a guide and check coverage](docs/coverage.md) with `make:guide` and `guidance:check`.
- [Connect ChatGPT or Claude](docs/mcp.md) with an optional read-only Laravel MCP server.
- [Add release notes and optional notifications](docs/releases.md).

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

## License

Original Suitemod code and documentation in this repository are licensed under
the [MIT license](LICENSE), copyright Julian Marin. Third-party code, assets and
tools retain their respective licenses and notices.
