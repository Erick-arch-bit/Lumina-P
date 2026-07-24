<?php

declare(strict_types=1);

namespace Lumina\Core;

use PDO;

class QueryBuilder
{
    private Database $db;
    private string $table;
    private array $columns = ['*'];
    private array $wheres = [];
    private array $bindings = [];
    private array $joins = [];
    private array $orderBy = [];
    private array $groupBy = [];
    private array $having = [];
    private ?int $limit = null;
    private ?int $offset = null;
    private ?string $modelClass = null;

    public function __construct(Database $db, string $table)
    {
        $this->db = $db;
        $this->table = $table;
    }

    public function setModelClass(string $modelClass): self
    {
        $this->modelClass = $modelClass;
        return $this;
    }

    public function select(array $columns = ['*']): self
    {
        $this->columns = $columns;
        return $this;
    }

    public function addSelect(string $column): self
    {
        $this->columns[] = $column;
        return $this;
    }

    public function from(string $table): self
    {
        $this->table = $table;
        return $this;
    }

    public function join(string $table, string $first, string $operator = '=', string $second = null, string $type = 'INNER'): self
    {
        $this->joins[] = "{$type} JOIN {$table} ON {$first} {$operator} {$second}";
        return $this;
    }

    public function leftJoin(string $table, string $first, string $operator = '=', string $second = null): self
    {
        return $this->join($table, $first, $operator, $second, 'LEFT');
    }

    public function rightJoin(string $table, string $first, string $operator = '=', string $second = null): self
    {
        return $this->join($table, $first, $operator, $second, 'RIGHT');
    }

    public function where(string $column, string $operator = '=', mixed $value = null): self
    {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }

