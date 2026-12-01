<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\DataImport\Business\Model\DataSet;

use Codeception\Test\Unit;
use Spryker\Zed\DataImport\Business\Exception\DataSetBrokerTransactionFailedException;
use Spryker\Zed\DataImport\Business\Exception\TransactionException;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerTransactionAware;
use Spryker\Zed\DataImport\DataImportDependencyProvider;
use Spryker\Zed\DataImport\Dependency\Propel\DataImportToPropelConnectionBridge;
use Spryker\Zed\DataImport\Dependency\Propel\DataImportToPropelConnectionInterface;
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
 * @group DataSet
 * @group DataSetStepBrokerTransactionAwareTest
 * Add your own group annotations below this line
 * @property \SprykerTest\Zed\DataImport\DataImportBusinessTester $tester
 */
class DataSetStepBrokerTransactionAwareTest extends Unit
{
    public function testExecuteOpensTransactionOnFirstCall(): void
    {
        $propelConnectionMock = $this->getPropelConnectionMock(1, 1, false, true);
        $this->tester->setDependency(DataImportDependencyProvider::PROPEL_CONNECTION, $propelConnectionMock);

        $dataSet = $this->tester->getFactory()->createDataSet();
        $dataSetStepBrokerTransactionAware = $this->tester->getFactory()->createTransactionAwareDataSetStepBroker();
        $dataSetStepBrokerTransactionAware->execute($dataSet);
    }

    public function testTransactionOnlyOpenedOnceForConfiguredBulkSize(): void
    {
        $propelConnectionMock = $this->getPropelConnectionMock(1, 1, false, true, true);
        $this->tester->setDependency(DataImportDependencyProvider::PROPEL_CONNECTION, $propelConnectionMock);

        $dataSet = $this->tester->getFactory()->createDataSet();
        $dataSetStepBrokerTransactionAware = $this->tester->getFactory()->createTransactionAwareDataSetStepBroker(2);
        $dataSetStepBrokerTransactionAware->execute($dataSet);
        $dataSetStepBrokerTransactionAware->execute($dataSet);
    }

    public function testTransactionIsOpenedForeachConfiguredBulkSize(): void
    {
        $propelConnectionMock = $this->getPropelConnectionMock(2, 2, false, true, true, false, true, true);
        $this->tester->setDependency(DataImportDependencyProvider::PROPEL_CONNECTION, $propelConnectionMock);

        $dataSet = $this->tester->getFactory()->createDataSet();
        $dataSetStepBrokerTransactionAware = $this->tester->getFactory()->createTransactionAwareDataSetStepBroker(2);
        $dataSetStepBrokerTransactionAware->execute($dataSet);
        $dataSetStepBrokerTransactionAware->execute($dataSet);

        $dataSetStepBrokerTransactionAware->execute($dataSet);
    }

    public function testTransactionNotOpenedWhenAlreadyInTransaction(): void
    {
        $propelConnectionMock = $this->getPropelConnectionMock(0, 1, true, true);
        $this->tester->setDependency(DataImportDependencyProvider::PROPEL_CONNECTION, $propelConnectionMock);

        $dataSet = $this->tester->getFactory()->createDataSet();
        $dataSetStepBrokerTransactionAware = $this->tester->getFactory()->createTransactionAwareDataSetStepBroker();
        $dataSetStepBrokerTransactionAware->execute($dataSet);
    }

    public function testTransactionIsClosedForeachConfiguredBulkSize(): void
    {
        $propelConnectionMock = $this->getPropelConnectionMock(1, 1, false, true);
        $this->tester->setDependency(DataImportDependencyProvider::PROPEL_CONNECTION, $propelConnectionMock);

        $dataSet = $this->tester->getFactory()->createDataSet();
        $dataSetStepBrokerTransactionAware = $this->tester->getFactory()->createTransactionAwareDataSetStepBroker();
        $dataSetStepBrokerTransactionAware->execute($dataSet);
    }

    public function testTransactionIsOnlyClosedOnceForConfiguredBulkSize(): void
    {
        $propelConnectionMock = $this->getPropelConnectionMock(1, 1, false, true, true);
        $this->tester->setDependency(DataImportDependencyProvider::PROPEL_CONNECTION, $propelConnectionMock);

        $dataSet = $this->tester->getFactory()->createDataSet();
        $dataSetStepBrokerTransactionAware = $this->tester->getFactory()->createTransactionAwareDataSetStepBroker(2);
        $dataSetStepBrokerTransactionAware->execute($dataSet);
        $dataSetStepBrokerTransactionAware->execute($dataSet);
    }

