<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\DataImport\Business\Model;

use Countable;
use Exception;
use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Generated\Shared\Transfer\DataImporterReportMessageTransfer;
use Generated\Shared\Transfer\DataImporterReportTransfer;
use Generator;
use Spryker\Shared\ErrorHandler\ErrorLogger;
use Spryker\Zed\DataImport\Business\DataImporter\DataImporterDataSetIdentifierAwareInterface;
use Spryker\Zed\DataImport\Business\DataImporter\DataImporterImportGroupAwareInterface;
use Spryker\Zed\DataImport\Business\Exception\DataImporterGeneratorException;
use Spryker\Zed\DataImport\Business\Exception\DataImportException;
use Spryker\Zed\DataImport\Business\Exception\DataSetException;
use Spryker\Zed\DataImport\Business\Exception\TransactionRolledBackAwareExceptionInterface;
use Spryker\Zed\DataImport\Business\Model\DataReader\ConfigurableDataReaderInterface;
use Spryker\Zed\DataImport\Business\Model\DataReader\DataReaderInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerAwareInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerTransactionAwareInterface;
use Spryker\Zed\DataImport\Business\Model\Publisher\DataImporterPublisher;
use Spryker\Zed\DataImport\DataImportConfig;
use Spryker\Zed\DataImport\Dependency\Facade\DataImportToGracefulRunnerInterface;
use Throwable;

