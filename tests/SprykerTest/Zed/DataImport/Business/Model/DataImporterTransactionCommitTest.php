<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\DataImport\Business\Model;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Spryker\Shared\DataImport\DataImportConstants;
use Spryker\Zed\DataImport\Business\DataImportBusinessFactory;
use Spryker\Zed\DataImport\Business\Exception\DataImportException;
use Spryker\Zed\DataImport\Business\Model\DataImporterAfterImportInterface;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface;
use Spryker\Zed\DataImport\Business\Model\DataReader\DataReaderInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetWriterInterface;
use Spryker\Zed\DataImport\Business\Model\Publisher\DataImporterPublisher;
use Spryker\Zed\DataImport\DataImportDependencyProvider;
use Spryker\Zed\DataImport\Dependency\Propel\DataImportToPropelConnectionBridge;
use SprykerTest\Zed\DataImport\Helper\DataImporterHelper;
use SprykerTest\Zed\DataImport\Helper\EventFacadeTriggerRecorder;
use SprykerTest\Zed\DataImport\Helper\PropelConnectionStub;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group DataImport
 * @group Business
 * @group Model
 * @group DataImporterTransactionCommitTest
 * Add your own group annotations below this line
 * @property \SprykerTest\Zed\DataImport\DataImportBusinessTester $tester
 */
class DataImporterTransactionCommitTest extends Unit
{
    protected const string IMPORT_TYPE = 'transaction-commit-test';

    protected const int BULK_SIZE = 10;

    protected const int CHUNK_SIZE = 1000;

    protected const string KEY_IS_IN_TRANSACTION_ON_FLUSH = 'isInTransactionOnFlush';

    protected const string KEY_IS_IN_TRANSACTION_AFTER_IMPORT = 'isInTransactionAfterImport';

    protected PropelConnectionStub $propelConnectionStub;

    protected EventFacadeTriggerRecorder $eventFacadeTriggerRecorder;

    /**
     * @var \ArrayObject<string, bool>
     */
    protected ArrayObject $transactionStates;

    protected function _before(): void
    {
        parent::_before();

        $this->propelConnectionStub = new PropelConnectionStub();
        $this->transactionStates = new ArrayObject();
        $this->tester->setDependency(DataImportDependencyProvider::PROPEL_CONNECTION, new DataImportToPropelConnectionBridge($this->propelConnectionStub));
        $this->eventFacadeTriggerRecorder = $this->tester->arrangeDataImporterPublisher($this->propelConnectionStub, static::CHUNK_SIZE);
    }

    public function testImportCommitsLastPartialBulkBeforeWriterFlushTriggersEvents(): void
    {
        // Arrange
        /** @var \Spryker\Zed\DataImport\Business\Model\DataImporterDataSetWriterAware $dataImporter */
        $dataImporter = $this->getDataImportBusinessFactory()->createDataImporterWriterAware(static::IMPORT_TYPE, $this->createDataReader([1, 2, 3]));
        $dataImporter->setDataSetWriter($this->createEventTriggeringDataSetWriter());
        $dataImporter->addDataSetStepBroker($this->createPublishingDataSetStepBroker());

        // Act
        $dataImporterReportTransfer = $dataImporter->import();

        // Assert
        $this->assertTrue($dataImporterReportTransfer->getIsSuccess());
        $this->assertFalse($this->transactionStates[static::KEY_IS_IN_TRANSACTION_ON_FLUSH]);
        $triggers = $this->eventFacadeTriggerRecorder->getTriggers();
        $this->assertCount(1, $triggers);
        $this->assertSame([1, 2, 3], $triggers[0][EventFacadeTriggerRecorder::KEY_ENTITY_IDS]);
        $this->assertFalse($triggers[0][EventFacadeTriggerRecorder::KEY_IS_IN_TRANSACTION]);
        $this->assertSame(1, $triggers[0][EventFacadeTriggerRecorder::KEY_COMMIT_COUNT]);
    }

    public function testImportCommitsLastPartialBulkBeforeAfterImportHooksRun(): void
    {
        // Arrange
        /** @var \Spryker\Zed\DataImport\Business\Model\DataImporter $dataImporter */
        $dataImporter = $this->getDataImportBusinessFactory()->createDataImporter(static::IMPORT_TYPE, $this->createDataReader([1, 2, 3]));
        $dataImporter->addDataSetStepBroker($this->createPublishingDataSetStepBroker());
        $dataImporter->addAfterImportHook($this->createTransactionStateRecordingAfterImportHook());

        // Act
        $dataImporter->import();

        // Assert
        $this->assertFalse($this->transactionStates[static::KEY_IS_IN_TRANSACTION_AFTER_IMPORT]);
        $this->assertSame(1, $this->propelConnectionStub->getCommitCount());
        $this->assertSame([], $this->eventFacadeTriggerRecorder->getTriggers());
    }

    public function testImportCommitsOpenBulkAndTriggersItsEventsWhenImportThrows(): void
    {
        // Arrange
        /** @var \Spryker\Zed\DataImport\Business\Model\DataImporter $dataImporter */
        $dataImporter = $this->getDataImportBusinessFactory()->createDataImporter(static::IMPORT_TYPE, $this->createDataReader([1, 2, 3]));
        $dataImporter->addDataSetStepBroker($this->createPublishingDataSetStepBroker());
        $dataImporter->addDataSetStepBroker($this->createFailingForEntityIdDataSetStepBroker(3));

        // Act
        try {
            $dataImporter->import((new DataImporterConfigurationTransfer())->setThrowException(true));
            $this->fail('The import was expected to throw.');
        } catch (DataImportException $exception) {
        }

        // Assert
        $this->assertFalse($this->propelConnectionStub->inTransaction());
        $this->assertSame(1, $this->propelConnectionStub->getCommitCount());
        $triggers = $this->eventFacadeTriggerRecorder->getTriggers();
        $this->assertCount(1, $triggers);
        $this->assertSame([1, 2, 3], $triggers[0][EventFacadeTriggerRecorder::KEY_ENTITY_IDS]);
        $this->assertFalse($triggers[0][EventFacadeTriggerRecorder::KEY_IS_IN_TRANSACTION]);
        $this->assertSame(1, $triggers[0][EventFacadeTriggerRecorder::KEY_COMMIT_COUNT]);
    }

