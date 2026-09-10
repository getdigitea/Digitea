<?php
declare(strict_types=1);

namespace Digitea\Licensing;

interface InstanceIdStore
{
    public function load(): ?string;
    public function save(string $instanceId): void;
}

final class FileInstanceIdStore implements InstanceIdStore
{
    public function __construct(private readonly string $path) {}
    public function load(): ?string
    {
        if (!is_file($this->path)) return null;
        $value = trim((string) file_get_contents($this->path));
        return $value === '' ? null : $value;
    }
    public function save(string $instanceId): void
    {
        $directory = dirname($this->path);
        if (!is_dir($directory)) mkdir($directory, 0700, true);
        $temporary = $this->path . '.tmp';
        file_put_contents($temporary, $instanceId . PHP_EOL, LOCK_EX);
        @chmod($temporary, 0600);
        rename($temporary, $this->path);
    }
}
