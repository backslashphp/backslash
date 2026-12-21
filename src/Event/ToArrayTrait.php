<?php

declare(strict_types=1);

namespace Backslash\Event;

use ReflectionClass;
use RuntimeException;

/**
 * Implements toArray() and fromArray() for an event whose properties are the parameters of its constructor, with the
 * same names, holding scalar values or arrays of scalar values. A variadic parameter is stored as an array.
 */
trait ToArrayTrait
{
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /**
     * @throws RuntimeException If a required constructor parameter has no value in the array.
     */
    public static function fromArray(array $data): EventInterface
    {
        $class = new ReflectionClass(__CLASS__);

        $args = [];
        $constructor = $class->getConstructor();
        if ($constructor) {
            foreach ($constructor->getParameters() as $parameter) {
                $paramName = $parameter->getName();
                $optional = $parameter->isOptional();
                if (!array_key_exists($paramName, $data) && !$optional) {
                    throw new RuntimeException(
                        sprintf(
                            "No payload value for the constructor argument named '%s'.",
                            $paramName,
                        ),
                    );
                }
                if (array_key_exists($paramName, $data)) {
                    if ($parameter->isVariadic()) {
                        $args = array_merge($args, $data[$paramName]);
                    } else {
                        $args[] = $data[$paramName];
                    }
                }
            }
        }

        /** @var EventInterface $object */
        $object = $class->newInstanceArgs($args);
        return $object;
    }
}
