<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient;

/**
 * @template T
 *
 * @implements \IteratorAggregate<int, T>
 */
final readonly class Page implements \IteratorAggregate, \Countable
{
    /** @var list<T> */
    public array $items;

    /**
     * @param array<T> $items
     * @param int      $total number of items across all pages
     */
    public function __construct(array $items, public int $total)
    {
        $this->items = array_values($items);
    }

    /**
     * @return \ArrayIterator<int, T>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    public function count(): int
    {
        return \count($this->items);
    }
}
