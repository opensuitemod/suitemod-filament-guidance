# Suitemod Filament Guidance

Work from the repository root. Follow the [standalone checks](README.md#development-and-verification)
using in-memory SQLite. Run `vendor/bin/phpunit tests/PackageBoundaryTest.php`
for dependency changes. Exercise a consuming panel when routing or registration changes. For drawer
or search changes, run `composer demo` and follow the [count sheet walkthrough](README.md#try-the-demo).
Check English and Spanish labels and reopen the drawer after revoking access.
Run `vendor/bin/testbench guidance:check --strict` against the demo.
Use `npm run test:browser` during development and `npm run test:browser -- --browser=all`
for changes to browser behavior after the README setup. Keep MCP optional.
Test retrieval after revoking access and never expose the scanner inventory.
Update the pinned Driver.js package and run `npm run build` to refresh its
bundled files and license. Keep application procedures in their own packages.

Keep registries, help and notifications scoped to the current panel. Applications
supply content and visibility policies. Keep host classes and business rules
out of this package. Verify that restricted guides and releases stay hidden.
Publishing, tagging and deployment require explicit approval.
