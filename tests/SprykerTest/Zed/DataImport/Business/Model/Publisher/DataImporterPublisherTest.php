<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\DataImport\Business\Model\Publisher;

use Codeception\Test\Unit;
use Spryker\Shared\DataImport\DataImportConstants;
use Spryker\Zed\DataImport\Business\Model\Publisher\DataImporterPublisher;
use SprykerTest\Zed\DataImport\DataImportBusinessTester;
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
 * @group Publisher
 * @group DataImporterPublisherTest
 * Add your own group annotations below this line
 * @property \SprykerTest\Zed\DataImport\DataImportBusinessTester $tester
 */
class DataImporterPublisherTest extends Unit
{
    protected PropelConnectionStub $propelConnectionStub;

    protected EventFacadeTriggerRecorder $eventFacadeTriggerRecorder;

    protected function _before(): void
    {
        parent::_before();

        $this->propelConnectionStub = new PropelConnectionStub();
        $this->eventFacadeTriggerRecorder = $this->tester->arrangeDataImporterPublisher(
            $this->propelConnectionStub,
            DataImporterHelper::TRIGGER_CHUNK_SIZE_FULL_AFTER_FIRST_EVENT,
        );
    }

    public function testAddEventDoesNotTriggerEventsWhileTransactionIsOpenEvenWhenChunkIsFull(): void
    {
        // Arrange
        $this->propelConnectionStub->beginTransaction();

        // Act
        DataImporterPublisher::addEvent(DataImportBusinessTester::TEST_EVENT_NAME, 1);
        DataImporterPublisher::addEvent(DataImportBusinessTester::TEST_EVENT_NAME, 2);

        // Assert
        $this->assertSame([], $this->eventFacadeTriggerRecorder->getTriggers());
    }

    public function testAddEventTriggersEventsWhenChunkIsFullAndNoTransactionIsOpen(): void
    {
        // Act
        DataImporterPublisher::addEvent(DataImportBusinessTester::TEST_EVENT_NAME, 1);

        // Assert
        $this->assertSame([1], $this->eventFacadeTriggerRecorder->getTriggeredEntityIds());
    }

    public function testTriggerEventsWhenChunkIsFullTriggersCollectedEventsAfterCommit(): void
    {
        // Arrange
        $this->propelConnectionStub->beginTransaction();
        DataImporterPublisher::addEvent(DataImportBusinessTester::TEST_EVENT_NAME, 1);
        DataImporterPublisher::addEvent(DataImportBusinessTester::TEST_EVENT_NAME, 2);
        $this->propelConnectionStub->commit();

        // Act
        DataImporterPublisher::triggerEventsWhenChunkIsFull();

        // Assert
        $triggers = $this->eventFacadeTriggerRecorder->getTriggers();
        $this->assertCount(1, $triggers);
        $this->assertSame([1, 2], $triggers[0][EventFacadeTriggerRecorder::KEY_ENTITY_IDS]);
        $this->assertFalse($triggers[0][EventFacadeTriggerRecorder::KEY_IS_IN_TRANSACTION]);
    }

    public function testTriggerEventsWhenChunkIsFullKeepsEventsWhileOuterTransactionIsOpen(): void
    {
        // Arrange
        $this->propelConnectionStub->beginTransaction();
        $this->propelConnectionStub->beginTransaction();
        DataImporterPublisher::addEvent(DataImportBusinessTester::TEST_EVENT_NAME, 1);
        $this->propelConnectionStub->commit();

        // Act
        DataImporterPublisher::triggerEventsWhenChunkIsFull();

        // Assert
        $this->assertSame([], $this->eventFacadeTriggerRecorder->getTriggers());
    }

    public function testTriggerEventsWhenChunkIsFullKeepsEventsWhenChunkIsNotFull(): void
    {
        // Arrange
        $this->tester->setConfig(DataImportConstants::PUBLISHER_TRIGGER_CHUNK_SIZE, 10);
        DataImporterPublisher::addEvent(DataImportBusinessTester::TEST_EVENT_NAME, 1);

        // Act
        DataImporterPublisher::triggerEventsWhenChunkIsFull();

        // Assert
        $this->assertSame([], $this->eventFacadeTriggerRecorder->getTriggers());
    }

    public function testTriggerCommittedEventsTriggersAllCollectedEventsWhenNoTransactionIsOpen(): void
    {
        // Arrange
        $this->tester->setConfig(DataImportConstants::PUBLISHER_TRIGGER_CHUNK_SIZE, 10);
        DataImporterPublisher::addEvent(DataImportBusinessTester::TEST_EVENT_NAME, 1);

        // Act
        DataImporterPublisher::triggerCommittedEvents();

        // Assert
        $this->assertSame([1], $this->eventFacadeTriggerRecorder->getTriggeredEntityIds());
    }

    public function testTriggerCommittedEventsKeepsEventsWhileTransactionIsOpen(): void
    {
        // Arrange
        $this->propelConnectionStub->beginTransaction();
        DataImporterPublisher::addEvent(DataImportBusinessTester::TEST_EVENT_NAME, 1);

        // Act
        DataImporterPublisher::triggerCommittedEvents();

        // Assert
        $this->assertSame([], $this->eventFacadeTriggerRecorder->getTriggers());
    }

    public function testTriggerEventsWhenChunkIsFullTriggersEventsKeptOverRollbackOnlyOutsideTransaction(): void
    {
        // Arrange
        $this->propelConnectionStub->beginTransaction();
        DataImporterPublisher::addEvent(DataImportBusinessTester::TEST_EVENT_NAME, 1);
        $this->propelConnectionStub->rollBack();
        $this->propelConnectionStub->beginTransaction();
        DataImporterPublisher::addEvent(DataImportBusinessTester::TEST_EVENT_NAME, 2);
        $this->propelConnectionStub->commit();

        // Act
        DataImporterPublisher::triggerEventsWhenChunkIsFull();

        // Assert
        $triggers = $this->eventFacadeTriggerRecorder->getTriggers();
        $this->assertCount(1, $triggers);
        $this->assertSame([1, 2], $triggers[0][EventFacadeTriggerRecorder::KEY_ENTITY_IDS]);
        $this->assertFalse($triggers[0][EventFacadeTriggerRecorder::KEY_IS_IN_TRANSACTION]);
        $this->assertSame(1, $triggers[0][EventFacadeTriggerRecorder::KEY_COMMIT_COUNT]);
    }
}
