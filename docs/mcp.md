# Answer questions from the Help Center

A host can expose its own guides to ChatGPT, Claude or another Model Context
Protocol client. The optional Laravel MCP server provides two read-only tools.
It uses the same providers and visibility checks as Help Center. It requires
no model API key, embedding service, vector database or second copy of the guides.

The host sends matching guide titles, links and requested article text to
the connected client. Enable this only for content approved for that use.
The package registers no MCP route by default. A local demo is not a public
connector. User accounts, hosting and client plans are separate.

## Try the Stockroom demo locally

Use the source checkout with development dependencies installed. Start a
second Testbench process on loopback. The regular demo has no MCP endpoint.
These commands assume a Linux session with a private `XDG_RUNTIME_DIR`.

```sh
umask 077
demo_dir="${XDG_RUNTIME_DIR:?}/suitemod-stockroom"
mkdir -p "$demo_dir"
openssl rand -hex 32 > "$demo_dir/token"
vendor/bin/testbench filament:assets
GUIDANCE_DEMO_MCP_TOKEN_FILE="$demo_dir/token" \
  vendor/bin/testbench serve --host=127.0.0.1 --port=8010 --no-reload
```

In another terminal, use a local Streamable HTTP client with
`http://127.0.0.1:8010/mcp/inventory`. Set its Bearer token from the file.
For Claude Code save this JSON outside the repository as
`$XDG_RUNTIME_DIR/suitemod-stockroom/client.json`. Keep the variable literal.

```json
{
  "mcpServers": {
    "stockroom": {
      "type": "http",
      "url": "http://127.0.0.1:8010/mcp/inventory",
      "headers": { "Authorization": "Bearer ${STOCKROOM_TOKEN}" }
    }
  }
}
```

```sh
demo_dir="$XDG_RUNTIME_DIR/suitemod-stockroom"
STOCKROOM_TOKEN="$(cat "$demo_dir/token")" \
  claude --strict-mcp-config --mcp-config "$demo_dir/client.json"
```

Ask how many units to enter for two packs of twelve and three loose units.
Expect **27** and a link to the count guide. Ask what to do with a damaged
barcode. Expect the printed stock code including leading zeros. A payroll
question has no matching instructions. Confirm the client calls `search`
and `fetch` before citing either article.

The demo accepts a single fictional reader. It rejects browser origins,
forwarded clients and invalid tokens. Replace the token file to revoke
existing clients immediately. Stop the server with Ctrl+C. Keep this
Testbench host local. For hosted clients use an authenticated application
with individual accounts and real access checks.

## Register an authenticated endpoint

