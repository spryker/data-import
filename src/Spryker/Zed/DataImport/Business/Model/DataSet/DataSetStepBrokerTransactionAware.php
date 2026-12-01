<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\DataImport\Business\Model\DataSet;

use Propel\Runtime\Propel;
use Spryker\Zed\DataImport\Business\Exception\DataSetBrokerTransactionFailedException;
use Spryker\Zed\DataImport\Business\Exception\TransactionException;
use Spryker\Zed\DataImport\Business\Model\Publisher\DataImporterPublisher;
use Spryker\Zed\DataImport\Dependency\Propel\DataImportToPropelConnectionInterface;
use Throwable;

class DataSetStepBrokerTransactionAware extends DataSetStepBroker implements DataSetStepBrokerTransactionAwareInterface
{
    protected const int MEMORY_CLEAR_THRESHOLD = 1000;

    /**
     * @var \Spryker\Zed\DataImport\Dependency\Propel\DataImportToPropelConnectionInterface
     */
    protected $propelConnection;

    /**
     * @var int|null
     */
    protected $bulkSize;

    /**
     * @var int
     */
    protected $count = 0;

    /**
     * @param \Spryker\Zed\DataImport\Dependency\Propel\DataImportToPropelConnectionInterface $propelConnection
     * @param int|null $bulkSize
     */
    public function __construct(DataImportToPropelConnectionInterface $propelConnection, $bulkSize = null)
    {
        $this->propelConnection = $propelConnection;
        $this->bulkSize = $bulkSize;
    }

    /**
     * @param \Spryker\Zed\DataImport\Business\Model\DataSet\DataSetInterface $dataSet
     *
     * @throws \Spryker\Zed\DataImport\Business\Exception\DataSetBrokerTransactionFailedException
     *
     * @return void
     */
    public function execute(DataSetInterface $dataSet)
    {
        $this->beforeDataSetExecution();

        try {
            parent::execute($dataSet);
        } catch (Throwable $exception) {
            $rolledBackRowsCount = $this->count;
            $this->rollbackTransaction();

            throw new DataSetBrokerTransactionFailedException($rolledBackRowsCount, $exception->getMessage(), (int)$exception->getCode(), $exception);
        }

        $this->afterDataSetExecution();
    }

    protected function rollbackTransaction(): void
    {
        $this->propelConnection->rollBack();
        $this->count = 0;
    }

    /**
     * @return void
     */
    protected function beforeDataSetExecution()
    {
        if ($this->count === 0 && !$this->propelConnection->inTransaction()) {
            $this->propelConnection->beginTransaction();
        }

        if (!$this->bulkSize || ($this->count === $this->bulkSize)) {
            $this->count = 0;
        }
    }

    /**
     * @throws \Spryker\Zed\DataImport\Business\Exception\TransactionException
     *
     * @return void
     */
    protected function afterDataSetExecution()
    {
        $this->count++;

        if (!$this->propelConnection->inTransaction()) {
            throw new TransactionException('There is no opened transaction.');
        }

        if (!$this->bulkSize || $this->bulkSize === $this->count) {
            $this->propelConnection->endTransaction();
            $this->count = 0;
            $this->clearMemory();
            $this->triggerCommittedEvents();
        }

        if ($this->count % static::MEMORY_CLEAR_THRESHOLD === 0) {
            $this->clearMemory();
        }
    }

    public function endOpenTransaction(): void
    {
        if ($this->count === 0 || !$this->propelConnection->inTransaction()) {
            return;
        }

        $this->propelConnection->endTransaction();
        $this->count = 0;
        $this->triggerCommittedEvents();
    }

    protected function triggerCommittedEvents(): void
    {
        DataImporterPublisher::triggerEventsWhenChunkIsFull();
    }

    protected function clearMemory(): void
    {
        $this->clearPropelInstancePools();
        gc_collect_cycles();
    }

    protected function clearPropelInstancePools(): void
    {
        foreach (Propel::getDatabaseMap()->getTables() as $tableMap) {
            if (method_exists($tableMap, 'clearInstancePool')) {
                $tableMap::clearInstancePool(); //@phpstan-ignore-line
            }
        }
    }

    /**
     * Make sure that an opened transaction is always closed.
     */
    public function __destruct()
    {
        if ($this->count !== 0 && $this->propelConnection->inTransaction()) {
            $this->propelConnection->endTransaction();
        }
    }
}
