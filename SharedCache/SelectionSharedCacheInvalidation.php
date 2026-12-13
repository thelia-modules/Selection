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

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Thelia\Core\SharedCache\SharedCacheInvalidator;

/**
 * Purges the shared pages that read the selections when a selection, a container, their texts,
 * images, products, contents or associations are written. The back office writes several of these
 * tables directly: the events heard are those of the models, which every write goes through.
 */
final readonly class SelectionSharedCacheInvalidation implements EventSubscriberInterface
{
    /** The tables of the module, whose generated models dispatch `propel.post.save.<table>` and `propel.post.delete.<table>`. */
    public const TABLES = [
        'selection',
        'selection_i18n',
        'selection_product',
        'selection_content',
        'selection_image',
        'selection_image_i18n',
        'selection_container',
        'selection_container_i18n',
        'selection_container_associated_selection',
        'selection_container_image',
        'selection_container_image_i18n',
    ];

    public function __construct(private SharedCacheInvalidator $invalidator)
    {
    }

    public static function getSubscribedEvents(): array
    {
        $events = [];

        foreach (self::TABLES as $table) {
            $events['propel.post.save.'.$table] = ['onWrite', -255];
            $events['propel.post.delete.'.$table] = ['onWrite', -255];
        }

        return $events;
    }

    public function onWrite(): void
    {
        $this->invalidator->purge([SelectionSharedCacheContributor::KEY]);
    }
}
