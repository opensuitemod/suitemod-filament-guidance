# Release notes and notifications

Use What's New to describe visible changes to people using a panel.
Keep developer upgrade steps and dependency changes in the package's
own release documentation.

## Register the feed

Store the article in `resources/releases/inventory-search.md`. Add these
calls to your existing [plugin](index.md) before passing it to the panel.

```php
$plugin->releases([[
    'identifier' => 'inventory-search',
    'title' => 'Find items by stock code',
    'summary' => 'Search the item list using a stock code.',
    'published_on' => '2026-09-01',
    'content_path' => resource_path('releases/inventory-search.md'),
]])->releaseVisibility(\App\Help\InventoryReleaseVisibility::class);
```

Implement `OpenSuiteMod\FilamentGuidance\Contracts\ReleaseVisibility` in
`App\Help\InventoryReleaseVisibility`. Its `visible(Authenticatable $actor): bool`
method controls access to the panel's feed. The actor implements
`Illuminate\Contracts\Auth\Authenticatable`. Guide visibility is a separate
policy.

Each `releases()` call adds a feed. A second module can supply a lazy source
and its own `ReleaseVisibility` implementation, for example
`$plugin->releases(WarehouseNotes::all(...), WarehouseVisibility::class)`.
The panel policy applies first. Guidance skips the callback when either
policy denies access. The page and notifier use the same visible feeds.

Use unique identifiers across feeds in a panel and dates in `YYYY-MM-DD`
format. The catalog sorts releases by publication date,
newest first. Check the panel's `whats-new` route with an eligible user and
an ineligible user.

## Enable notifications only when needed

Use a host with Laravel database notifications configured. The authenticated
user must be a persisted Eloquent user with the `Notifiable` trait. Keep
the user and notifications on the same connection. On first delivery,
Guidance locks the recipient row and rechecks visibility and delivery
history before sending. Deleting a notification removes its delivery record. Register
`OpenSuiteMod\FilamentGuidance\Http\Middleware\NotifyUserOfNewReleases`
after panel authentication. In the host, configure the named routes that
should trigger the check.

```php
config()->set('suitemod-filament-guidance.notification_routes', [
    'filament.inventory.pages.dashboard',
]);
```

Notifications are stored on the recipient. A later permission change cannot
recall their title, summary or URL. Use non-sensitive wording and keep
restricted details in the article. In a multi-tenant panel, use the feed for
panel-wide news only. Notification history is keyed by panel and release,
not tenant.

The default list is empty. After a successful GET on a configured route,
the notifier rechecks
release visibility and selects the latest release. It checks the panel ID and release
identifier against stored notifications. Titles alone never suppress delivery.
Revisit the dashboard twice and verify
that the eligible account receives one notification linking to the correct
panel. Keep the same identifier when correcting a title. Give a new
announcement its own identifier.
