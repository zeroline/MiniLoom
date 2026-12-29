<?php

namespace zeroline\MiniLoom\Tests\Autoload;

use Composer\Autoload\ClassLoader;
use FilesystemIterator;
use PhpToken;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;

final class Psr4AutoloadTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testJwtTestCanBeAutoloadedInAFreshProcess(): void
    {
        $class = 'zeroline\\MiniLoom\\Tests\\Security\\JWT\\JWTTest';
        $this->assertFalse(class_exists($class, false));
        $this->assertTrue(class_exists($class));
        $this->assertSame($class, (new ReflectionClass($class))->getName());
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testAllProjectDeclarationsFollowPsr4AndCanBeAutoloaded(): void
    {
        $root = dirname(__DIR__, 2);
        $composer = json_decode(file_get_contents($root . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        $mappings = array_merge($composer['autoload']['psr-4'] ?? [], $composer['autoload-dev']['psr-4'] ?? []);
        $this->assertNotEmpty($mappings);

        $loader = new ClassLoader();
        $directories = [];
        foreach ($mappings as $prefix => $paths) {
            foreach ((array)$paths as $path) {
                $directory = $root . '/' . rtrim($path, '/');
                $loader->addPsr4($prefix, $directory);
                $directories[$directory] = true;
            }
        }
        $this->assertSame([], $loader->getClassMap());
        $loader->register(true);
        $seen = [];
        try {
            foreach (array_keys($directories) as $directory) {
                $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
                foreach ($files as $file) {
                    if ($file->getExtension() !== 'php') {
                        continue;
                    }
                    foreach ($this->declarationsIn($file->getPathname()) as $class) {
                        $this->assertArrayNotHasKey(strtolower($class), $seen, 'Duplicate declaration: ' . $class);
                        $seen[strtolower($class)] = true;
                        $resolved = $loader->findFile($class);
                        $this->assertSame(
                            str_replace('\\', '/', $file->getPathname()),
                            $resolved === false ? false : str_replace('\\', '/', $resolved),
                            'PSR-4 path mismatch: ' . $class
                        );
                        $this->assertTrue(
                            class_exists($class) || interface_exists($class) || trait_exists($class),
                            'Cannot autoload declaration: ' . $class
                        );
                        $this->assertSame($class, (new ReflectionClass($class))->getName());
                    }
                }
            }
            $this->assertNotEmpty($seen);
        } finally {
            $loader->unregister();
        }
    }

    private function declarationsIn(string $file): array
    {
        $tokens = PhpToken::tokenize(file_get_contents($file), TOKEN_PARSE);
        $namespace = '';
        $declarations = [];
        foreach ($tokens as $index => $token) {
            if ($token->id === T_NAMESPACE) {
                $namespace = '';
                for ($next = $index + 1; isset($tokens[$next]) && !$tokens[$next]->is([';', '{']); ++$next) {
                    if (!$tokens[$next]->isIgnorable()) {
                        $namespace .= $tokens[$next]->text;
                    }
                }
            }
            if (!$token->is([T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM])) {
                continue;
            }
            $next = $index + 1;
            while (isset($tokens[$next]) && $tokens[$next]->isIgnorable()) {
                ++$next;
            }
            // Anonymous classes and ::class expressions do not declare a named symbol.
            if (isset($tokens[$next]) && $tokens[$next]->id === T_STRING) {
                $declarations[] = ($namespace === '' ? '' : $namespace . '\\') . $tokens[$next]->text;
            }
        }
        return $declarations;
    }
}
