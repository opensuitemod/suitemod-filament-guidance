<?php

namespace OpenSuiteMod\FilamentGuidance\Tests\Demo;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

final class StockReview extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCube;

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Stock')->tabs([
                Tab::make('Item')->columns(3)->schema([
                    TextEntry::make('item')->state('Packing tape'),
                    TextEntry::make('sku')->label('Stock code')->state('PK-0048'),
                    TextEntry::make('unit')->label('Pack size')->state('12 rolls'),
                    TextEntry::make('location')->state('North warehouse'),
                    TextEntry::make('category')->state('Packing supplies'),
                    TextEntry::make('cycle')->label('Cycle count')->state('CC-1048')->badge(),
                ]),
                Tab::make('Location')->key('location')->schema([
                    TextEntry::make('warehouse')->state('North warehouse · Aisle B · Shelf B12'),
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
