<?php
declare(strict_types=1);

namespace Landingi\Tests\ToggleBundle\Functional;

use Doctrine\DBAL\Connection;

final class FeatureDatabase
{
    public static function createSchema(Connection $connection): void
    {
        $connection->executeStatement('CREATE TABLE accounts (id INTEGER, uuid TEXT, agency_id INTEGER, profile_id INTEGER)');
        $connection->executeStatement('CREATE TABLE accounts_features (account_id INTEGER, name TEXT)');
        $connection->executeStatement('CREATE TABLE prefix_profile (id INTEGER, package_id INTEGER)');
        $connection->executeStatement('CREATE TABLE packages_features (package_id INTEGER, name TEXT)');
    }
}
