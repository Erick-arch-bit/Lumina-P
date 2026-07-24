<?php

declare(strict_types=1);

namespace Lumina\Core;

abstract class Service
{
    protected Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    protected function beginTransaction(): void
    {
        $this->db->beginTransaction();
    }

    protected function commit(): void
    {
        $this->db->commit();
    }

    protected function rollback(): void
    {
        $this->db->rollback();
    }

    protected function transaction(callable $callback): mixed
    {
        return $this->db->transaction($callback);
    }
}
