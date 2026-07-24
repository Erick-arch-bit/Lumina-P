<?php

declare(strict_types=1);

namespace Lumina\Core;

use ArrayAccess;
use ArrayIterator;
use Countable;
use IteratorAggregate;
use JsonSerializable;

class Collection implements ArrayAccess, Countable, IteratorAggregate, JsonSerializable
{
    private array $items;

    public function __construct(array $items = [])
    {
        $this->items = $items;
    }

    public function all(): array
    {
        return $this->items;
    }

    public function first(): mixed
    {
        return $this->items[array_key_first($this->items)] ?? null;
    }

    public function last(): mixed
    {
        return $this->items[array_key_last($this->items)] ?? null;
    }

    public function get(string|int $key, mixed $default = null): mixed
    {
        return $this->items[$key] ?? $default;
    }

    public function set(string|int $key, mixed $value): self
    {
        $this->items[$key] = $value;
        return $this;
    }

    public function push(mixed $value): self
    {
        $this->items[] = $value;
        return $this;
    }

    public function pluck(string $column): array
    {
        return array_map(fn($item) => is_array($item) ? $item[$column] : $item->$column, $this->items);
    }

    public function pluckTo(string $key, string $value): array
    {
        $result = [];
        foreach ($this->items as $item) {
            $k = is_array($item) ? $item[$key] : $item->$key;
            $v = is_array($item) ? $item[$value] : $item->$value;
            $result[$k] = $v;
        }
        return $result;
    }

    public function map(callable $callback): self
    {
        return new self(array_map($callback, $this->items));
    }

    public function filter(?callable $callback = null): self
    {
        if ($callback === null) {
            return new self(array_filter($this->items));
        }
        return new self(array_filter($this->items, $callback));
    }

    public function reduce(callable $callback, mixed $initial = null): mixed
    {
        return array_reduce($this->items, $callback, $initial);
    }

    public function each(callable $callback): self
    {
        foreach ($this->items as $key => $item) {
            $callback($item, $key);
        }
        return $this;
    }

    public function sort(callable $callback): self
    {
        $items = $this->items;
        usort($items, $callback);
        return new self($items);
    }

    public function where(string $key, mixed $value): self
    {
        return $this->filter(fn($item) => (is_array($item) ? $item[$key] : $item->$key) === $value);
    }

    public function whereIn(string $key, array $values): self
    {
        return $this->filter(fn($item) => in_array(
            is_array($item) ? $item[$key] : $item->$key,
            $values
        ));
    }

    public function contains(mixed $value): bool
    {
        return in_array($value, $this->items, true);
    }

    public function isEmpty(): bool
    {
        return empty($this->items);
    }

    public function isNotEmpty(): bool
    {
        return !$this->isEmpty();
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function toArray(): array
    {
        return $this->items;
    }

    public function toJson(int $options = 0): string
    {
        return json_encode($this->items, $options);
    }

    public function jsonSerialize(): array
    {
        return $this->items;
    }

    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->items);
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->items[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->items[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if ($offset === null) {
            $this->items[] = $value;
        } else {
            $this->items[$offset] = $value;
        }
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->items[$offset]);
    }

    public function __debugInfo(): array
    {
        return $this->items;
    }
}
