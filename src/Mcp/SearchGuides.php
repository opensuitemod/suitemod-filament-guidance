<?php

namespace OpenSuiteMod\FilamentGuidance\Mcp;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use OpenSuiteMod\FilamentGuidance\Pages\HelpCenter;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationGuide;
use OpenSuiteMod\FilamentGuidance\Support\DocumentationRegistry;

#[IsReadOnly, IsDestructive(false), IsOpenWorld(false)]
final class SearchGuides extends Tool
{
    protected string $name = 'search';

    protected string $description = 'Search visible Help Center guides by a few task keywords. All words must match. Try fewer words on no results. Fetch a result before answering.';

    public function schema(JsonSchema $schema): array
    {
        return ['query' => $schema->string()->max(160)->required()];
    }

    public function handle(Request $request, DocumentationRegistry $registry): Response
    {
        $input = $request->validate(['query' => ['required', 'string', 'max:160']]);
        $results = $registry->search(UseGuidancePanel::actor(), $input['query'])->take(10)
            ->map(fn (DocumentationGuide $guide) => [
                'id' => $guide->slug, 'title' => $guide->title,
                'url' => HelpCenter::getUrl(['guide' => $guide->slug]),
            ]);

        return Response::json(['results' => $results->values()->all()]);
    }
}
