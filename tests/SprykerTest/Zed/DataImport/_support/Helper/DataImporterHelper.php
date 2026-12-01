<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\DataImport\Helper;

use Codeception\Module;
use Codeception\Stub;
use Codeception\Stub\Expected;
use Codeception\TestInterface;
use Faker\Factory;
use Generated\Shared\Transfer\DataImporterReportTransfer;
use Spryker\Shared\DataImport\DataImportConstants;
use Spryker\Zed\DataImport\Business\Exception\DataImportException;
use Spryker\Zed\DataImport\Business\Model\DataImporter;
use Spryker\Zed\DataImport\Business\Model\DataImporterAfterImportInterface;
use Spryker\Zed\DataImport\Business\Model\DataImporterBeforeImportInterface;
use Spryker\Zed\DataImport\Business\Model\DataImporterInterface;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface;
use Spryker\Zed\DataImport\Business\Model\DataReader\DataReaderInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSet;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerInterface;
use Spryker\Zed\DataImport\Business\Model\Publisher\DataImporterPublisher;
use Spryker\Zed\DataImport\Dependency\Plugin\DataImportPluginInterface;
use Spryker\Zed\Event\Business\EventFacadeInterface;
use SprykerTest\Shared\Testify\Helper\ConfigHelperTrait;
use SprykerTest\Shared\Testify\Helper\StaticVariablesHelper;
use SprykerTest\Zed\DataImport\DataImportBusinessTester;

class DataImporterHelper extends Module
{
    use ConfigHelperTrait;
    use StaticVariablesHelper;

    public const string DATA_SET_KEY_ID_ENTITY = 'idEntity';

    /**
     * One event name and one entity ID count as two entries, so the first collected event fills the chunk.
     */
    public const int TRIGGER_CHUNK_SIZE_FULL_AFTER_FIRST_EVENT = 2;

    public function _after(TestInterface $test): void
    {
        $this->resetStaticCaches();
    }

    public function getDataImporterMock(
        string $importType,
        bool $isCalled = false,
        ?DataImporterReportTransfer $dataImporterReportTransfer = null
    ): DataImporterInterface {
        if (!$dataImporterReportTransfer) {
            $dataImporterReportTransfer = new DataImporterReportTransfer();
            $dataImporterReportTransfer->setImportType($importType)
                ->setImportedDataSetCount(0);
        }

        /** @var \Spryker\Zed\DataImport\Business\Model\DataImporterInterface $dataImporterStub */
        $dataImporterStub = Stub::makeEmpty(DataImporterInterface::class, [
            'import' => Expected::exactly(($isCalled ? 1 : 0), function () use ($dataImporterReportTransfer) {
                return $dataImporterReportTransfer;
            }),
            'getImportType' => function () use ($importType) {
                return $importType;
            },
        ]);

        return $dataImporterStub;
    }

    /**
     * @param string $importType
     * @param string $importGroup
     * @param bool $isCalled
     * @param \Generated\Shared\Transfer\DataImporterReportTransfer|null $dataImporterReportTransfer
     *
     * @return \Spryker\Zed\DataImport\Business\Model\DataImporterInterface
     */
    public function getDataImporterImportGroupAwareMock(
        string $importType,
        string $importGroup,
        bool $isCalled = false,
        ?DataImporterReportTransfer $dataImporterReportTransfer = null
    ) {
        if (!$dataImporterReportTransfer) {
            $dataImporterReportTransfer = new DataImporterReportTransfer();
            $dataImporterReportTransfer->setImportType($importType)
                ->setImportedDataSetCount(0);
        }

        /** @var \Spryker\Zed\DataImport\Business\Model\DataImporterInterface $dataImporterStub */
        $dataImporterStub = Stub::makeEmpty(DataImporter::class, [
            'import' => Expected::exactly(($isCalled ? 1 : 0), function () use ($dataImporterReportTransfer) {
                return $dataImporterReportTransfer;
            }),
            'getImportType' => function () use ($importType) {
                return $importType;
            },
            'getImportGroup' => function () use ($importGroup) {
                return $importGroup;
            },
        ]);

        return $dataImporterStub;
    }

    public function getDataImporterPluginMock(
        string $importType,
        bool $isCalled = false,
        ?DataImporterReportTransfer $dataImporterReportTransfer = null
    ): DataImportPluginInterface {
        if (!$dataImporterReportTransfer) {
            $dataImporterReportTransfer = new DataImporterReportTransfer();
            $dataImporterReportTransfer->setImportType($importType)
                ->setImportedDataSetCount(0);
        }

        /** @var \Spryker\Zed\DataImport\Dependency\Plugin\DataImportPluginInterface $dataImporterPluginStub */
        $dataImporterPluginStub = Stub::makeEmpty(DataImportPluginInterface::class, [
            'import' => Expected::exactly(($isCalled ? 1 : 0), function () use ($dataImporterReportTransfer) {
                return $dataImporterReportTransfer;
            }),
            'getImportType' => function () use ($importType) {
                return $importType;
            },
        ]);

        return $dataImporterPluginStub;
    }

