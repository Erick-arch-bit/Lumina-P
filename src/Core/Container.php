<?php

declare(strict_types=1);

namespace Lumina\Core;

use ReflectionClass;
use Closure;

class Container
{
    private array $bindings = [];
    private array $instances = [];

    public function set(string $abstract, Closure|string|null $concrete = null): self
    {
        $this->bindings[$abstract] = $concrete ?? $abstract;
        return $this;
    }

    public function singleton(string $abstract, Closure|string|null $concrete = null): self
    {
        $this->bindings[$abstract] = $concrete ?? $abstract;
        $this->instances[$abstract] = null;
        return $this;
    }

    public function instance(string $abstract, object $instance): self
    {
        $this->instances[$abstract] = $instance;
        return $this;
    }

    public function get(string $abstract): mixed
    {
        if (array_key_exists($abstract, $this->instances)) {
            if ($this->instances[$abstract] === null) {
                $this->instances[$abstract] = $this->resolve($abstract);
            }
            return $this->instances[$abstract];
        }

        if (!array_key_exists($abstract, $this->bindings)) {
            return $this->resolve($abstract);
        }

        return $this->resolve($abstract);
    }

    public function has(string $abstract): bool
    {
        return isset($this->bindings[$abstract]) || isset($this->instances[$abstract]);
    }

    private function resolve(string $abstract): mixed
    {
        $concrete = $this->bindings[$abstract] ?? $abstract;

        if ($concrete instanceof Closure) {
            return $concrete($this);
        }

        $reflection = new ReflectionClass($concrete);

        if (!$reflection->isInstantiable()) {
            throw new \RuntimeException("Class {$concrete} is not instantiable");
        }

        $constructor = $reflection->getConstructor();

        if ($constructor === null) {
            return $reflection->newInstance();
        }

        $parameters = $constructor->getParameters();
        $dependencies = [];

        foreach ($parameters as $parameter) {
            $type = $parameter->getType();
            if ($type === null || $type->isBuiltin()) {
                if ($parameter->isDefaultValueAvailable()) {
                    $dependencies[] = $parameter->getDefaultValue();
                } else {
                    throw new \RuntimeException("Cannot resolve parameter \${$parameter->getName()} of {$concrete}");
                }
            } else {
                $dependencies[] = $this->get($type->getName());
            }
        }

        return $reflection->newInstanceArgs($dependencies);
    }
}