    public function testImportRollsBackFailedBulkAndTriggersEventsOnlyAfterNextCommit(): void
    {
        // Arrange
        $this->tester->setConfig(DataImportConstants::PUBLISHER_TRIGGER_CHUNK_SIZE, DataImporterHelper::TRIGGER_CHUNK_SIZE_FULL_AFTER_FIRST_EVENT);
        /** @var \Spryker\Zed\DataImport\Business\Model\DataImporter $dataImporter */
        $dataImporter = $this->getDataImportBusinessFactory()->createDataImporter(static::IMPORT_TYPE, $this->createDataReader([1, 2, 3]));
        $dataImporter->addDataSetStepBroker(
            $this->createPublishingDataSetStepBroker($this->tester->createFailingForEntityIdDataImportStep(2)),
        );

        // Act
        $dataImporterReportTransfer = $dataImporter->import((new DataImporterConfigurationTransfer())->setThrowException(false));

        // Assert
        $this->assertFalse($dataImporterReportTransfer->getIsSuccess());
        $this->assertSame(1, $dataImporterReportTransfer->getImportedDataSetCount());
        $this->assertSame(1, $this->propelConnectionStub->getCommitCount());
        $triggers = $this->eventFacadeTriggerRecorder->getTriggers();
        $this->assertCount(1, $triggers);
        $this->assertSame([1, 2, 3], $triggers[0][EventFacadeTriggerRecorder::KEY_ENTITY_IDS]);
        $this->assertFalse($triggers[0][EventFacadeTriggerRecorder::KEY_IS_IN_TRANSACTION]);
        $this->assertSame(1, $triggers[0][EventFacadeTriggerRecorder::KEY_COMMIT_COUNT]);
    }

    /**
     * @param array<int> $entityIds
     *
     * @return \Spryker\Zed\DataImport\Business\Model\DataReader\DataReaderInterface
     */
    protected function createDataReader(array $entityIds): DataReaderInterface
    {
        $dataSets = [];
        foreach ($entityIds as $idEntity) {
            $dataSets[] = $this->tester->createDataSetWithEntityId($idEntity);
        }

        return $this->tester->getDataReader($dataSets);
    }

    protected function createPublishingDataSetStepBroker(DataImportStepInterface ...$additionalDataImportSteps): DataSetStepBrokerInterface
    {
        /** @var \Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerTransactionAware $dataSetStepBroker */
        $dataSetStepBroker = $this->getDataImportBusinessFactory()->createTransactionAwareDataSetStepBroker(static::BULK_SIZE);
        $dataSetStepBroker->addStep($this->tester->createAddEventDataImportStep());

        foreach ($additionalDataImportSteps as $dataImportStep) {
            $dataSetStepBroker->addStep($dataImportStep);
        }

        return $dataSetStepBroker;
    }

    protected function createFailingForEntityIdDataSetStepBroker(int $idEntityToFail): DataSetStepBrokerInterface
    {
        $dataSetStepBroker = $this->getDataImportBusinessFactory()->createDataSetStepBroker();
        $dataSetStepBroker->addStep($this->tester->createFailingForEntityIdDataImportStep($idEntityToFail));

        return $dataSetStepBroker;
    }

    protected function getDataImportBusinessFactory(): DataImportBusinessFactory
    {
        /** @var \Spryker\Zed\DataImport\Business\DataImportBusinessFactory $dataImportBusinessFactory */
        $dataImportBusinessFactory = $this->tester->getFactory();

        return $dataImportBusinessFactory;
    }

    protected function createEventTriggeringDataSetWriter(): DataSetWriterInterface
    {
        return new class ($this->propelConnectionStub, $this->transactionStates, static::KEY_IS_IN_TRANSACTION_ON_FLUSH) implements DataSetWriterInterface {
            /**
             * @param \SprykerTest\Zed\DataImport\Helper\PropelConnectionStub $propelConnectionStub
             * @param \ArrayObject<string, bool> $transactionStates
             * @param string $stateKey
             */
            public function __construct(
                protected PropelConnectionStub $propelConnectionStub,
                protected ArrayObject $transactionStates,
                protected string $stateKey
            ) {
            }

            public function write(DataSetInterface $dataSet): void
            {
            }

            public function flush(): void
            {
                $this->transactionStates[$this->stateKey] = $this->propelConnectionStub->inTransaction();
                DataImporterPublisher::triggerEvents();
            }
        };
    }

    protected function createTransactionStateRecordingAfterImportHook(): DataImporterAfterImportInterface
    {
        return new class ($this->propelConnectionStub, $this->transactionStates, static::KEY_IS_IN_TRANSACTION_AFTER_IMPORT) implements DataImporterAfterImportInterface {
            /**
             * @param \SprykerTest\Zed\DataImport\Helper\PropelConnectionStub $propelConnectionStub
             * @param \ArrayObject<string, bool> $transactionStates
             * @param string $stateKey
             */
            public function __construct(
                protected PropelConnectionStub $propelConnectionStub,
                protected ArrayObject $transactionStates,
                protected string $stateKey
            ) {
            }

            public function afterImport(): void
            {
                $this->transactionStates[$this->stateKey] = $this->propelConnectionStub->inTransaction();
            }
        };
    }
}
