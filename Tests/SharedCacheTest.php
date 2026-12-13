<?php

declare(strict_types=1);

/*
 * This file is part of the Thelia package.
 * http://www.thelia.net
 *
 * (c) OpenStudio <info@thelia.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Selection\Tests;

use Selection\Model\Selection;
use Selection\Model\SelectionProduct;
use Selection\SharedCache\SelectionSharedCacheInvalidation;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Thelia\Api\Service\API\ResourceCache;
use Thelia\Api\Service\API\ResourceCacheInvalidationListener;
use Thelia\Core\SharedCache\SharedCacheContributorInterface;
use Thelia\Core\SharedCache\SharedCacheInvalidator;
use Thelia\Core\SharedCache\SharedCacheKeyCollector;
use Thelia\Core\SharedCache\SharedCachePolicy;
use Thelia\Core\SharedCache\SharedCachePurgeQueue;
use Thelia\Core\SharedCache\SharedCachePurgerInterface;
use Thelia\Test\IntegrationTestCase;

/**
 * Runs on a disposable database (`php bin/test-prepare` with DATABASE_NAME ending in `_test`), never on the shop's.
 */
final class SharedCacheTest extends IntegrationTestCase
{
    protected function setUp(): void
    {
        if (!interface_exists(SharedCacheContributorInterface::class)) {
            self::markTestSkipped('The core has no shared cache (Thelia 3.3 and later).');
        }

        $databaseName = $_SERVER['DATABASE_NAME'] ?? getenv('DATABASE_NAME');
        if (!\is_string($databaseName) || !str_ends_with($databaseName, '_test')) {
            self::fail(\sprintf('Refusing to run on the database "%s": use a *_test database.', (string) $databaseName));
        }

        parent::setUp();
    }

    public function testAPageThatReadsTheSelectionsMayBeSharedAndCarriesTheirKeys(): void
    {
        /** @var SharedCacheKeyCollector $collector */
        $collector = $this->getService(SharedCacheKeyCollector::class);
        $collector->reset();

        try {
            $collector->record('/api/front/selection_containers?code=home');
            $collector->record('/api/front/selection_containers/3');
            $collector->record('/api/front/selections?visible=1');
            $collector->record('/api/front/selections/12');

            self::assertTrue($collector->isComplete());
            self::assertEqualsCanonicalizing(['selections', 'products', 'contents'], $collector->keys());
        } finally {
            $collector->reset();
        }
    }

    public function testThePageOfASelectionIsAViewThatMayBeShared(): void
    {
        /** @var SharedCachePolicy $policy */
        $policy = $this->getService(SharedCachePolicy::class);
        $request = Request::create('/une-selection.html');
        $request->attributes->set('_view', 'selection');

        self::assertTrue($policy->isTaggable($request, new Response('', Response::HTTP_OK)));
    }

    public function testWritingASelectionOrItsProductsPurgesThePagesThatReadThem(): void
    {
        $purger = new class implements SharedCachePurgerInterface {
            /** @var list<list<string>> */
            public array $calls = [];

            public function purge(array $keys): void
            {
                $this->calls[] = $keys;
            }
        };
        $queue = new SharedCachePurgeQueue($purger);
        $invalidation = new SelectionSharedCacheInvalidation(new SharedCacheInvalidator($queue, new ResourceCacheInvalidationListener($this->createStub(ResourceCache::class))));

        /** @var EventDispatcherInterface $dispatcher */
        $dispatcher = $this->getService('event_dispatcher');
        $dispatcher->addSubscriber($invalidation);

        try {
            $selection = (new Selection())->setVisible(1)->setCode('shared-cache-test');
            $selection->setLocale('en_US')->setTitle('Shared cache test');
            $selection->save();
            $queue->flush();

            self::assertSame([['selections']], $purger->calls);

            $fixtures = $this->createFixtureFactory();
            $product = $fixtures->product($fixtures->category(), $fixtures->taxRule(), $fixtures->currency());
            $selectionProduct = (new SelectionProduct())
                ->setSelectionId($selection->getId())
                ->setProductId($product->getId())
                ->setPosition(1);
            $selectionProduct->save();
            $queue->flush();

            self::assertSame([['selections'], ['selections']], $purger->calls);

            $selectionProduct->delete();
            $queue->flush();

            self::assertCount(3, $purger->calls);
        } finally {
            $dispatcher->removeSubscriber($invalidation);
        }
    }
}