    public function testTransactionIsAlwaysClosedWhenThereIsAnOpenedOne(): void
    {
        $propelConnectionMock = $this->getPropelConnectionMock(2, 2, false, true, true, false, true, true);
        $this->tester->setDependency(DataImportDependencyProvider::PROPEL_CONNECTION, $propelConnectionMock);

        $dataSet = $this->tester->getFactory()->createDataSet();
        $dataSetStepBrokerTransactionAware = $this->tester->getFactory()->createTransactionAwareDataSetStepBroker(2);

        $dataSetStepBrokerTransactionAware->execute($dataSet);
        $dataSetStepBrokerTransactionAware->execute($dataSet);
        $dataSetStepBrokerTransactionAware->execute($dataSet);
    }

    public function testThrowsExceptionIfNoOpenTransactionGiven(): void
    {
        //Arrange
        $propelConnectionMock = $this->getPropelConnectionMock(1, 0, false, false, false);
        $this->tester->setDependency(DataImportDependencyProvider::PROPEL_CONNECTION, $propelConnectionMock);

        $dataSet = $this->tester->getFactory()->createDataSet();
        $dataSetStepBrokerTransactionAware = $this->tester->getFactory()->createTransactionAwareDataSetStepBroker();

        //Assert
        $this->expectException(TransactionException::class);

        //Act
        $dataSetStepBrokerTransactionAware->execute($dataSet);
    }

    public function testTransactionRollBackOnWriterException(): void
    {
        //Arrange
        $this->tester->setDependency(DataImportDependencyProvider::PROPEL_CONNECTION, $this->createPropelConnectionMockWithExpectedRollBack());

        $dataImportStepMock = $this->createDataImportStepMockWithExpectedExceptionOnExecute();
        $dataSetStepBrokerTransactionAware = $this->tester->getFactory()->createTransactionAwareDataSetStepBroker();
        $dataSetStepBrokerTransactionAware->addStep($dataImportStepMock);

        //Act
        $dataSetStepBrokerTransactionAware->execute($this->tester->getFactory()->createDataSet());
    }

    public function testEventsOfBulkAreTriggeredRightAfterBulkCommitAndNotBefore(): void
    {
        // Arrange
        $propelConnectionStub = new PropelConnectionStub();
        $eventFacadeTriggerRecorder = $this->tester->arrangeDataImporterPublisher(
            $propelConnectionStub,
            DataImporterHelper::TRIGGER_CHUNK_SIZE_FULL_AFTER_FIRST_EVENT,
        );
        $dataSetStepBroker = $this->createPublishingDataSetStepBroker($propelConnectionStub, 2);

        // Act
        $dataSetStepBroker->execute($this->tester->createDataSetWithEntityId(1));
        $triggersBeforeCommit = $eventFacadeTriggerRecorder->getTriggers();
        $dataSetStepBroker->execute($this->tester->createDataSetWithEntityId(2));

        // Assert
        $this->assertSame([], $triggersBeforeCommit);
        $triggers = $eventFacadeTriggerRecorder->getTriggers();
        $this->assertCount(1, $triggers);
        $this->assertSame([1, 2], $triggers[0][EventFacadeTriggerRecorder::KEY_ENTITY_IDS]);
        $this->assertFalse($triggers[0][EventFacadeTriggerRecorder::KEY_IS_IN_TRANSACTION]);
        $this->assertSame(1, $triggers[0][EventFacadeTriggerRecorder::KEY_COMMIT_COUNT]);
    }

    public function testEventsAreTriggeredAfterEveryBulkCommit(): void
    {
        // Arrange
        $propelConnectionStub = new PropelConnectionStub();
        $eventFacadeTriggerRecorder = $this->tester->arrangeDataImporterPublisher(
            $propelConnectionStub,
            DataImporterHelper::TRIGGER_CHUNK_SIZE_FULL_AFTER_FIRST_EVENT,
        );
        $dataSetStepBroker = $this->createPublishingDataSetStepBroker($propelConnectionStub, 2);

        // Act
        foreach ([1, 2, 3, 4] as $idEntity) {
            $dataSetStepBroker->execute($this->tester->createDataSetWithEntityId($idEntity));
        }

        // Assert
        $triggers = $eventFacadeTriggerRecorder->getTriggers();
        $this->assertCount(2, $triggers);
        $this->assertSame([1, 2], $triggers[0][EventFacadeTriggerRecorder::KEY_ENTITY_IDS]);
        $this->assertSame(1, $triggers[0][EventFacadeTriggerRecorder::KEY_COMMIT_COUNT]);
        $this->assertSame([3, 4], $triggers[1][EventFacadeTriggerRecorder::KEY_ENTITY_IDS]);
        $this->assertSame(2, $triggers[1][EventFacadeTriggerRecorder::KEY_COMMIT_COUNT]);
    }