class DataImporter implements
    DataImporterBeforeImportAwareInterface,
    DataImporterInterface,
    DataImporterAfterImportAwareInterface,
    DataSetStepBrokerAwareInterface,
    DataImporterImportGroupAwareInterface,
    DataImporterDataSetIdentifierAwareInterface
{
    protected const int DEFAULT_AMOUNT_OF_ERRORS = 50;

    /**
     * @var string
     */
    public const KEY_CONTEXT = 'CONTEXT';

    /**
     * @var string
     */
    protected $importType;

    /**
     * @var \Spryker\Zed\DataImport\Business\Model\DataReader\DataReaderInterface
     */
    protected $dataReader;

    /**
     * @var array<\Spryker\Zed\DataImport\Business\Model\DataImporterBeforeImportInterface>
     */
    protected $beforeImportHooks = [];

    /**
     * @var array<\Spryker\Zed\DataImport\Business\Model\DataImporterAfterImportInterface>
     */
    protected $afterImportHooks = [];

    /**
     * @var array<\Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerInterface>
     */
    protected $dataSetStepBroker = [];

    /**
     * @var string
     */
    protected $importGroup;

    /**
     * @var \Spryker\Zed\DataImport\Dependency\Facade\DataImportToGracefulRunnerInterface
     */
    protected $gracefulRunnerFacade;

    protected ?DataImportConfig $config;

    /**
     * @var string|null
     */
    protected ?string $dataSetIdentifierKey = null;

    /**
     * @param string $importType
     * @param \Spryker\Zed\DataImport\Business\Model\DataReader\DataReaderInterface $dataReader
     * @param \Spryker\Zed\DataImport\Dependency\Facade\DataImportToGracefulRunnerInterface $gracefulRunnerFacade
     * @param \Spryker\Zed\DataImport\DataImportConfig|null $config
     */
    public function __construct(
        $importType,
        DataReaderInterface $dataReader,
        DataImportToGracefulRunnerInterface $gracefulRunnerFacade,
        ?DataImportConfig $config = null
    ) {
        $this->importType = $importType;
        $this->dataReader = $dataReader;
        $this->gracefulRunnerFacade = $gracefulRunnerFacade;
        $this->config = $config;
    }

    /**
     * @param \Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerInterface $dataSetStepBroker
     *
     * @return $this
     */
    public function addDataSetStepBroker(DataSetStepBrokerInterface $dataSetStepBroker)
    {
        $this->dataSetStepBroker[] = $dataSetStepBroker;

        return $this;
    }

    /**
     * @param \Spryker\Zed\DataImport\Business\Model\DataImporterBeforeImportInterface $beforeImportHook
     *
     * @return $this
     */
    public function addBeforeImportHook(DataImporterBeforeImportInterface $beforeImportHook)
    {
        $this->beforeImportHooks[] = $beforeImportHook;

        return $this;
    }

    /**
     * @param \Spryker\Zed\DataImport\Business\Model\DataImporterAfterImportInterface $afterImportHook
     *
     * @return $this
     */
    public function addAfterImportHook(DataImporterAfterImportInterface $afterImportHook)
    {
        $this->afterImportHooks[] = $afterImportHook;

        return $this;
    }

    /**
     * @return void
     */
    public function beforeImport()
    {
        foreach ($this->beforeImportHooks as $beforeImportHook) {
            $beforeImportHook->beforeImport();
        }
    }

    public function setDataSetIdentifierKey(string $dataSetIdentifierKey): void
    {
        $this->dataSetIdentifierKey = $dataSetIdentifierKey;
    }

    /**
     * {@inheritDoc}
     *
     * @param \Generated\Shared\Transfer\DataImporterConfigurationTransfer|null $dataImporterConfigurationTransfer
     *
     * @return \Generated\Shared\Transfer\DataImporterReportTransfer
     */
    public function import(?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null)
    {
        $start = microtime(true);

        $dataImporterReportTransfer = $this->importByDataImporterConfiguration($dataImporterConfigurationTransfer);
        $this->endDataSetStepBrokerTransactions();
        $dataImporterReportTransfer->setImportTime(microtime(true) - $start);

        $this->afterImport();

        return $dataImporterReportTransfer;
    }

    protected function importByDataImporterConfiguration(
        ?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null
    ): DataImporterReportTransfer {
        $dataReader = $this->getDataReader($dataImporterConfigurationTransfer);
        $source = $this->getSourceFromDataImporterConfigurationTransfer($dataImporterConfigurationTransfer);
        $dataImporterReportTransfer = $this->prepareDataImportReport($dataReader, $source);

        $this->beforeImport();

        $dataImportGenerator = $this->createDataImportGenerator($dataReader, $dataImporterReportTransfer, $dataImporterConfigurationTransfer);

        try {
            $this->gracefulRunnerFacade->run($dataImportGenerator, DataImporterGeneratorException::class);
        } catch (Throwable $throwable) {
            $this->endDataSetStepBrokerTransactionsOnFailure();

            throw $throwable;
        }

        return $dataImportGenerator->getReturn();
    }

    /**
     * When the import fails, the broker destructor commits the open bulk.
     * Commit it here instead, and send its events.
     * If not, the committed rows are not published.
     */
    protected function endDataSetStepBrokerTransactionsOnFailure(): void
    {
        $this->endDataSetStepBrokerTransactions();
        DataImporterPublisher::triggerCommittedEvents();
    }

    /**
     * This method is turned into a `\Generator` by using the `yield` operator. Every iteration of it will be fully
     * completed until a signal was received.
     *
     * @param \Spryker\Zed\DataImport\Business\Model\DataReader\DataReaderInterface $dataReader
     * @param \Generated\Shared\Transfer\DataImporterReportTransfer $dataImporterReportTransfer
     * @param \Generated\Shared\Transfer\DataImporterConfigurationTransfer|null $dataImporterConfigurationTransfer
     *
     * @throws \Spryker\Zed\DataImport\Business\Exception\DataImportException
     *
     * @return \Generator<\Generated\Shared\Transfer\DataImporterReportTransfer|null>
     */
    protected function createDataImportGenerator(
        DataReaderInterface $dataReader,
        DataImporterReportTransfer $dataImporterReportTransfer,
        ?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null
    ): Generator {
        try {
            foreach ($dataReader as $dataSet) {
                yield;

                $dataSet[static::KEY_CONTEXT] = $dataImporterConfigurationTransfer?->getContext();

                try {
                    $this->processDataSet($dataSet, $dataImporterReportTransfer);
                } catch (Exception $dataImportException) {
                    if ($dataImportException instanceof TransactionRolledBackAwareExceptionInterface) {
                        $dataImporterReportTransfer = $this->recalculateImportedDataSetCount($dataImporterReportTransfer, $dataImportException);
                    }
                    $exceptionMessage = $this->buildExceptionMessage($dataImportException, $dataImporterReportTransfer->getImportedDataSetCount() + 1);

                    if ($dataImporterConfigurationTransfer && $dataImporterConfigurationTransfer->getThrowException()) {
                        throw new DataImportException($exceptionMessage, 0, $dataImportException);
                    }

                    if ($this->getDefaultAmountOfErrors() >= $dataImporterReportTransfer->getMessages()->count()) {
                        ErrorLogger::getInstance()->log($dataImportException);
                        $dataImporterReportMessageTransfer = $this->createDataSetExceptionReportMessage(
                            $dataImportException,
                            $dataReader,
                            $dataSet,
                        );
                        $dataImporterReportTransfer
                            ->setIsSuccess(false)
                            ->addMessage($dataImporterReportMessageTransfer);

                        if ($dataImporterReportTransfer->getMessages()->count() === $this->getDefaultAmountOfErrors()) {
                            $dataImporterReportTransfer
                                ->setIsSuccess(false)
                                ->addMessage((new DataImporterReportMessageTransfer())
                                    ->setMessage(sprintf(
                                        'ALERT: Amount of errors to log has been reached limit `%s`. Further errors will be not logged. To change the limit change `DataImporter::DEFAULT_AMOUNT_OF_ERRORS`',
                                        $this->getDefaultAmountOfErrors(),
                                    )));
                        }
                    }
                }

                unset($dataSet);
            }
        } catch (DataSetException $exception) {
            $dataImporterReportMessageTransfer = (new DataImporterReportMessageTransfer())
                ->setMessage($exception->getMessage())
                ->setDataSetNumber($dataReader->key());

            if ($exception->findError()) {
                $dataImporterReportMessageTransfer->setError($exception->findError());
            }

            $dataImporterReportTransfer
                ->setIsSuccess(false)
                ->addMessage($dataImporterReportMessageTransfer);
        } catch (DataImporterGeneratorException $exception) {
        }

        return $dataImporterReportTransfer;
    }

    /**
     * Commits the last bulk that is not full.
     * Do this before the after-import hooks and the final publish send events.
     */
    protected function endDataSetStepBrokerTransactions(): void
    {
        $transactionAwareDataSetStepBrokers = array_filter(
            $this->dataSetStepBroker,
            static fn (DataSetStepBrokerInterface $dataSetStepBroker): bool => $dataSetStepBroker instanceof DataSetStepBrokerTransactionAwareInterface,
        );

        array_walk(
            $transactionAwareDataSetStepBrokers,
            static fn (DataSetStepBrokerTransactionAwareInterface $dataSetStepBroker) => $dataSetStepBroker->endOpenTransaction(),
        );
    }

    protected function processDataSet(DataSetInterface $dataSet, DataImporterReportTransfer $dataImporterReportTransfer): void
    {
        $this->importDataSet($dataSet);
        $dataImporterReportTransfer->setImportedDataSetCount($dataImporterReportTransfer->getImportedDataSetCount() + 1);
    }

    protected function recalculateImportedDataSetCount(
        DataImporterReportTransfer $dataImporterReportTransfer,
        TransactionRolledBackAwareExceptionInterface $exception
    ): DataImporterReportTransfer {
        if ($dataImporterReportTransfer->getImportedDataSetCount() === 0) {
            return $dataImporterReportTransfer;
        }

        $dataImporterReportTransfer->setImportedDataSetCount($dataImporterReportTransfer->getImportedDataSetCount() - $exception->getRolledBackRowsCount());

        return $dataImporterReportTransfer;
    }

    /**
     * @return void
     */
    public function afterImport()
    {
        foreach ($this->afterImportHooks as $afterImportHook) {
            $afterImportHook->afterImport();
        }
    }

    /**
     * @param \Spryker\Zed\DataImport\Business\Model\DataSet\DataSetInterface $dataSet
     *
     * @return void
     */
    protected function importDataSet(DataSetInterface $dataSet)
    {
        foreach ($this->dataSetStepBroker as $dataSetStep) {
            $dataSetStep->execute($dataSet);
        }
    }

    /**
     * {@inheritDoc}
     *
     * @return string
     */
    public function getImportType()
    {
        return $this->importType;
    }

    public function setImportGroup(string $importGroup): void
    {
        $this->importGroup = $importGroup;
    }

    public function getImportGroup(): string
    {
        return $this->importGroup ?: DataImportConfig::IMPORT_GROUP_FULL;
    }

    /**
     * @param \Spryker\Zed\DataImport\Business\Model\DataReader\DataReaderInterface $dataReader
     * @param string|null $source
     *
     * @return \Generated\Shared\Transfer\DataImporterReportTransfer
     */
    protected function prepareDataImportReport(DataReaderInterface $dataReader, ?string $source = null)
    {
        $dataImporterReportTransfer = new DataImporterReportTransfer();
        $dataImporterReportTransfer
            ->setImportType($this->getImportType())
            ->setImportedDataSetCount(0)
            ->setIsSuccess(true)
            ->setIsReaderCountable(false)
            ->setSource($source);

        if ($dataReader instanceof Countable) {
            $dataImporterReportTransfer->setIsReaderCountable(true);
            $dataImporterReportTransfer->setExpectedImportableDataSetCount($dataReader->count());
        }

        return $dataImporterReportTransfer;
    }

    /**
     * @param \Generated\Shared\Transfer\DataImporterConfigurationTransfer|null $dataImporterConfigurationTransfer
     *
     * @return \Spryker\Zed\DataImport\Business\Model\DataReader\DataReaderInterface
     */
    protected function getDataReader(?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null)
    {
        if ($dataImporterConfigurationTransfer && $dataImporterConfigurationTransfer->getReaderConfiguration()) {
            if ($this->dataReader instanceof ConfigurableDataReaderInterface) {
                $this->dataReader->configure($dataImporterConfigurationTransfer->getReaderConfiguration());
            }
        }

        return $this->dataReader;
    }

    /**
     * @param \Exception $exception
     * @param int|null $dataSetPosition
     *
     * @return string
     */
    protected function buildExceptionMessage(Exception $exception, $dataSetPosition = null)
    {
        $message = $exception->getMessage() . PHP_EOL . PHP_EOL;
        if ($dataSetPosition && $this->getImportType() !== 'full') {
            $message .= sprintf('DataImport for "%s" at data set position "%s" has an error.', $this->getImportType(), $dataSetPosition) . PHP_EOL . PHP_EOL;
            $message .= sprintf('For debugging execute "vendor/bin/console data:import:%s -o %s -l 1 -t"', $this->getImportType(), $dataSetPosition) . PHP_EOL . PHP_EOL;
        }

        $message .= sprintf('%s:%s %s', $exception->getFile(), $exception->getLine(), PHP_EOL . PHP_EOL . $exception->getTraceAsString());

        return $message;
    }

    protected function getSourceFromDataImporterConfigurationTransfer(?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer): ?string
    {
        if ($dataImporterConfigurationTransfer && $dataImporterConfigurationTransfer->getReaderConfiguration()) {
            return $dataImporterConfigurationTransfer->getReaderConfiguration()->getFileName();
        }

        return null;
    }

    protected function createDataSetExceptionReportMessage(
        Exception $dataImportException,
        DataReaderInterface $dataReader,
        DataSetInterface $dataSet
    ): DataImporterReportMessageTransfer {
        $dataSetIdentifier = $dataSet[$this->dataSetIdentifierKey] ?? null;

        $dataImporterReportMessageTransfer = (new DataImporterReportMessageTransfer())
            ->setMessage($dataImportException->getMessage())
            ->setDataSetNumber($dataReader->key())
            ->setDataSetIdentifier($dataSetIdentifier);

        $previousException = $dataImportException->getPrevious();
        if ($previousException instanceof DataImportException && $previousException->findError()) {
            $dataImporterReportMessageTransfer->setError($previousException->findError());
        }

        return $dataImporterReportMessageTransfer;
    }

    protected function getDefaultAmountOfErrors(): int
    {
        if ($this->config !== null) {
            return $this->config->getDefaultAmountOfErrors();
        }

        return static::DEFAULT_AMOUNT_OF_ERRORS;
    }
}
