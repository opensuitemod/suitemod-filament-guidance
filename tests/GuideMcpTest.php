<?php

namespace OpenSuiteMod\FilamentGuidance\Tests;

use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Filament\PanelRegistry;
use Illuminate\Auth\GenericUser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\McpServiceProvider;
use OpenSuiteMod\FilamentGuidance\Contracts\GuidancePanelAccess;
use OpenSuiteMod\FilamentGuidance\FilamentGuidancePlugin;
use OpenSuiteMod\FilamentGuidance\Mcp\GuidanceServer;
use OpenSuiteMod\FilamentGuidance\Mcp\UseGuidancePanel;
use OpenSuiteMod\FilamentGuidance\Tests\Demo\AuthenticateDemoClient;
use OpenSuiteMod\FilamentGuidance\Tests\Demo\InventoryPanel;

final class GuideMcpTest extends TestCase
{
    private GenericUser $actor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->register(McpServiceProvider::class);
        $this->actor = new class(['id' => 45, 'allowed' => true, 'staff' => true]) extends GenericUser implements FilamentUser, HasTenants
        {
            public function canAccessPanel(Panel $panel): bool
            {
                return $this->allowed && $panel->getId() === 'inventory';
            }

            public function getTenants(Panel $panel): array
            {
                return [(new User)->forceFill(['id' => 10])];
            }

            public function canAccessTenant(Model $tenant): bool
            {
                return $tenant->getKey() === 10;
            }
        };

        $plugin = FilamentGuidancePlugin::make()->providers([new InventoryPanel($this->app)], when: fn ($actor) => $actor->staff);
        app(PanelRegistry::class)->register(Panel::make()->id('inventory')->plugin($plugin));
        Mcp::web('/mcp/help', GuidanceServer::class)->middleware(UseGuidancePanel::class.':inventory');
    }

    public function test_only_authorized_guide_content_crosses_the_http_tool_boundary(): void
    {
        Route::get('/inventory/help', fn () => '')->name('filament.inventory.pages.help');
        Route::getRoutes()->refreshNameLookups();
        $this->rpc('tools/list')->assertUnauthorized();
        $this->be($this->actor);
        $this->rpc('initialize', ['protocolVersion' => '2025-11-25'])->assertOk()->assertJsonPath('result.serverInfo.name', 'Suitemod Help');
        $tools = $this->rpc('tools/list')->assertOk()->json('result.tools');
        self::assertSame(['search', 'fetch'], array_column($tools, 'name'));
        foreach ($tools as $tool) {
            self::assertTrue($tool['annotations']['readOnlyHint']);
            self::assertFalse($tool['annotations']['destructiveHint']);
            self::assertFalse($tool['annotations']['openWorldHint']);
        }

        $search = ['name' => 'search', 'arguments' => ['query' => 'stock shelf']];
        $fetch = ['name' => 'fetch', 'arguments' => ['id' => 'count']];
        $url = url('/inventory/help?guide=count');
        $response = $this->rpc('tools/call', $search)->assertOk();
        self::assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        self::assertSame(['results' => [['id' => 'count', 'title' => 'Count stock', 'url' => $url]]], $this->payload($response));
        $guide = $this->payload($this->rpc('tools/call', $fetch));
        self::assertSame($url, $guide['url']);
        self::assertStringContainsString('Open count sheet', $guide['text']);
        self::assertStringContainsString('Review differences', $guide['text']);

        $this->actor->staff = false;
        $this->rpc('tools/call', $fetch)->assertJsonPath('result.isError', true)->assertJsonMissingPath('result.structuredContent')
            ->assertDontSee('Count stock');
        self::assertSame(['results' => []], $this->payload($this->rpc('tools/call', $search)));
        $this->actor->allowed = false;
        $this->rpc('tools/call', $fetch)->assertForbidden();
        self::assertNull(Filament::getCurrentPanel());
    }

    public function test_host_access_is_required_for_other_identities_and_cannot_override_filament_denials(): void
    {
        $this->be(new GenericUser(['id' => 45]));
        $this->rpc('tools/list')->assertForbidden();
        $this->app->instance(GuidancePanelAccess::class, new class implements GuidancePanelAccess
        {
            public function allows(Authenticatable $actor, Panel $panel): bool
            {
                return $actor->getAuthIdentifier() === 45 && $panel->getId() === 'inventory';
            }
        });
        $this->rpc('tools/list')->assertOk();
        $this->be(new GenericUser(['id' => 46]));
        $this->rpc('tools/list')->assertForbidden();
        $this->actor->allowed = false;
        $this->be($this->actor);
        $this->rpc('tools/list')->assertForbidden();
    }

    public function test_tenant_is_bound_by_the_host_and_cannot_be_selected_by_a_tool_argument(): void
    {
        Filament::getPanel('inventory')->tenant(User::class);
        Route::bind('tenant', fn ($id) => (new User)->forceFill(['id' => (int) $id]));
        Route::get('/inventory/{tenant}/help', fn () => '')->name('filament.inventory.pages.help');
        Route::getRoutes()->refreshNameLookups();
        Mcp::web('/mcp/{tenant}/help', GuidanceServer::class)
            ->middleware([SubstituteBindings::class, UseGuidancePanel::class.':inventory']);
        $this->be($this->actor);
        $params = ['name' => 'fetch', 'arguments' => ['id' => 'count', 'tenant' => 10]];
        $this->rpc('tools/call', $params)->assertForbidden();
        $this->rpc('tools/call', $params, '/mcp/11/help')->assertForbidden();
        $result = $this->payload($this->rpc('tools/call', $params, '/mcp/10/help'));
        self::assertSame(url('/inventory/10/help?guide=count'), $result['url']);
        self::assertNull(Filament::getTenant());
    }

    public function test_demo_reads_the_current_token_for_each_local_request(): void
    {
        $key = 'GUIDANCE_DEMO_MCP_TOKEN_FILE';
        $previous = getenv($key);
        $path = tempnam(sys_get_temp_dir(), 'stockroom-');
        self::assertNotFalse($path);

        try {
            putenv($key.'='.$path);
            Mcp::web('/mcp/inventory', GuidanceServer::class)->middleware([
                AuthenticateDemoClient::class, UseGuidancePanel::class.':inventory',
            ]);
            $endpoint = 'http://127.0.0.1/mcp/inventory';
            $this->rpc('tools/list', [], $endpoint)->assertUnauthorized();
            $token = bin2hex(random_bytes(32));
            file_put_contents($path, $token);
            $this->withToken($token);
            $this->rpc('tools/list', [], $endpoint)->assertOk();
            $this->withHeader('Origin', 'http://localhost');
            $this->rpc('tools/list', [], $endpoint)->assertForbidden();
            $this->withoutHeader('Origin');
            file_put_contents($path, bin2hex(random_bytes(32)));
            $this->rpc('tools/list', [], $endpoint)->assertUnauthorized();
        } finally {
            putenv($previous === false ? $key : $key.'='.$previous);
            unlink($path);
        }
    }

    private function rpc(string $method, array $params = [], string $endpoint = '/mcp/help'): TestResponse
    {
        return $this->postJson($endpoint, ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params]);
    }

    private function payload(TestResponse $response): array
    {
        $response->assertOk()->assertJsonPath('result.isError', false)->assertJsonPath('result.content.0.type', 'text');

        return json_decode($response->json('result.content.0.text'), true, flags: JSON_THROW_ON_ERROR);
    }
}
