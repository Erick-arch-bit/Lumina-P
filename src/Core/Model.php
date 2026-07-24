<?php

declare(strict_types=1);

namespace Lumina\Core;

use JsonSerializable;

abstract class Model implements JsonSerializable
{
    protected static ?Database $db = null;
    protected string $table;
    protected string $primaryKey = 'id';
    protected array $attributes = [];
    protected array $original = [];
    protected bool $exists = false;
    protected array $fillable = [];
    protected array $guarded = ['id'];
    protected bool $timestamps = true;

    public function __construct(array $attributes = [])
    {
        $this->table = $this->table ?? $this->guessTable();
        $this->fill($attributes);
    }

    public static function setDatabase(Database $db): void
    {
        static::$db = $db;
    }

    public static function query(): QueryBuilder
    {
        $instance = new static();
        return static::$db->table($instance->table)->setModelClass(static::class);
    }

    public static function where(string $column, string $operator = '=', mixed $value = null): QueryBuilder
    {
        return static::query()->where($column, $operator, $value);
    }

    public static function orWhere(string $column, string $operator = '=', mixed $value = null): QueryBuilder
    {
        return static::query()->orWhere($column, $operator, $value);
    }

    public static function whereIn(string $column, array $values): QueryBuilder
    {
        return static::query()->whereIn($column, $values);
    }

    public static function whereNull(string $column): QueryBuilder
    {
        return static::query()->whereNull($column);
    }

    public static function orderBy(string $column, string $direction = 'ASC'): QueryBuilder
    {
        return static::query()->orderBy($column, $direction);
    }

    public static function all(): Collection
    {
        return static::query()->get();
    }

    public static function find(mixed $id): ?static
    {
        return static::query()->where((new static())->primaryKey, $id)->first();
    }

    public static function findOrFail(mixed $id): static
    {
        $result = static::find($id);
        if ($result === null) {
            throw new \RuntimeException(static::class . " not found with id {$id}");
        }
        return $result;
    }

    public static function create(array $data): static
    {
        $instance = new static($data);
        $instance->save();
        return $instance;
    }

    public static function count(): int
    {
        return static::query()->count();
    }

    public static function max(string $column): mixed
    {
        return static::query()->max($column);
    }

    public static function min(string $column): mixed
    {
        return static::query()->min($column);
    }

    public static function sum(string $column): mixed
    {
        return static::query()->sum($column);
    }

    public static function avg(string $column): mixed
    {
        return static::query()->avg($column);
    }

    public function fill(array $attributes): self
    {
        foreach ($attributes as $key => $value) {
            if ($this->isFillable($key)) {
                $this->attributes[$key] = $value;
            }
        }
        return $this;
    }

    public function forceFill(array $attributes): self
    {
        foreach ($attributes as $key => $value) {
            $this->attributes[$key] = $value;
        }
        return $this;
    }

    public function __get(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    public function __set(string $key, mixed $value): void
    {
        if ($this->isFillable($key)) {
            $this->attributes[$key] = $value;
        }
    }

    public function __isset(string $key): bool
    {
        return isset($this->attributes[$key]);
    }

    public function getAttribute(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    public function setAttribute(string $key, mixed $value): self
    {
        if ($this->isFillable($key)) {
            $this->attributes[$key] = $value;
        }
        return $this;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function getOriginal(): array
    {
        return $this->original;
    }

    public function getTable(): string
    {
        return $this->table;
    }

    public function getPrimaryKey(): string
    {
        return $this->primaryKey;
    }

    public function getKey(): mixed
    {
        return $this->attributes[$this->primaryKey] ?? null;
    }

    public function exists(bool $exists = null): bool
    {
        if ($exists !== null) {
            $this->exists = $exists;
        }
        return $this->exists;
    }

    public function isDirty(?string $key = null): bool
    {
        if ($key === null) {
            return $this->attributes !== $this->original;
        }
        return ($this->attributes[$key] ?? null) !== ($this->original[$key] ?? null);
    }

    public function save(): bool
    {
        if ($this->timestamps) {
            $this->attributes['updated_at'] = date('Y-m-d H:i:s');
        }

        if ($this->exists) {
            return $this->performUpdate();
        }

        return $this->performInsert();
    }

    public function update(array $data): bool
    {
        $this->fill($data);
        return $this->save();
    }

    public function delete(): bool
    {
        if (!$this->exists) return false;

        $key = $this->attributes[$this->primaryKey] ?? null;
        if ($key === null) return false;

        $deleted = static::query()->where($this->primaryKey, $key)->delete();
        $this->exists = false;

        return $deleted > 0;
    }

    public function refresh(): static
    {
        $key = $this->attributes[$this->primaryKey] ?? null;
        if ($key === null) return $this;

        $fresh = static::find($key);
        if ($fresh !== null) {
            $this->attributes = $fresh->getAttributes();
            $this->original = $this->attributes;
        }

        return $this;
    }

    public function toArray(): array
    {
        return $this->attributes;
    }

    public function jsonSerialize(): array
    {
        return $this->attributes;
    }

    public function fresh(): ?static
    {
        $key = $this->attributes[$this->primaryKey] ?? null;
        return $key !== null ? static::find($key) : null;
    }

    public function __debugInfo(): array
    {
        return $this->attributes;
    }

    protected function isFillable(string $key): bool
    {
        if (in_array($key, $this->guarded, true)) return false;
        if (!empty($this->fillable)) return in_array($key, $this->fillable, true);
        return true;
    }

    private function performInsert(): bool
    {
        if ($this->timestamps && !isset($this->attributes['created_at'])) {
            $this->attributes['created_at'] = date('Y-m-d H:i:s');
        }

        $id = static::query()->insert($this->attributes);
        $this->attributes[$this->primaryKey] = $id;
        $this->exists = true;
        $this->original = $this->attributes;

        return true;
    }

    private function performUpdate(): bool
    {
        $key = $this->attributes[$this->primaryKey] ?? null;
        if ($key === null) return false;

        $dirty = $this->getDirty();
        if (empty($dirty)) return true;

        static::query()->where($this->primaryKey, $key)->update($dirty);
        $this->original = $this->attributes;

        return true;
    }

    private function getDirty(): array
    {
        $dirty = [];
        foreach ($this->attributes as $key => $value) {
            if ($key !== $this->primaryKey && ($this->original[$key] ?? null) !== $value) {
                $dirty[$key] = $value;
            }
        }
        return $dirty;
    }

    private function guessTable(): string
    {
        $class = static::class;
        $parts = explode('\\', $class);
        $name = end($parts);
        $snake = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $name));
        $plural = $snake . 's';

        static $irregulars = [
            'person' => 'people', 'man' => 'men', 'child' => 'children',
            'foot' => 'feet', 'tooth' => 'teeth', 'mouse' => 'mice',
        ];

        if (isset($irregulars[strtolower($snake)])) {
            return $irregulars[strtolower($snake)];
        }

        if (str_ends_with($snake, 's') || str_ends_with($snake, 'x') ||
            str_ends_with($snake, 'ch') || str_ends_with($snake, 'sh')) {
            return $snake . 'es';
        }

        if (str_ends_with($snake, 'y') && !in_array($snake[-2] ?? '', ['a', 'e', 'i', 'o', 'u'])) {
            return substr($snake, 0, -1) . 'ies';
        }

        if (str_ends_with($snake, 'f')) {
            return substr($snake, 0, -1) . 'ves';
        }

        if (str_ends_with($snake, 'fe')) {
            return substr($snake, 0, -2) . 'ves';
        }

        return $plural;
    }
}
