<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\DataImport\Helper;

/**
 * Records every bulk trigger of the event facade together with the transaction state at that moment.
 */
class EventFacadeTriggerRecorder
{
    public const string KEY_EVENT_NAME = 'eventName';

    public const string KEY_ENTITY_IDS = 'entityIds';

    public const string KEY_IS_IN_TRANSACTION = 'isInTransaction';

    public const string KEY_COMMIT_COUNT = 'commitCount';

    /**
     * @var array<int, array<string, mixed>>
     */
    protected array $triggers = [];

    public function __construct(protected PropelConnectionStub $propelConnectionStub)
    {
    }

    /**
     * @param string $eventName
     * @param array<\Generated\Shared\Transfer\EventEntityTransfer> $eventEntityTransfers
     *
     * @return void
     */
    public function record(string $eventName, array $eventEntityTransfers): void
    {
        $entityIds = [];
        foreach ($eventEntityTransfers as $eventEntityTransfer) {
            $entityIds[] = $eventEntityTransfer->getId();
        }

        $this->triggers[] = [
            static::KEY_EVENT_NAME => $eventName,
            static::KEY_ENTITY_IDS => $entityIds,
            static::KEY_IS_IN_TRANSACTION => $this->propelConnectionStub->inTransaction(),
            static::KEY_COMMIT_COUNT => $this->propelConnectionStub->getCommitCount(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTriggers(): array
    {
        return $this->triggers;
    }

    /**
     * @return array<int>
     */
    public function getTriggeredEntityIds(): array
    {
        return array_merge([], ...array_column($this->triggers, static::KEY_ENTITY_IDS));
    }
}