    public function testEndOpenTransactionCommitsLastPartialBulkAndTriggersItsEvents(): void
    {
        // Arrange
        $propelConnectionStub = new PropelConnectionStub();
        $eventFacadeTriggerRecorder = $this->tester->arrangeDataImporterPublisher(
            $propelConnectionStub,
            DataImporterHelper::TRIGGER_CHUNK_SIZE_FULL_AFTER_FIRST_EVENT,
        );
        $dataSetStepBroker = $this->createPublishingDataSetStepBroker($propelConnectionStub, 5);
        foreach ([1, 2, 3] as $idEntity) {
            $dataSetStepBroker->execute($this->tester->createDataSetWithEntityId($idEntity));
        }
        $triggersBeforeCommit = $eventFacadeTriggerRecorder->getTriggers();

        // Act
        $dataSetStepBroker->endOpenTransaction();

        // Assert
        $this->assertSame([], $triggersBeforeCommit);
        $this->assertFalse($propelConnectionStub->inTransaction());
        $this->assertSame(1, $propelConnectionStub->getCommitCount());
        $this->assertSame([1, 2, 3], $eventFacadeTriggerRecorder->getTriggeredEntityIds());
        $this->assertFalse($eventFacadeTriggerRecorder->getTriggers()[0][EventFacadeTriggerRecorder::KEY_IS_IN_TRANSACTION]);
    }

    public function testEndOpenTransactionDoesNothingWhenNoDataSetWaitsForCommit(): void
    {
        // Arrange
        $propelConnectionStub = new PropelConnectionStub();
        $this->tester->arrangeDataImporterPublisher(
            $propelConnectionStub,
            DataImporterHelper::TRIGGER_CHUNK_SIZE_FULL_AFTER_FIRST_EVENT,
        );
        $dataSetStepBroker = $this->createPublishingDataSetStepBroker($propelConnectionStub, 2);
        $dataSetStepBroker->execute($this->tester->createDataSetWithEntityId(1));
        $dataSetStepBroker->execute($this->tester->createDataSetWithEntityId(2));

        // Act
        $dataSetStepBroker->endOpenTransaction();

        // Assert
        $this->assertFalse($propelConnectionStub->inTransaction());
        $this->assertSame(1, $propelConnectionStub->getCommitCount());
    }

    protected function createPublishingDataSetStepBroker(
        PropelConnectionStub $propelConnectionStub,
        int $bulkSize
    ): DataSetStepBrokerTransactionAware {
        $this->tester->setDependency(DataImportDependencyProvider::PROPEL_CONNECTION, new DataImportToPropelConnectionBridge($propelConnectionStub));

        /** @var \Spryker\Zed\DataImport\Business\DataImportBusinessFactory $dataImportBusinessFactory */
        $dataImportBusinessFactory = $this->tester->getFactory();
        /** @var \Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerTransactionAware $dataSetStepBroker */
        $dataSetStepBroker = $dataImportBusinessFactory->createTransactionAwareDataSetStepBroker($bulkSize);
        $dataSetStepBroker->addStep($this->tester->createAddEventDataImportStep());

        return $dataSetStepBroker;
    }

    /**
     * @param int $beginTransactionCalledCount
     * @param int $endTransactionCalledCount
     * @param mixed $isInTransaction
     *
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\DataImport\Dependency\Propel\DataImportToPropelConnectionInterface
     */
    private function getPropelConnectionMock(
        int $beginTransactionCalledCount,
        int $endTransactionCalledCount,
        ...$isInTransaction
    ): DataImportToPropelConnectionInterface {
        $mockBuilder = $this->getMockBuilder(DataImportToPropelConnectionInterface::class)
            ->onlyMethods(['inTransaction', 'beginTransaction', 'endTransaction', 'rollBack']);

        $propelConnectionMock = $mockBuilder->getMock();

        $propelConnectionMock->method('inTransaction')->willReturnOnConsecutiveCalls(...$isInTransaction);
        $propelConnectionMock->expects($this->exactly($beginTransactionCalledCount))->method('beginTransaction');
        $propelConnectionMock->expects($this->exactly($endTransactionCalledCount))->method('endTransaction');

        return $propelConnectionMock;
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface
     */
    protected function createDataImportStepMockWithExpectedExceptionOnExecute(): DataImportStepInterface
    {
        $dataImportStepMockBuilder = $this->getMockBuilder(DataImportStepInterface::class)
            ->onlyMethods(['execute']);
        $dataImportStepMock = $dataImportStepMockBuilder->getMock();
        $dataImportStepMock->expects($this->once())->method('execute')->willThrowException(new DataSetBrokerTransactionFailedException(10));
        $this->expectException(DataSetBrokerTransactionFailedException::class);

        return $dataImportStepMock;
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\DataImport\Dependency\Propel\DataImportToPropelConnectionInterface
     */
    protected function createPropelConnectionMockWithExpectedRollBack(): DataImportToPropelConnectionInterface
    {
        $propelConnectionMock = $this->getPropelConnectionMock(1, 0, false);
        $propelConnectionMock->expects($this->exactly(1))->method('rollBack');

        return $propelConnectionMock;
    }
}
