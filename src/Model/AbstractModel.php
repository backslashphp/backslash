<?php

declare(strict_types=1);

namespace Backslash\Model;

/**
 * A base class for models, with ModelTrait. A model is rebuilt from the events of its selection for each decision,
 * and records the events of its decisions.
 */
abstract class AbstractModel implements ModelInterface
{
    use ModelTrait;
}