In a Laravel host with [Guidance installed](index.md), install
[Laravel MCP](https://laravel.com/docs/13.x/mcp) and prepare its routes.
Skip publishing the route file if the application already has one.

```sh
composer require laravel/mcp:^1.4
php artisan vendor:publish --tag=ai-routes
```

This example assumes an existing [Laravel Passport](https://laravel.com/docs/13.x/passport)
setup with an `api` guard, consent screen, OAuth keys and user accounts that
implement Filament's `FilamentUser`. Complete Laravel MCP's Passport setup
first. In `routes/ai.php`, register OAuth discovery once per host and pin
the endpoint to the panel ID. Replace `inventory` with the actual panel.

```php
use Laravel\Mcp\Facades\Mcp;
use Laravel\Passport\Http\Middleware\CheckToken;
use OpenSuiteMod\FilamentGuidance\Mcp\GuidanceServer;
use OpenSuiteMod\FilamentGuidance\Mcp\UseGuidancePanel;

Mcp::oauthRoutes();

Mcp::web('/mcp/inventory', GuidanceServer::class)->middleware([
    'auth:api',
    CheckToken::using('mcp:use'),
    'throttle:60,1',
    UseGuidancePanel::class.':inventory',
]);
```

The host owns token validation, client registration, consent, trusted hosts,
locale, rate limits and any extra restrictions normally applied by panel
middleware. Use the same identity provider as the panel. Match token audience
and resource to the endpoint. Configure OAuth registration according to the
host's policy. If using a different OAuth provider, keep its own discovery,
token and scope middleware in place of the Passport setup.

If your host authorizes panels outside Filament, bind
`OpenSuiteMod\FilamentGuidance\Contracts\GuidancePanelAccess` to a service
in your application provider. Implement `allows(Authenticatable $actor, Panel $panel): bool`
using the same policy as the panel on every request. Deny unknown panels
and inactive users. Without this binding, only a `FilamentUser` can enter.
When both checks apply, both must pass. The binding does not register routes
or replace authentication or tenant checks.

For a tenant panel, include `{tenant}` in the endpoint path and bind it to the
panel's tenant model before `UseGuidancePanel`. For example, register a Laravel
route model binding and put `SubstituteBindings::class` from
`Illuminate\Routing\Middleware` after authentication. Run the host's tenant
initialization and access checks too. The middleware denies unbound tenants
and checks `canAccessTenant`. Give users their specific tenant URL.
Tool arguments cannot pick a panel, tenant or user.

## Connect a client

Run `php artisan route:list --path=mcp` and check authentication discovery
and consent on an approved HTTPS host. Example endpoint
`https://app.example.org/mcp/inventory`. Use a real address reachable by
the client. Keep credentials out of the URL and chat.

- In [ChatGPT](https://developers.openai.com/plugins/deploy/connect-chatgpt/),
  add a custom MCP server in Plugins, enter the endpoint, select OAuth and
  authorize the connection. For a private host, select **Tunnel** and choose
  a [Secure MCP Tunnel](https://developers.openai.com/api/docs/guides/secure-mcp-tunnels)
  associated with your workspace. Keep per-user OAuth in place. The tunnel
  does not make the authorization server reachable by the browser.
  Check the workspace policy and
  [OAuth requirements](https://developers.openai.com/plugins/build/auth/).
- In [Claude](https://support.claude.com/en/articles/11175166-get-started-with-custom-connectors-using-remote-mcp),
  add a custom connector in Settings, enter the remote HTTPS URL on port 443
  and connect the account. A workspace owner may need to register it first.

A custom connection is specific to the installation. Marketplace publication
is separate. This package does not upload guides to a public directory.

## Verify the answers

Use [MCP Inspector](https://modelcontextprotocol.io/docs/tools/inspector)
or an approved test client. Check that anonymous requests are denied.
`tools/list` should show only `search` and `fetch` on this server.

| Tool | Input | Output |
| --- | --- | --- |
| `search` | `{"query":"stock shelf"}` | Up to ten visible matches with guide ID, title and Help Center URL |
| `fetch` | `{"id":"count-stock"}` | The guide title, visible text, checklist and URL, or an unavailable result |

The tools return JSON as text following the
[search and fetch contract](https://developers.openai.com/api/docs/mcp).
Use a few words from the task in the guide's language. All search words must
match. Fetch checks access again, including when a user knows a guide ID.
It sends article prose and checklist labels. It does not send private file
paths, role definitions, form values, checklist progress or internal tour
callbacks. Keep all user instructions in the article, even when a tour exists.

Ask how to record a count and what to do when the numbers differ. Check the
source link under the same account. Ask about an undocumented task and
confirm the assistant identifies the gap. Revoke access between calls, then
repeat both tools. A client can retain earlier responses under its own data
policy. Revocation prevents new reads.

## Extend a host

Add modules by registering their guide providers and policies with the panel.
One server handles the full panel. To compose into an existing Laravel MCP
server, include `...GuidanceServer::TOOLS` in its `$tools` list and use the same
middleware. Reserve the names `search` and `fetch` once per server. Prefer a
dedicated endpoint if another tool already owns them. Keep write operations
outside this read-only connection. Run the [coverage scanner](coverage.md)
before enabling a new module.
