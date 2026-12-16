<?php

namespace OpenSuiteMod\FilamentGuidance\Tests\Demo;

use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;

final class StockReview extends Page
{
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Stock')->tabs([
                Tab::make('Item')->schema([TextEntry::make('item')->state('Packing tape')]),
                Tab::make('Location')->key('location')->schema([
                    Action::make('prepare')->label('Prepare count')->modalSubmitAction(false)->steps([
                        Step::make('Locate')->schema([TextEntry::make('shelf')->state('B12')]),
                        Step::make('Count')->schema([
                            Action::make('sheet')->label('Open count sheet')->url(CountSheet::getUrl()),
                        ]),
                    ]),
                ]),
            ]),
        ]);
    }
}
