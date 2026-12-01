<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\DataImport\Business\Model\DataSet;

interface DataSetStepBrokerTransactionAwareInterface extends DataSetStepBrokerInterface
{
    /**
     * Specification:
     * - Ends the transaction the broker keeps open for the last, partial bulk of data sets.
     * - Does nothing when no data set is waiting for a commit.
     * - Triggers the collected import events once they are committed and the chunk is full.
     */
    public function endOpenTransaction(): void;
}
