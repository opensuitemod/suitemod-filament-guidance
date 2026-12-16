<?php

namespace OpenSuiteMod\FilamentGuidance\Tests;

use Filament\Facades\Filament;
use Filament\Notifications\DatabaseNotification;
use Filament\Notifications\Events\DatabaseNotificationsSent;
use Filament\Panel;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use OpenSuiteMod\FilamentGuidance\Contracts\ReleaseVisibility;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;
use OpenSuiteMod\FilamentGuidance\Http\Middleware\NotifyUserOfNewReleases;

final class ReleaseNotificationsTest extends TestCase
{
    private FilamentGuidancePlugin $plugin;

    private GuidanceRecipient $recipient;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'guidance_test',
            'database.connections.guidance_test' => ['driver' => 'sqlite', 'database' => ':memory:'],
        ]);
        Schema::create('guidance_recipients', function (Blueprint $table): void {
            $table->id();
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        $this->plugin = FilamentGuidancePlugin::make()->releases([[
            'identifier' => 'example-release', 'title' => 'Example release', 'summary' => 'A synthetic update.',
            'published_on' => '2026-01-01', 'content_path' => __DIR__.'/fixtures/release.md',
        ]]);
        Filament::setCurrentPanel(Panel::make()->id('notification-test')->plugin($this->plugin));
        Route::get('/updates', fn (): string => 'Updates')->name('filament.notification-test.pages.whats-new');
        Route::get('/notify', fn (): string => 'Next handler')
            ->middleware(NotifyUserOfNewReleases::class)->name('notification.trigger');
        $this->recipient = GuidanceRecipient::create();
        $this->be($this->recipient);
        Event::fake([DatabaseNotificationsSent::class]);
    }

    public function test_only_successful_configured_pages_trigger_delivery_even_with_an_unrelated_matching_title(): void
    {
        Route::get('/denied', fn () => response('', 403))
            ->middleware(NotifyUserOfNewReleases::class)->name('notification.denied');
        $this->get('/notify')->assertOk();
        config(['suitemod-filament-guidance.notification_routes' => ['notification.*']]);
        $this->get('/denied')->assertForbidden();
        self::assertFalse($this->recipient->notifications()->exists());

        $this->recipient->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => DatabaseNotification::class,
            'data' => ['title' => "What's new: Example release"],
        ]);
        $this->get('/notify')->assertOk()->assertSee('Next handler');
        self::assertSame(2, $this->recipient->notifications()->count());
        Event::assertDispatchedTimes(DatabaseNotificationsSent::class, 1);
    }

    public function test_database_delivery_and_revisiting_the_same_release_produce_one_notification(): void
    {
        config(['suitemod-filament-guidance.notification_routes' => ['notification.trigger']]);
        $this->get('/notify')->assertOk();
        $this->get('/notify')->assertOk();

        $row = $this->recipient->notifications()->sole();
        self::assertSame('notification-test:example-release', $row->data['suitemod_release']);
        self::assertSame(route('filament.notification-test.pages.whats-new'), $row->data['actions'][0]['url']);
        Event::assertDispatchedTimes(DatabaseNotificationsSent::class, 1);
    }

    public function test_feed_access_is_checked_before_loading_and_delivery_is_keyed_by_panel_and_identifier(): void
    {
        $policy = new class implements ReleaseVisibility
        {
            public bool $allowed = false;

            public function visible(Authenticatable $actor): bool
            {
                return $this->allowed;
            }
        };
        $this->app->instance($policy::class, $policy);
        Notification::fake();
        $loads = 0;
        $this->plugin->releases(function () use (&$loads): array {
            $loads++;

            return [[
                'identifier' => 'second', 'title' => 'Example release', 'summary' => 'Restricted update.',
                'published_on' => '2026-01-02', 'content_path' => __DIR__.'/fixtures/release.md',
            ]];
        }, $policy::class);
        config(['suitemod-filament-guidance.notification_routes' => ['notification.trigger']]);
        $this->get('/notify')->assertOk();
        self::assertSame(0, $loads);
        $data = Notification::sent($this->recipient, DatabaseNotification::class)->first()->data;
        self::assertSame('notification-test:example-release', $data['suitemod_release']);
        $this->recipient->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => DatabaseNotification::class, 'data' => $data,
        ]);
        $policy->allowed = true;
        $this->get('/notify')->assertOk();
        Notification::assertCount(2);
        $second = Notification::sent($this->recipient, DatabaseNotification::class)->last()->data;
        self::assertSame('notification-test:second', $second['suitemod_release']);
        $second['title'] = 'An earlier title';
        $this->recipient->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => DatabaseNotification::class, 'data' => $second,
        ]);
        $this->get('/notify')->assertOk();
        Notification::assertCount(2);
    }

    public function test_release_visibility_is_rechecked_before_delivering_a_notification(): void
    {
        $policy = new class implements ReleaseVisibility
        {
            public bool $allowed = false;

            public function visible(Authenticatable $actor): bool
            {
                return $this->allowed;
            }
        };
        $this->app->instance($policy::class, $policy);
        Notification::fake();
        $this->plugin->releaseVisibility($policy::class);
        config(['suitemod-filament-guidance.notification_routes' => ['notification.trigger']]);

        $this->get('/notify')->assertOk();
        Notification::assertNothingSent();
        $policy->allowed = true;
        $this->get('/notify')->assertOk();
        Notification::assertCount(1);
        $policy->allowed = false;
        $this->get('/notify')->assertOk();
        Notification::assertCount(1);
    }
}

final class GuidanceRecipient extends User
{
    use Notifiable;
}
