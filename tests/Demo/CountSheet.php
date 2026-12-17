<?php

namespace OpenSuiteMod\FilamentGuidance\Tests\Demo;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Dashboard;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

final class CountSheet extends Dashboard
{
    protected static ?string $title = 'Count sheet';

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public ?string $quantity = null;

    public ?string $note = null;

    public ?int $reviewedQuantity = null;

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Packing tape · Shelf B12')
                ->icon(Heroicon::OutlinedCube)
                ->extraAttributes(['data-guidance' => 'element:shelf'])
                ->description('North warehouse · Packing supplies · Cycle count CC-1048')
                ->columns(3)
                ->schema([
                    TextEntry::make('sku')->label('Stock code')->state('PK-0048'),
                    TextEntry::make('pack')->label('Pack size')->state('12 rolls'),
                    TextEntry::make('expected')->label('On record')->state('24 units')->badge(),
                    TextInput::make('quantity')->label('Units counted')->integer()->minValue(0)
                        ->placeholder('0')->suffix('rolls'),
                    TextInput::make('note')->label('Count note')->maxLength(120)
                        ->placeholder('Explain any difference')->columnSpan(['lg' => 2]),
                    Action::make('review')->label('Review count')->action(function (): void {
                        $this->reviewedQuantity = (int) $this->validate(['quantity' => 'required|integer|min:0'])['quantity'];
                    }),
                    TextEntry::make('result')->label('Last review · Practice only')
                        ->visible(fn (): bool => $this->reviewedQuantity !== null)
                        ->state(fn (): string => sprintf('%d counted · Difference from 24 units: %+d',
                            $this->reviewedQuantity, $this->reviewedQuantity - 24))
                        ->badge()->columnSpan(['lg' => 2]),
                ]),
            Section::make('Recent movements')
                ->description('Packing tape · PK-0048 · Newest first')
                ->schema([
                    RepeatableEntry::make('movements')->hiddenLabel()
                        ->state([
                            ['date' => '12 Dec', 'event' => 'Transfer', 'reference' => 'TR-2081', 'change' => '−6', 'balance' => 24],
                            ['date' => '11 Dec', 'event' => 'Receipt', 'reference' => 'PO-3416', 'change' => '+24', 'balance' => 30],
                            ['date' => '10 Dec', 'event' => 'Dispatch', 'reference' => 'SO-7142', 'change' => '−4', 'balance' => 6],
                            ['date' => '09 Dec', 'event' => 'Dispatch', 'reference' => 'SO-7119', 'change' => '−2', 'balance' => 10],
                        ])->table([
                            TableColumn::make('Date'), TableColumn::make('Activity'),
                            TableColumn::make('Reference'), TableColumn::make('Units'), TableColumn::make('Balance'),
                        ])->schema([
                            TextEntry::make('date'),
                            TextEntry::make('event')->badge()->color(fn (string $state): string => match ($state) {
                                'Transfer' => 'warning',
                                'Receipt' => 'success',
                                default => 'info',
                            }),
                            TextEntry::make('reference'), TextEntry::make('change'), TextEntry::make('balance'),
                        ]),
                ]),
        ]);
    }
}
