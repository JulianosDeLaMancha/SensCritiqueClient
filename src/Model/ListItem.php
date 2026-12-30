<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Model;

final readonly class ListItem
{
    public function __construct(
        public Product $product,
        public ?int $position,
        public ?string $annotation,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(Product::fromArray($data['product']), $data['position'], $data['annotation']);
    }
}
