<?php

namespace RockSymphony\Util;

use InvalidArgumentException;
use Symfony\Component\Finder\Finder as BaseFinder;
use Symfony\Component\Finder\Glob;
use Symfony\Component\Finder\SplFileInfo;

/**
 * BC adapter between the Symfony/Finder component
 * and the project codebase written for the old sfFinder class.
 */
final class Finder
{
    private BaseFinder $finder;
    private bool       $relative = false;
    private bool       $followLinks = false;
    private string     $type;

    public function __construct(string | null $type = null)
    {
        $this->finder = new BaseFinder();
        $this->finder->ignoreDotFiles(false);

        $this->type = $type ?: 'any';

        match ($type) {
            'file'      => $this->finder->files(),
            'directory' => $this->finder->directories(),
            'any', null => null, // nothing
            default     => throw new InvalidArgumentException("Unsupported type given: `$type`."),
        };
    }

    public function type(): string
    {
        return $this->type;
    }

    public static function files(): self
    {
        return new self('file');
    }

    public static function dirs(): self
    {
        return new self('directory');
    }

    public static function any(): self
    {
        return new self();
    }

    public function relative(): self
    {
        $this->relative = true;

        return $this;
    }

    public function name(array | string ...$patterns): self
    {
        foreach ($patterns as $pattern) {
            $this->finder->name($pattern);
        }

        return $this;
    }

    public function notName(array | string ...$patterns): self
    {
        foreach ($patterns as $pattern) {
            $this->finder->notName($pattern);
        }

        return $this;
    }

    public function size(array | string | int ...$sizes): self
    {
        foreach ($sizes as $size) {
            $this->finder->size($size);
        }

        return $this;
    }

    public function discard(array | string ...$patterns): self
    {
        foreach ($patterns as $pattern) {
            $this->finder->notName($pattern);
        }

        return $this;
    }

    public function prune(array | string ...$names): self
    {
        foreach ($names as $name) {
            if (is_array($name)) {
                $this->prune(...$name);
                continue;
            }

            $regex = preg_match('/^([^a-zA-Z0-9\\\\]).+\\1[ims]?$/', $name)
                ? $name
                : Glob::toRegex($name);

            $this->finder->filter(static function (SplFileInfo $file) use ($regex): bool {
                $relativePath = str_replace('\\', '/', $file->getRelativePath());
                if ($relativePath === '') {
                    return true;
                }

                foreach (explode('/', $relativePath) as $segment) {
                    if (preg_match($regex, $segment)) {
                        return false;
                    }
                }

                return true;
            });
        }

        return $this;
    }

    public function minDepth(int $depth): self
    {
        $this->finder->depth(">= {$depth}");

        return $this;
    }

    public function maxDepth(int $depth): self
    {
        $this->finder->depth("<= {$depth}");

        return $this;
    }

    public function ignoreVersionControl(bool $ignore = true): self
    {
        $this->finder->ignoreVCS($ignore);

        return $this;
    }

    public function ignoreDotFiles(bool $ignore = true): self
    {
        $this->finder->ignoreDotFiles($ignore);

        return $this;
    }

    public function followLinks(): self
    {
        $this->followLinks = true;
        $this->finder->followLinks();

        return $this;
    }

    public function sortByName(): self
    {
        $this->finder->sortByName();

        return $this;
    }

    /**
     * @param string[]|string ...$directory
     * @return string[]
     */
    public function in(array | string ...$directory): array
    {
        $files = [];

        $finder = clone $this->finder;
        $finder->ignoreUnreadableDirs(true);

        $directories = [];
        foreach ($directory as $dir) {
            foreach (is_array($dir) ? $dir : [$dir] as $candidate) {
                if ( ! is_string($candidate) || $candidate === '') {
                    continue;
                }

                $resolved = realpath($candidate);
                if (is_string($resolved) && is_dir($resolved)) {
                    $directories[] = $resolved;
                }
            }
        }

        $directories = array_values(array_unique($directories));

        if ( ! $directories) {
            return [];
        }

        foreach ($finder->in($directories) as $file) {
            if ( ! $this->followLinks && $file->isLink()) {
                continue;
            }

            $files[] = $this->relative ? $file->getRelativePathname() : $file->getPathname();
        }

        return array_values(array_unique($files));
    }
}