        $this->wheres[] = ['type' => 'and', 'column' => $column, 'operator' => $operator, 'value' => $value];
        $this->bindings[] = $value;
        return $this;
    }

    public function orWhere(string $column, string $operator = '=', mixed $value = null): self
    {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }

        $this->wheres[] = ['type' => 'or', 'column' => $column, 'operator' => $operator, 'value' => $value];
        $this->bindings[] = $value;
        return $this;
    }

    public function whereIn(string $column, array $values): self
    {
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $this->wheres[] = ['type' => 'and', 'column' => $column, 'operator' => 'IN', 'raw' => "{$column} IN ({$placeholders})"];
        $this->bindings = array_merge($this->bindings, $values);
        return $this;
    }

    public function whereNotIn(string $column, array $values): self
    {
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $this->wheres[] = ['type' => 'and', 'column' => $column, 'operator' => 'NOT IN', 'raw' => "{$column} NOT IN ({$placeholders})"];
        $this->bindings = array_merge($this->bindings, $values);
        return $this;
    }

    public function whereNull(string $column): self
    {
        $this->wheres[] = ['type' => 'and', 'raw' => "{$column} IS NULL"];
        return $this;
    }

    public function whereNotNull(string $column): self
    {
        $this->wheres[] = ['type' => 'and', 'raw' => "{$column} IS NOT NULL"];
        return $this;
    }

    public function whereBetween(string $column, mixed $min, mixed $max): self
    {
        $this->wheres[] = ['type' => 'and', 'raw' => "{$column} BETWEEN ? AND ?"];
        $this->bindings[] = $min;
        $this->bindings[] = $max;
        return $this;
    }

    public function whereRaw(string $sql, array $bindings = []): self
    {
        $this->wheres[] = ['type' => 'and', 'raw' => $sql];
        $this->bindings = array_merge($this->bindings, $bindings);
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $this->orderBy[] = "{$column} {$direction}";
        return $this;
    }

    public function orderByDesc(string $column): self
    {
        return $this->orderBy($column, 'DESC');
    }

    public function groupBy(array|string $columns): self
    {
        $this->groupBy = is_array($columns) ? $columns : [$columns];
        return $this;
    }

    public function having(string $column, string $operator = '=', mixed $value = null): self
    {
        $this->having[] = "{$column} {$operator} ?";
        $this->bindings[] = $value ?? $operator;
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = $limit;
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = $offset;
        return $this;
    }

    public function take(int $limit): self
    {
        return $this->limit($limit);
    }

    public function skip(int $offset): self
    {
        return $this->offset($offset);
    }

    public function page(int $page, int $perPage = 15): self
    {
        $this->limit = $perPage;
        $this->offset = ($page - 1) * $perPage;
        return $this;
    }

    public function get(): Collection
    {
        $results = $this->executeSelect();

        if ($this->modelClass !== null) {
            $items = array_map(fn($data) => $this->hydrateModel($data), $results);
        } else {
            $items = $results;
        }

        return new Collection($items);
    }

    public function first(): ?object
    {
        $this->limit(1);
        $results = $this->executeSelect();

        if (empty($results)) return null;

        $data = $results[0];

        if ($this->modelClass !== null) {
            return $this->hydrateModel($data);
        }

        return $data;
    }

    public function find(mixed $id, string $column = 'id'): ?object
    {
        return $this->where($column, $id)->first();
    }

    public function findOrFail(mixed $id, string $column = 'id'): object
    {
        $result = $this->find($id, $column);
        if ($result === null) {
            throw new \RuntimeException("No record found in {$this->table} with {$column} = {$id}");
        }
        return $result;
    }

    public function pluck(string $column): array
    {
        $this->columns = [$column];
        $results = $this->executeSelect();
        return array_map(fn($row) => (array) $row[$column], $results);
    }

    public function count(string $column = '*'): int
    {
        $this->columns = ["COUNT({$column}) as aggregate"];
        $result = $this->executeSelect();
        return (int) ($result[0]->aggregate ?? 0);
    }

    public function exists(): bool
    {
        return $this->count() > 0;
    }

    public function doesntExist(): bool
    {
        return !$this->exists();
    }

    public function max(string $column): mixed
    {
        $this->columns = ["MAX({$column}) as aggregate"];
        $result = $this->executeSelect();
        return $result[0]->aggregate ?? null;
    }

    public function min(string $column): mixed
    {
        $this->columns = ["MIN({$column}) as aggregate"];
        $result = $this->executeSelect();
        return $result[0]->aggregate ?? null;
    }

    public function sum(string $column): mixed
    {
        $this->columns = ["SUM({$column}) as aggregate"];
        $result = $this->executeSelect();
        return $result[0]->aggregate ?? null;
    }

    public function avg(string $column): mixed
    {
        $this->columns = ["AVG({$column}) as aggregate"];
        $result = $this->executeSelect();
        return $result[0]->aggregate ?? null;
    }

    public function insert(array $data): int
    {
        return $this->db->insert($this->table, $data);
    }

    public function insertGetId(array $data): int
    {
        return $this->insert($data);
    }

    public function update(array $data): int
    {
        $whereSql = $this->compileWheres();
        $bindings = $this->getBindings();

        return $this->db->update($this->table, $data, $whereSql, $bindings);
    }

    public function delete(): int
    {
        $whereSql = $this->compileWheres();
        $bindings = $this->getBindings();

        return $this->db->delete($this->table, $whereSql, $bindings);
    }

    public function truncate(): void
    {
        $this->db->query("TRUNCATE TABLE {$this->table}");
    }

    public function newQuery(): self
    {
        return new self($this->db, $this->table);
    }

    public function getBindings(): array
    {
        return $this->bindings;
    }

    public function toSql(): string
    {
        $sql = "SELECT " . implode(', ', $this->columns) . " FROM {$this->table}";

        if (!empty($this->joins)) {
            $sql .= " " . implode(' ', $this->joins);
        }

        $whereSql = $this->compileWheres();
        if ($whereSql !== '') {
            $sql .= " WHERE {$whereSql}";
        }

        if (!empty($this->groupBy)) {
            $sql .= " GROUP BY " . implode(', ', $this->groupBy);
        }

        if (!empty($this->having)) {
            $sql .= " HAVING " . implode(' AND ', $this->having);
        }

        if (!empty($this->orderBy)) {
            $sql .= " ORDER BY " . implode(', ', $this->orderBy);
        }

        if ($this->limit !== null) {
            $sql .= " LIMIT {$this->limit}";
        }

        if ($this->offset !== null) {
            $sql .= " OFFSET {$this->offset}";
        }

        return $sql;
    }

    private function executeSelect(): array
    {
        $sql = $this->toSql();
        return $this->db->fetchAll($sql, $this->bindings);
    }

    private function compileWheres(): string
    {
        if (empty($this->wheres)) return '';

        $parts = [];
        foreach ($this->wheres as $i => $where) {
            $prefix = $i === 0 ? '' : strtoupper($where['type']) . ' ';

            if (isset($where['raw'])) {
                $parts[] = "{$prefix}{$where['raw']}";
            } else {
                $parts[] = "{$prefix}{$where['column']} {$where['operator']} ?";
            }
        }

        return implode(' ', $parts);
    }

    private function hydrateModel(object $data): object
    {
        $model = new $this->modelClass();
        $model->exists(true);
        $model->fill((array) $data);
        return $model;
    }
}
