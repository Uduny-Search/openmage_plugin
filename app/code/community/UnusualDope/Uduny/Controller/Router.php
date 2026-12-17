<?php
/**
 * Custom Frontend Router for Clean Export URLs: /uduny/export/{slug}
 */

class UnusualDope_Uduny_Controller_Router extends Mage_Core_Controller_Varien_Router_Abstract
{
    /**
     * Register custom router on controller_front_init_routers
     *
     * @param Varien_Event_Observer $observer
     * @return void
     */
    public function initControllerRouters(Varien_Event_Observer $observer): void
    {
        $front = $observer->getEvent()->getFront();
        $front->addRouter('uduny_export', $this);
    }

    /**
     * Match /uduny/export/{slug} and dispatch ExportController::indexAction
     *
     * @param Zend_Controller_Request_Http $request
     * @return bool
     */
    public function match(Zend_Controller_Request_Http $request): bool
    {
        if (!Mage::isInstalled()) {
            return false;
        }

        $identifier = trim((string) $request->getPathInfo(), '/');
        if (!preg_match('#^uduny/export/([a-zA-Z0-9_-]+)$#', $identifier, $matches)) {
            return false;
        }

        $slug = $matches[1];
        if (strtolower($slug) === 'index') {
            return false;
        }

        $request->setModuleName('uduny')
            ->setControllerName('export')
            ->setActionName('index')
            ->setParam('slug', $slug)
            ->setAlias(Mage_Core_Model_Url_Rewrite::REWRITE_REQUEST_PATH_ALIAS, $identifier);

        $controllerFile = Mage::getModuleDir('controllers', 'UnusualDope_Uduny') . DS . 'ExportController.php';
        if (!is_file($controllerFile)) {
            return false;
        }

        require_once $controllerFile;

        $controllerInstance = Mage::getControllerInstance(
            'UnusualDope_Uduny_ExportController',
            $request,
            $this->getFront()->getResponse()
        );

        $request->setDispatched(true);
        $controllerInstance->dispatch('index');

        return true;
    }
}
