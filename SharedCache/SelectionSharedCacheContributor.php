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

namespace Selection\SharedCache;

use Thelia\Core\SharedCache\SharedCacheContributorInterface;

/**
 * The selections and their containers are the same for every visitor: a page that reads them may
 * be shared, the page of a selection or of a container among them. Such a page is purged when a
 * selection or a container is written ({@see SelectionSharedCacheInvalidation}), and when one of
 * the products or contents a selection lists changes (a change of a product or a content purges
 * the `products` or `contents` key).
 *
 * Registered only on a core that has the shared cache (Thelia 3.3 and later).
 */
final readonly class SelectionSharedCacheContributor implements SharedCacheContributorInterface
{
    public const KEY = 'selections';

    public function readableResources(): array
    {
        return [
            '/api/front/selections' => [self::KEY, 'products', 'contents'],
            '/api/front/selection_products' => [self::KEY, 'products'],
            '/api/front/selection_contents' => [self::KEY, 'contents'],
            '/api/front/selection_containers' => [self::KEY],
            '/api/front/selection_container_associated_selections' => [self::KEY],
        ];
    }

    public function shareableViews(): array
    {
        return ['selection', 'selection_container'];
    }
}
