<?php

namespace Doppar\InertiaBridge\Tests\Support;

use Phaseolies\DI\Container;

/**
 * Minimal container so package tests can resolve request(), session() and paths without a full Doppar app.
 */
final class AppHarness extends Container
{
    /**
     * @param string $base
     */
    public function __construct(private string $base)
    {
        parent::__construct();
        @mkdir($this->base . '/public', 0775, true);
        @mkdir($this->base . '/storage/framework', 0775, true);
        self::setInstance($this);
    }

    public function basePath(string $path = ''): string
    {
        return $this->join($this->base, $path);
    }

    public function publicPath(string $path = ''): string
    {
        return $this->join($this->base . '/public', $path);
    }

    public function storagePath(string $path = ''): string
    {
        return $this->join($this->base . '/storage', $path);
    }

    public function destroy(): void
    {
        if (self::getInstance() === $this) {
            self::forgetInstance();
        }

        $this->removeDirectory($this->base);
    }

    private function join(string $root, string $path): string
    {
        $path = trim($path, '/');

        return $path === '' ? $root : $root . '/' . $path;
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        foreach (array_diff(scandir($directory) ?: [], ['.', '..']) as $item) {
            $path = $directory . '/' . $item;
            is_dir($path) ? $this->removeDirectory($path) : @unlink($path);
        }

        @rmdir($directory);
    }
}
