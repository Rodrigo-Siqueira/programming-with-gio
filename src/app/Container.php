<?php

declare(strict_types=1);

namespace App;

use App\Exception\Container\ContainerException;
use App\Exception\Container\NotFoundException;
use Override;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;

class Container implements ContainerInterface
{
    private array $entries = [];

    #[Override]
    public function get(string $id)
    {
        if ($this->has($id)) {
            $entry = $this->entries[$id];

            if (is_callable($entry)) {
                return $entry($this);
            }

            $id = $entry;
        }

        return $this->resolve($id);
    }

    #[Override]
    public function has(string $id): bool
    {
        return isset($this->entries[$id]);
    }

    public function set(string $id, callable|string $concrete): void
    {
        $this->entries[$id] = $concrete;
    }

    public function resolve(string $id)
    {
        $reflextionClass = new ReflectionClass($id);

        if (!$reflextionClass->isInstantiable()) {
            throw new ContainerException('Class' . $id . ' is not instantiable.');
        }

        $constructor = $reflextionClass->getConstructor();

        if (!$constructor) {
            return new $id;
        }

        $parameters = $constructor->getParameters();

        if (!$parameters) {
            return new $id;
        }

        $dependencies = array_map(
            function (ReflectionParameter $param) use($id) {
                $name = $param->getName();
                $type = $param->getType();

                if (!$type) {
                    throw new ContainerException(
                        'Failed to resolve "' . $id . '" because param "' . $name .'" is missing a type hint'
                    );
                }

                if ($type instanceof ReflectionUnionType) {
                    throw new ContainerException(
                        'Failed to resolve "' . $id . '" because of union type param "' . $name . '" is missing a type hint'
                    );
                }

                if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                    return $this->get($type->getName());
                }

                throw new ContainerException(
                    'Failed to resolve "' . $id . '" because invalid param "' . $name . '" is missing a type hint'
                );
            },
            $parameters
        );

        return $reflextionClass->newInstanceArgs($dependencies);
    }
}
