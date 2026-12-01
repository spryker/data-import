<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\DataImport\Helper;

use LogicException;
use PDO;
use Propel\Runtime\Connection\ConnectionInterface;
use Propel\Runtime\DataFetcher\DataFetcherInterface;

/**
 * Keeps the transaction state like a Propel connection, nested transactions included, without a database.
 * Only the transaction methods are supported.
 */
class PropelConnectionStub implements ConnectionInterface
{
    protected const string MESSAGE_NOT_SUPPORTED = 'The stub supports only the transaction methods.';

    protected int $transactionLevel = 0;

    protected int $commitCount = 0;

    protected ?string $name = null;

    public function inTransaction(): bool
    {
        return $this->transactionLevel > 0;
    }

    public function beginTransaction(): bool
    {
        $this->transactionLevel++;

        return true;
    }

    public function commit(): bool
    {
        $this->transactionLevel--;

        if ($this->transactionLevel === 0) {
            $this->commitCount++;
        }

        return true;
    }

    public function rollBack(): bool
    {
        $this->transactionLevel = 0;

        return true;
    }

    public function getCommitCount(): int
    {
        return $this->commitCount;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * @param int $attribute
     *
     * @throws \LogicException
     *
     * @return mixed
     */
    public function getAttribute(int $attribute)
    {
        throw new LogicException(static::MESSAGE_NOT_SUPPORTED);
    }

    /**
     * @param string|int $attribute
     * @param mixed $value
     *
     * @throws \LogicException
     *
     * @return bool
     */
    public function setAttribute($attribute, $value): bool
    {
        throw new LogicException(static::MESSAGE_NOT_SUPPORTED);
    }

    /**
     * @param string|null $name
     *
     * @throws \LogicException
     *
     * @return string|int
     */
    public function lastInsertId(?string $name = null)
    {
        throw new LogicException(static::MESSAGE_NOT_SUPPORTED);
    }

    /**
     * @param mixed $data
     *
     * @throws \LogicException
     *
     * @return \Propel\Runtime\DataFetcher\DataFetcherInterface
     */
    public function getSingleDataFetcher($data): DataFetcherInterface
    {
        throw new LogicException(static::MESSAGE_NOT_SUPPORTED);
    }

    /**
     * @param mixed $data
     *
     * @throws \LogicException
     *
     * @return \Propel\Runtime\DataFetcher\DataFetcherInterface
     */
    public function getDataFetcher($data): DataFetcherInterface
    {
        throw new LogicException(static::MESSAGE_NOT_SUPPORTED);
    }

    /**
     * @param callable $callable
     *
     * @throws \LogicException
     *
     * @return mixed
     */
    public function transaction(callable $callable)
    {
        throw new LogicException(static::MESSAGE_NOT_SUPPORTED);
    }

    /**
     * @throws \LogicException
     */
    public function exec(string $statement): int
    {
        throw new LogicException(static::MESSAGE_NOT_SUPPORTED);
    }

    /**
     * @param string $statement
     * @param array<mixed> $driverOptions
     *
     * @throws \LogicException
     *
     * @return \Propel\Runtime\Connection\StatementInterface|\PDOStatement|false
     */
    public function prepare(string $statement, array $driverOptions = [])
    {
        throw new LogicException(static::MESSAGE_NOT_SUPPORTED);
    }

    /**
     * @param string $statement
     *
     * @throws \LogicException
     *
     * @return \Propel\Runtime\DataFetcher\DataFetcherInterface|\PDOStatement|false
     */
    public function query(string $statement)
    {
        throw new LogicException(static::MESSAGE_NOT_SUPPORTED);
    }

    /**
     * @throws \LogicException
     */
    public function quote(string $string, int $parameterType = PDO::PARAM_STR): string
    {
        throw new LogicException(static::MESSAGE_NOT_SUPPORTED);
    }
}