    public function getDataImportStepMock(): DataImportStepInterface
    {
        /** @var \Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface $dataSetStub */
        $dataSetStub = Stub::makeEmpty(DataImportStepInterface::class);

        return $dataSetStub;
    }

    public function getFailingDataImportStepMock(): DataImportStepInterface
    {
        $executeCallback = function (): void {
            throw new DataImportException('ExceptionMessage');
        };
        /** @var \Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface $dataSetStub */
        $dataSetStub = Stub::makeEmpty(DataImportStepInterface::class, ['execute' => $executeCallback]);

        return $dataSetStub;
    }

    public function getDataSetMock(): DataSetStepBrokerInterface
    {
        /** @var \Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerInterface $dataSetStub */
        $dataSetStub = Stub::makeEmpty(DataSetStepBrokerInterface::class);

        return $dataSetStub;
    }

    public function getBeforeImportHookMock(): DataImporterBeforeImportInterface
    {
        /** @var \Spryker\Zed\DataImport\Business\Model\DataImporterBeforeImportInterface $beforeHook */
        $beforeHook = Stub::makeEmpty(DataImporterBeforeImportInterface::class, [
            'beforeImport' => Expected::exactly(1),
        ]);

        return $beforeHook;
    }

    public function getAfterImportHookMock(): DataImporterAfterImportInterface
    {
        /** @var \Spryker\Zed\DataImport\Business\Model\DataImporterAfterImportInterface $beforeHook */
        $beforeHook = Stub::makeEmpty(DataImporterAfterImportInterface::class, [
            'afterImport' => Expected::exactly(1),
        ]);

        return $beforeHook;
    }

    /**
     * @param array|null $dataSets
     * @param int $numberOfDataSets
     *
     * @return \Spryker\Zed\DataImport\Business\Model\DataReader\DataReaderInterface
     */
    public function getDataReader(?array $dataSets = null, int $numberOfDataSets = 3): DataReaderInterface
    {
        if (!$dataSets) {
            $faker = Factory::create();
            $keys = ['column1', 'column2', 'column3'];

            $dataSets = [];
            for ($i = 0; $i < $numberOfDataSets; $i++) {
                $dataSets[] = new DataSet(array_combine($keys, [$faker->word, $faker->randomDigitNotNull, $faker->text]));
            }
        }

        return new DataReaderStub($dataSets);
    }

    public function setDataImporterPublisherProperty(string $propertyName, mixed $value = null): void
    {
        $this->cleanupStaticCache(DataImporterPublisher::class, $propertyName, $value);
    }

    /**
     * Routes the publisher to the given connection and a recording event facade, with no collected events.
     * The static state is restored after the test.
     */
    public function arrangeDataImporterPublisher(
        PropelConnectionStub $propelConnectionStub,
        int $triggerChunkSize
    ): EventFacadeTriggerRecorder {
        $eventFacadeTriggerRecorder = new EventFacadeTriggerRecorder($propelConnectionStub);

        /** @var \Spryker\Zed\Event\Business\EventFacadeInterface $eventFacade */
        $eventFacade = Stub::makeEmpty(EventFacadeInterface::class, [
            'triggerBulk' => function (string $eventName, array $eventEntityTransfers) use ($eventFacadeTriggerRecorder): void {
                $eventFacadeTriggerRecorder->record($eventName, $eventEntityTransfers);
            },
        ]);

        $this->setConfig(DataImportConstants::PUBLISHER_TRIGGER_CHUNK_SIZE, $triggerChunkSize);
        $this->setDataImporterPublisherProperty('eventFacade', $eventFacade);
        $this->setDataImporterPublisherProperty('propelConnection', $propelConnectionStub);
        $this->setDataImporterPublisherProperty('importedEntityEvents', []);
        $this->setDataImporterPublisherProperty('triggeredEventIds', []);

        return $eventFacadeTriggerRecorder;
    }

    public function createAddEventDataImportStep(): DataImportStepInterface
    {
        return new class implements DataImportStepInterface {
            public function execute(DataSetInterface $dataSet): void
            {
                DataImporterPublisher::addEvent(
                    DataImportBusinessTester::TEST_EVENT_NAME,
                    $dataSet[DataImporterHelper::DATA_SET_KEY_ID_ENTITY],
                );
            }
        };
    }

    public function createFailingForEntityIdDataImportStep(int $idEntityToFail): DataImportStepInterface
    {
        return new class ($idEntityToFail) implements DataImportStepInterface {
            public function __construct(protected int $idEntityToFail)
            {
            }

            public function execute(DataSetInterface $dataSet): void
            {
                if ($dataSet[DataImporterHelper::DATA_SET_KEY_ID_ENTITY] === $this->idEntityToFail) {
                    throw new DataImportException(sprintf('Data set with entity ID %d failed.', $this->idEntityToFail));
                }
            }
        };
    }

    public function createDataSetWithEntityId(int $idEntity): DataSetInterface
    {
        return new DataSet([static::DATA_SET_KEY_ID_ENTITY => $idEntity]);
    }
}
