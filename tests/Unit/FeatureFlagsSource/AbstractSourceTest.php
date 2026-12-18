<?php
declare(strict_types=1);

namespace Landingi\Tests\ToggleBundle\Unit\FeatureFlagsSource;

use Landingi\ToggleBundle\FeatureFlagsSource\AbstractSource;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

class AbstractSourceTest extends TestCase
{
    public function testFallsBackToNextSourceWhenEmpty(): void
    {
        $baseSource = new class() extends AbstractSource {
            protected function getFeatureFlagsFromSource(Uuid $accountUuid): array
            {
                return [];
            }
        };
        $nextChainedSource = new class() extends AbstractSource {
            protected function getFeatureFlagsFromSource(Uuid $accountUuid): array
            {
                return ['LP_GROUPS'];
            }
        };
        $baseSource->addNextSource($nextChainedSource);

        self::assertSame(['LP_GROUPS'], $baseSource->getFeatureFlags(
            Uuid::fromString('32a38015-4030-4fc6-a3a1-a19fe482b983')
        ));
    }
}
