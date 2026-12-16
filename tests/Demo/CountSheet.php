<?php

namespace OpenSuiteMod\FilamentGuidance\Tests\Demo;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class CountSheet extends Dashboard
{
    protected static ?string $title = 'Count sheet';

    public ?string $quantity = null;

    public ?string $note = null;

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Packing tape · Shelf B12')
                ->extraAttributes(['data-guidance' => 'element:shelf'])
                ->description('Open Help to try a guided count. This demonstration does not save inventory.')
                ->schema([
                    TextInput::make('quantity')->label('Units counted')->integer()->minValue(0),
                    TextInput::make('note')->label('Count note')->maxLength(120),
                    Action::make('review')->label('Review count')->action(function (): void {
                        $count = $this->validate(['quantity' => 'required|integer|min:0'])['quantity'];
                        Notification::make()->title(sprintf('Difference from 24 units: %+d', $count - 24))->send();
                    }),
                ]),
        ]);
    }
}
