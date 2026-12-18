<?php
declare(strict_types=1);

namespace Landingi\Tests\ToggleBundle\Functional;

use Doctrine\DBAL\DriverManager;
use Landingi\ToggleBundle\FeatureFlagsSource\DbSource;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class DbSourceTest extends TestCase
{
    public function testCombinesAccountOrAgencyFeaturesWithDistinctPackageFeatures(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        FeatureDatabase::createSchema($connection);

        $agency = Uuid::v4();
        $child = Uuid::v4();
        $connection->executeStatement('INSERT INTO accounts VALUES (1, ?, NULL, 10), (2, ?, 1, 20)', [
            (string) $agency, (string) $child,
        ]);
        $connection->executeStatement("INSERT INTO accounts_features VALUES (1, 'A'), (1, 'B'), (2, 'CHILD')");
        $connection->executeStatement('INSERT INTO prefix_profile VALUES (10, 100), (20, 200)');
        $connection->executeStatement("INSERT INTO packages_features VALUES (100, 'PRO'), (200, 'BASIC'), (200, 'BASIC')");

        $source = new DbSource($connection);
        self::assertEqualsCanonicalizing(['A', 'B', 'PRO'], $source->getFeatureFlags($agency));
        self::assertEqualsCanonicalizing(['A', 'B', 'BASIC'], $source->getFeatureFlags($child));
        self::assertSame([], $source->getFeatureFlags(Uuid::v4()));
    }
}
