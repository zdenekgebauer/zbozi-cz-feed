<?php

declare(strict_types=1);

namespace ZdenekGebauer\ZboziCzFeed;

/**
 * @see https://www.zbozi.cz/static/categories.json
 */
class Categories
{
    /**
     * @throws \RuntimeException when the file cannot be read or is not a JSON list of categories
     *
     * @return \Generator<int, string>
     */
    public function parse(string $file): \Generator
    {
        if (!is_file($file)) {
            throw new \RuntimeException('cannot open ' . $file);
        }
        try {
            $tree = json_decode((string)file_get_contents($file), true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $jsonException) {
            $message = 'invalid JSON in ' . $file . ': ' . $jsonException->getMessage();
            throw new \RuntimeException($message, 0, $jsonException);
        }
        if (!is_array($tree)) {
            throw new \RuntimeException('invalid JSON in ' . $file . ': list of categories expected');
        }
        yield from $this->walk($tree);
    }

    /**
     * @param array<mixed> $nodes
     * @return \Generator<int, string>
     */
    private function walk(array $nodes): \Generator
    {
        foreach ($nodes as $node) {
            if (!is_array($node)) {
                continue;
            }
            // only leaf categories carry an ID and a full path
            if (isset($node['id'], $node['categoryText']) && is_int($node['id']) && is_string($node['categoryText'])) {
                yield $node['id'] => trim($node['categoryText']);
            }
            if (isset($node['children']) && is_array($node['children'])) {
                yield from $this->walk($node['children']);
            }
        }
    }
}
