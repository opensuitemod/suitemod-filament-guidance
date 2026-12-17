# Install Filament Guidance

Add contextual help and release notes to a Filament panel. Each panel
chooses its own content and visibility policies. This package works
without any other Suitemod package or external documentation service.

## Requirements

Use PHP `^8.5` with DOM, Laravel `^13.46.0`, Filament `^5.12.4` and Livewire
`^4.4.11`. Prepare an existing Filament panel in a disposable Laravel host.

## Try it locally

From a Git checkout, run `composer install` and `composer demo` with
PDO SQLite enabled. Open the count sheet at `http://127.0.0.1:8000/inventory`.
Enter a quantity, open the page's help button, then press Escape. Your
quantity should still be there. This development panel signs in a fictional
user automatically. Keep it on loopback.

## Install the release

In the host application, run

```sh
composer require opensuitemod/suitemod-filament-guidance:^1.0
php artisan filament:assets
```

Continue with [plugin registration](#register-the-plugin). Use the following
alternative if you want to work on the package itself.

## Install from source

Place the `suitemod-filament-guidance` checkout on `main` beside your host.
From the Laravel application directory, run:

```sh
composer config repositories.suitemod-filament-guidance path ../suitemod-filament-guidance
composer require opensuitemod/suitemod-filament-guidance:dev-main
```

## Register the plugin

In your panel provider, add this call to the existing panel configuration.

```php
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;

$panel->plugin(FilamentGuidancePlugin::make()->productName('Inventory'));
```

Use a separate plugin instance for each panel. Run `php artisan filament:assets`
to publish the stylesheet, then `php artisan route:list`
and look for the panel's `help` and `whats-new` routes. The menu entries
stay hidden with an empty guide registry and release feed.

[Create and check guides](coverage.md) in the application that owns the
workflow. To answer questions in chat, optionally
[connect a read-only MCP server](mcp.md). No chat connection is required for in-app Help.

To disable Guidance across panels, set `suitemod-filament-guidance.enabled`
to `false` before panel registration. Refresh cached configuration and
routes in the host. This also stops release delivery. To change the order
of the article groups, set `suitemod-filament-guidance.category_order`
to an array of category names. Unlisted categories follow the listed ones.

## Language and appearance

The interface follows the Laravel locale. English and Spanish labels are
included. To override a label or add another language, create
`lang/vendor/suitemod-filament-guidance/<locale>/guidance.php` in the host.
For example, a French override can return `['help' => 'Centre d’aide']`.
Keep the application's fallback locale set to a language with translations.

Providers choose the article text and files. Resolve translated titles and
paths inside `guides()` and supply a closure to `releases()` for translated
announcements. Map supported locales to trusted files. Keep slugs and release
identifiers stable across languages. Set the locale before rendering the
panel and on subsequent Livewire requests.

The interface follows the panel theme and dark mode. It needs no theme
compilation. If a guide appears unstyled, run `php artisan filament:assets`
again and verify the browser can load `filament-guidance.css`.

## Choose what to show

- [Add a guide](guides.md) with a visibility policy and contextual route.
- [Publish release notes inside a panel](releases.md) and optionally send
  database notifications.

By default, a signed-in user can read guides without permissions, role
audiences or feature requirements. Other guides stay hidden until you supply
a visibility policy. Release feeds are visible to the panel by default.
Configure release visibility separately for restricted announcements.

Keep host-specific procedures
in the host. Reusable application packages can ship their own providers,
Markdown files and metadata.
