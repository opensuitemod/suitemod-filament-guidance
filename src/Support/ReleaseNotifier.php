<?php

namespace OpenSuiteMod\FilamentGuidance\Support;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Events\DatabaseNotificationsSent;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use OpenSuiteMod\FilamentGuidance\Pages\WhatsNew;

final class ReleaseNotifier
{
    public function __construct(private readonly ReleaseCatalog $releases) {}

    public function notify(User $user): void
    {
        $release = $this->releases->latest($user);
        if ($release === null) {
            return;
        }
        $key = Filament::getCurrentPanel()->getId().':'.$release->identifier;
        if (! $this->needsDelivery($user, $key)) {
            return;
        }

        // Parallel requests can both miss the first check. Serialize only first delivery.
        $user->getConnection()->transaction(function () use ($user, $key, $release): void {
            /** @var User|null $recipient */
            $recipient = $user->newQuery()->whereKey($user->getKey())->lockForUpdate()->first();
            if (! $recipient instanceof User || ! $this->needsDelivery($recipient, $key)) {
                return;
            }

            $current = $this->releases->latest($recipient);
            if ($current?->identifier === $release->identifier) {
                $this->deliver($recipient, $key, $current);
            }
        });
    }

    private function needsDelivery(User $user, string $key): bool
    {
        if (! method_exists($user, 'notifications')) {
            return false;
        }

        $notifications = $user->notifications();
        // Laravel's default PostgreSQL migration stores notification data as text.
        if ($notifications->getQuery()->getConnection()->getDriverName() === 'pgsql') {
            return ! $notifications->whereRaw("data::jsonb->>'suitemod_release' = ?", [$key])->exists();
        }

        return ! $notifications->where('data->suitemod_release', $key)->exists();
    }

    private function deliver(User $user, string $key, Release $release): void
    {
        $notification = Notification::make()
            ->title(__('suitemod-filament-guidance::guidance.notification', ['title' => $release->title]))
            ->body($release->summary)
            ->icon('heroicon-o-newspaper')
            ->color('primary')
            ->actions([
                Action::make('viewReleaseNotes')
                    ->label(__('suitemod-filament-guidance::guidance.view'))
                    ->button()
                    ->url(WhatsNew::getUrl())
                    ->markAsRead(),
            ]);

        $message = $notification->toDatabase();
        $message->data['suitemod_release'] = $key;
        NotificationFacade::sendNow($user, $message);
        $user->getConnection()->afterCommit(fn () => DatabaseNotificationsSent::dispatch($user));
    }
}
