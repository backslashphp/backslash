<?php

declare(strict_types=1);

namespace Backslash\Scenario;

/**
 * @deprecated Will be removed in Backslash 5.0, where events are always published in tests.
 */
enum EventPublishingMode
{
    case DETECT;
    case ALWAYS;
    case NEVER;
}
