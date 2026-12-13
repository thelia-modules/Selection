<?php
/*************************************************************************************/
/*      This file is part of the Thelia package.                                     */
/*                                                                                   */
/*      Copyright (c) OpenStudio                                                     */
/*      email : dev@thelia.net                                                       */
/*      web : http://www.thelia.net                                                  */
/*                                                                                   */
/*      For the full copyright and license information, please view the LICENSE.txt  */
/*      file that was distributed with this source code.                             */
/*************************************************************************************/

namespace Selection;

use Propel\Runtime\Connection\ConnectionInterface;
use Selection\Model\SelectionQuery;
use Symfony\Component\DependencyInjection\Loader\Configurator\ServicesConfigurator;
use Symfony\Component\Finder\Finder;
use Thelia\Core\Install\Database;
use Thelia\Core\SharedCache\SharedCacheContributorInterface;
use Thelia\Model\Resource;
use Thelia\Model\ResourceQuery;
use Thelia\Module\BaseModule;

class Selection extends BaseModule
{
    /** @var string */
    const DOMAIN_NAME = 'selection';
    const ROUTER = 'module.Selection';

    const RESOURCES_SELECTION = 'admin.selection';
    const CONFIG_ALLOW_PROFILE_ID = 'admin_profile_id';

    /**
     * @param ConnectionInterface|null $con
     * @throws \Propel\Runtime\Exception\PropelException
     */
    public function postActivation(?ConnectionInterface $con = null): void
    {
        if (! self::getConfigValue('is_initialized')) {
            $database = new Database($con);
            $database->insertSql(null, [__DIR__ . '/Config/TheliaMain.sql']);

            self::setConfigValue('is_initialized', true);
        }

        $this->addRessource(self::RESOURCES_SELECTION);

        //Initialize the module_config
        self::setConfigValue(self::CONFIG_ALLOW_PROFILE_ID, '');
    }

    /**
     * @param ConnectionInterface|null $con
     * @param false $deleteModuleData
     */
    public function destroy(?ConnectionInterface $con = null, $deleteModuleData = false): void
    {
        $database = new Database($con);
        $database->insertSql(null, [__DIR__ . '/Config/destroy.sql']);
    }

    public function update($currentVersion, $newVersion, ?ConnectionInterface $con = null): void
    {
        $finder = Finder::create()
            ->name('*.sql')
            ->depth(0)
            ->sortByName()
            ->in(__DIR__ . DS . 'Config' . DS . 'update');

        $database = new Database($con);

        /** @var \SplFileInfo $file */
        foreach ($finder as $file) {
            if (version_compare($currentVersion, $file->getBasename('.sql'), '<')) {
                $database->insertSql(null, [$file->getPathname()]);
            }
        }
    }

    /**
     * @param $code
     * @throws \Propel\Runtime\Exception\PropelException
     */
    protected function addRessource($code)
    {
        if (null === ResourceQuery::create()->findOneByCode($code)) {
            $resource = new Resource();
            $resource->setCode($code);
            $resource->setTitle($code);
            $resource->save();
        }
    }

    public static function configureServices(ServicesConfigurator $servicesConfigurator): void
    {
        $servicesConfigurator->load(self::getModuleCode().'\\', __DIR__)
            ->exclude([__DIR__.'/I18n/*', __DIR__.'/Tests/*', __DIR__.'/SharedCache/*'])
            ->autowire(true)
            ->autoconfigure(true);

        // The shared cache of the pages exists from Thelia 3.3 on: the module works without it.
        if (interface_exists(SharedCacheContributorInterface::class)) {
            $servicesConfigurator->load(self::getModuleCode().'\\SharedCache\\', __DIR__.'/SharedCache')
                ->autowire(true)
                ->autoconfigure(true);
        }
    }
}
