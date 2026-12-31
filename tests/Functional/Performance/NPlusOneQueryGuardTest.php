<?php

declare(strict_types=1);

namespace App\Tests\Functional\Performance;

use App\Tests\Functional\DatabaseWebTestCase;
use App\Tests\Support\Doctrine\SqlQueryCounter;

final class NPlusOneQueryGuardTest extends DatabaseWebTestCase
{
    public function testCorePublicEndpointsStayWithinStrictSqlQueryBudget(): void
    {
        $this->client->disableReboot();

        /** @var SqlQueryCounter $counter */
        $counter = static::getContainer()->get(SqlQueryCounter::class);

        // Verify middleware hooks into DBAL and records real queries deterministically.
        $counter->start();
        $this->entityManager->getConnection()->executeQuery('SELECT 1')->fetchOne();
        $counter->stop();
        self::assertSame(1, $counter->getCount());
        self::assertCount(1, $counter->getQueries());

        // Measure /login query budget.
        $counter->start();
        $this->client->request('GET', '/login');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $loginQueriesFirst = $counter->getCount();
        self::assertLessThanOrEqual(5, $loginQueriesFirst);

        $counter->start();
        $this->client->request('GET', '/login');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame($loginQueriesFirst, $counter->getCount());

        // Measure /health query budget.
        $counter->start();
        $this->client->request('GET', '/health');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertLessThanOrEqual(2, $counter->getCount());
    }
}
