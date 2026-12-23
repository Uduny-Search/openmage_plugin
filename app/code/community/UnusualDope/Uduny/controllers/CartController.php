<?php
/**
 * Uduny add-to-cart endpoint (OpenMage)
 *
 * POST /uduny/cart/add
 *   product_id   required
 *   variant_id   required for configurable parents
 *   qty          default 1
 *
 * The Uduny search session is not accepted here: it is stored against the PHP
 * session by /uduny/track/event, and the add is attributed from there.
 *
 * Mirrors UnusualDope\Uduny\Controller\Cart\Add on Magento 2.
 */

class UnusualDope_Uduny_CartController extends Mage_Core_Controller_Front_Action
{
    /**
     * @return void
     */
    public function addAction(): void
    {
        /** @var UnusualDope_Uduny_Helper_Data $helper */
        $helper = Mage::helper('uduny');
        /** @var UnusualDope_Uduny_Model_Logger $logger */
        $logger = Mage::getSingleton('uduny/logger');

        if (!$this->getRequest()->isPost()) {
            $this->sendJson(['success' => false, 'message' => 'POST required'], 405);
            return;
        }

        try {
            if (!$helper->isEnabled()) {
                $this->sendJson(['success' => false, 'message' => 'Module is disabled'], 503);
                return;
            }

            $request = $this->getRequest();
            $productId = (int) $request->getParam('product_id');
            $variantId = (int) $request->getParam('variant_id', 0);
            $qty = max(1, (float) $request->getParam('qty', 1));

            if ($productId < 1) {
                $this->sendJson(['success' => false, 'message' => 'Invalid product'], 400);
                return;
            }

            $storeId = (int) Mage::app()->getStore()->getId();

            /** @var Mage_Catalog_Model_Product $product */
            $product = Mage::getModel('catalog/product')
                ->setStoreId($storeId)
                ->load($productId);

            if (!$product->getId()) {
                $this->sendJson(['success' => false, 'message' => 'Invalid product'], 400);
                return;
            }

            $params = ['qty' => $qty];

            if ($product->getTypeId() === Mage_Catalog_Model_Product_Type_Configurable::TYPE_CODE) {
                if ($variantId < 1) {
                    $this->sendJson(['success' => false, 'message' => 'Choose a product variant'], 400);
                    return;
                }

                $childIds = $this->getConfigurableChildIds($product);
                if (!in_array($variantId, $childIds, true)) {
                    $this->sendJson(['success' => false, 'message' => 'Variant does not belong to product'], 400);
                    return;
                }

                $params['super_attribute'] = $this->buildSuperAttributes($product, $variantId, $storeId);
                if (empty($params['super_attribute'])) {
                    $this->sendJson(['success' => false, 'message' => 'Variant does not belong to product'], 400);
                    return;
                }
            }

            // Add only. Attribution is not this endpoint's job: the widget's
            // Uduny search session is already stored against this PHP session,
            // so the add_to_cart is reported by the observer below.
            /** @var Mage_Checkout_Model_Cart $cart */
            $cart = Mage::getSingleton('checkout/cart');
            $cart->addProduct($product, new Varien_Object($params));
            $cart->save();

            // OpenMage dispatches this from Mage_Checkout_CartController only,
            // not from Model_Cart::save(); a widget add that skipped it would
            // never be tracked. Dispatching here gives both add paths exactly
            // one emit site, as in the WordPress plugin (woocommerce_add_to_cart).
            Mage::dispatchEvent('checkout_cart_add_product_complete', [
                'product' => $product,
                'request' => $request,
                'response' => $this->getResponse(),
            ]);

            $logger->debug('Add to cart', [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'qty' => $qty,
            ]);

            $summary = $this->buildCartSummary();
            try {
                $this->loadLayout();
                $minicart = $this->getLayout()->getBlock('minicart_content');
                if ($minicart) {
                    $summary['minicart_html'] = $minicart->toHtml();
                }
            } catch (Throwable $e) {
                // The cart was already saved; don't invite a duplicate add.
                Mage::logException($e);
            }

            $this->getResponse()->setHeader('Cache-Control', 'private, no-store', true);
            $this->sendJson(array_merge([
                'success' => true,
                'product_id' => $productId,
                'variant_id' => $variantId,
            ], $summary));
        } catch (Mage_Core_Exception $e) {
            $this->sendJson(['success' => false, 'message' => $e->getMessage()], 400);
        } catch (Exception $e) {
            $logger->error('Add to cart failed: ' . $e->getMessage());
            $this->sendJson(['success' => false, 'message' => 'Unable to add product to cart'], 500);
        }
    }

    /**
     * Fresh cart state so the storefront can update the header without a reload.
     * Mirrors what Magento 2's customerData.reload(['cart']) achieves.
     *
     * @return array{qty: int, items_count: int, subtotal: float}
     */
    private function buildCartSummary(): array
    {
        /** @var Mage_Checkout_Model_Session $session */
        $session = Mage::getSingleton('checkout/session');
        $quote = $session->getQuote();

        $qty = 0;
        foreach ($quote->getAllVisibleItems() as $item) {
            $qty += (float) $item->getQty();
        }

        return [
            'qty' => (int) $quote->getItemsQty(),
            'items_count' => (int) $quote->getItemsCount(),
            'visible_qty' => (int) $qty,
            'subtotal' => (float) $quote->getSubtotal(),
        ];
    }

    /**
     * Child product IDs linked to a configurable parent.
     *
     * @param Mage_Catalog_Model_Product $product
     * @return int[]
     */
    private function getConfigurableChildIds(Mage_Catalog_Model_Product $product): array
    {
        /** @var Mage_Catalog_Model_Product_Type_Configurable $typeInstance */
        $typeInstance = $product->getTypeInstance(true);

        $ids = [];
        foreach ($typeInstance->getUsedProductIds($product) as $id) {
            $ids[] = (int) $id;
        }

        return $ids;
    }

    /**
     * Resolve super_attribute[attribute_id] => option value from the chosen child.
     *
     * @param Mage_Catalog_Model_Product $product
     * @param int $variantId
     * @param int $storeId
     * @return array<int, mixed>
     */
    private function buildSuperAttributes(Mage_Catalog_Model_Product $product, int $variantId, int $storeId): array
    {
        /** @var Mage_Catalog_Model_Product $child */
        $child = Mage::getModel('catalog/product')->setStoreId($storeId)->load($variantId);
        if (!$child->getId()) {
            return [];
        }

        /** @var Mage_Catalog_Model_Product_Type_Configurable $typeInstance */
        $typeInstance = $product->getTypeInstance(true);

        $superAttributes = [];
        foreach ($typeInstance->getConfigurableAttributes($product) as $attribute) {
            /** @var Mage_Catalog_Model_Product_Attribute $productAttribute */
            $productAttribute = $attribute->getProductAttribute();
            if (!$productAttribute) {
                continue;
            }

            $code = (string) $productAttribute->getAttributeCode();
            $value = $child->getData($code);
            if ($code !== '' && $value !== null && $value !== '') {
                $superAttributes[(int) $productAttribute->getId()] = $value;
            }
        }

        return $superAttributes;
    }

    /**
     * @param array $data
     * @param int $statusCode
     * @return void
     */
    private function sendJson(array $data, int $statusCode = 200): void
    {
        $this->getResponse()
            ->setHttpResponseCode($statusCode)
            ->setHeader('Content-Type', 'application/json; charset=UTF-8', true)
            ->setBody(json_encode($data));
    }
}
