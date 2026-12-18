<?php
/**
 * Product Export Controller
 *
 * URLs:
 *   - GET /uduny/export/{slug}
 *   - GET /uduny/export/index/slug/{slug}
 *
 * Auth: ?token=..., X-Uduny-Token header, or Authorization: Bearer ...
 */

class UnusualDope_Uduny_ExportController extends Mage_Core_Controller_Front_Action
{
    public function indexAction(): void
    {
        /** @var UnusualDope_Uduny_Helper_Data $helper */
        $helper = Mage::helper('uduny');
        /** @var UnusualDope_Uduny_Model_Logger $logger */
        $logger = Mage::getSingleton('uduny/logger');

        try {
            if (!$helper->isEnabled()) {
                $this->sendError('Module is disabled', 503);
                return;
            }

            $authError = $this->validateAuthentication($helper);
            if ($authError !== null) {
                $logger->info('Authentication failed: ' . $authError);
                $this->sendError($authError, 401);
                return;
            }

            $slug = trim((string) $this->getRequest()->getParam('slug', ''));
            if ($slug === '') {
                $this->sendError('Missing slug parameter', 400);
                return;
            }

            $logger->debug('Export request for slug: ' . $slug);

            /** @var UnusualDope_Uduny_Model_Exportlist $exportList */
            $exportList = Mage::getModel('uduny/exportlist')->loadBySlug($slug);
            if (!$exportList->getId()) {
                $this->sendError('Export list not found', 404);
                return;
            }

            if (!$exportList->getData('is_active')) {
                $this->sendError('Export list is disabled', 403);
                return;
            }

            /** @var UnusualDope_Uduny_Model_ProductExporter $exporter */
            $exporter = Mage::getModel('uduny/productExporter');

            // Pagination (PrestaShop-compatible: limit/offset). Pagination is always
            // enforced: a missing or oversized limit still yields a bounded page
            // instead of the whole catalog.
            $limit = (int) $this->getRequest()->getParam('limit', UnusualDope_Uduny_Model_ProductExporter::DEFAULT_LIMIT);
            $offset = (int) $this->getRequest()->getParam('offset', 0);
            if ($limit <= 0) {
                $limit = UnusualDope_Uduny_Model_ProductExporter::DEFAULT_LIMIT;
            }
            if ($limit > UnusualDope_Uduny_Model_ProductExporter::MAX_LIMIT) {
                $limit = UnusualDope_Uduny_Model_ProductExporter::MAX_LIMIT;
            }
            if ($offset < 0) {
                $offset = 0;
            }

            $items = $exporter->export($exportList, $limit, $offset);

            $logger->info('Export completed', [
                'slug' => $slug,
                'count' => count($items),
                'limit' => $limit,
                'offset' => $offset,
            ]);

            $response = [];

            // Add total count when explicitly requested (?request_total=1)
            if ((int) $this->getRequest()->getParam('request_total', 0) === 1) {
                $response['total'] = $exporter->getTotal($exportList);
            }

            $response['items'] = $items;

            $this->sendJson($response, 200);
        } catch (Exception $e) {
            $logger->error('Export error: ' . $e->getMessage());
            $this->sendError('Internal server error', 500);
        }
    }

    /**
     * Validate master token and IP whitelist
     *
     * @param UnusualDope_Uduny_Helper_Data $helper
     * @return string|null
     */
    private function validateAuthentication(UnusualDope_Uduny_Helper_Data $helper): ?string
    {
        $masterToken = $helper->getMasterToken();
        if ($masterToken !== '') {
            $request = $this->getRequest();
            $requestToken = $request->getParam('token')
                ?: $request->getHeader('X-Uduny-Token')
                ?: $this->getAuthorizationHeader();

            if (is_string($requestToken) && strpos($requestToken, 'Bearer ') === 0) {
                $requestToken = substr($requestToken, 7);
            }

            if ($requestToken !== $masterToken) {
                return 'Invalid token';
            }
        }

        $clientIp = $this->getClientIp();
        if (!$helper->isIpAllowed($clientIp)) {
            return 'IP not allowed: ' . $clientIp;
        }

        return null;
    }

    /**
     * Extract Authorization header across PHP-FPM / CGI / Apache setups
     *
     * @return string|null
     */
    private function getAuthorizationHeader(): ?string
    {
        $request = $this->getRequest();
        $header = $request->getHeader('Authorization');
        if ($header) {
            return (string) $header;
        }

        foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $serverKey) {
            $val = $request->getServer($serverKey);
            if ($val) {
                return (string) $val;
            }
        }

        return null;
    }

    /**
     * Determine client IP address
     *
     * @return string
     */
    private function getClientIp(): string
    {
        $request = $this->getRequest();
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'] as $key) {
            $ip = $request->getServer($key);
            if ($ip) {
                $ipStr = (string) $ip;
                if (strpos($ipStr, ',') !== false) {
                    $parts = explode(',', $ipStr);
                    $ipStr = trim($parts[0]);
                }
                return $ipStr;
            }
        }

        return 'unknown';
    }

    /**
     * Send JSON response
     *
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

    /**
     * Send JSON error response
     *
     * @param string $message
     * @param int $code
     * @return void
     */
    private function sendError(string $message, int $code): void
    {
        $this->sendJson([
            'success' => false,
            'error' => $message,
            'code' => $code,
        ], $code);
    }
}
