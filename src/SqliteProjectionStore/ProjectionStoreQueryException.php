<?php

declare(strict_types=1);

namespace Backslash\SqliteProjectionStore;

use PDOStatement;
use RuntimeException;

/**
 * A query of the SQLite projection store failed.
 */
final class ProjectionStoreQueryException extends RuntimeException
{
    public static function forStatement(string $operation, PDOStatement $statement): self
    {
        $errorInfo = $statement->errorInfo();
        return new self(sprintf(
            'Projection store query failed while trying to %s: [%s] %s',
            $operation,
            $errorInfo[0] ?? '',
            $errorInfo[2] ?? 'unknown error',
        ));
    }
}
