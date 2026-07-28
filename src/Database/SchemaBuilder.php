<?php

declare(strict_types=1);

namespace Lumina\Database;

use Lumina\Core\Database;

class SchemaBuilder
{
    private Database $db;
    private string $table = '';
    private array $columns = [];
    private string $action = 'create';

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function create(string $table): self
    {
        $this->table = $table;
        $this->action = 'create';
        return $this;
    }

    public function drop(string $table): self
    {
        $this->table = $table;
        $this->action = 'drop';
        return $this;
    }

    public function table(string $table): self
    {
        $this->table = $table;
        $this->action = 'alter';
        return $this;
    }

    public function string(string $name, int $length = 255): self
    {
        $this->columns[] = "{$name} VARCHAR({$length})";
        return $this;
    }

    public function integer(string $name, bool $autoIncrement = false): self
    {
        $col = "{$name} INTEGER";
        if ($autoIncrement) {
            $col .= ' AUTO_INCREMENT';
        }
        $this->columns[] = $col;
        return $this;
    }

    public function boolean(string $name): self
    {
        $this->columns[] = "{$name} TINYINT(1)";
        return $this;
    }

    public function text(string $name): self
    {
        $this->columns[] = "{$name} TEXT";
        return $this;
    }

    public function timestamps(): self
    {
        $this->columns[] = "created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP";
        $this->columns[] = "updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP";
        return $this;
    }

    public function build(): bool
    {
        $sql = match ($this->action) {
            'create' => $this->buildCreate(),
            'drop' => $this->buildDrop(),
            'alter' => $this->buildAlter(),
            default => throw new \RuntimeException("Unknown schema action: {$this->action}"),
        };

        return $this->db->exec($sql) !== false;
    }

    private function buildCreate(): string
    {
        $cols = implode(', ', $this->columns);
        return "CREATE TABLE {$this->table} ({$cols})";
    }

    private function buildDrop(): string
    {
        return "DROP TABLE IF EXISTS {$this->table}";
    }

    private function buildAlter(): string
    {
        $parts = array_map(fn(string $col) => "ADD {$col}", $this->columns);
        return "ALTER TABLE {$this->table} " . implode(', ', $parts);
    }
}
