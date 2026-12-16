<?php

namespace OpenSuiteMod\FilamentGuidance\Tests;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class PackageBoundaryTest extends TestCase
{
    public function test_package_dependencies_keep_applications_independent(): void
    {
        $manifest = json_decode(file_get_contents(__DIR__.'/../composer.json'), true, flags: JSON_THROW_ON_ERROR);
        $allowedSuiteModPackages = [];
        foreach (array_keys($manifest['require']) as $package) {
            self::assertTrue(
                ! str_starts_with($package, 'opensuitemod/') || in_array($package, $allowedSuiteModPackages, true),
                'Application dependency: '.$package,
            );
        }
    }

    public function test_qualified_source_references_keep_host_and_application_classes_out(): void
    {
        $allowedSuiteModNamespaces = ['OpenSuiteMod\\FilamentGuidance\\'];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../src')) as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            foreach (token_get_all(file_get_contents($file->getPathname())) as $token) {
                if (! is_array($token) || ! in_array($token[0], [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)) {
                    continue;
                }
                $reference = ltrim($token[1], '\\');
                $location = $file->getPathname().':'.$token[2].' references '.$reference;
                self::assertFalse(str_starts_with($reference, 'App\\'), $location);
                self::assertTrue(
                    ! str_starts_with($reference, 'OpenSuiteMod\\')
                        || array_any($allowedSuiteModNamespaces, fn (string $prefix): bool => str_starts_with($reference.'\\', $prefix)),
                    $location,
                );
            }
        }
    }
}
