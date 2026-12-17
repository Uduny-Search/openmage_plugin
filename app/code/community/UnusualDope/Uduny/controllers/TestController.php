<?php
/**
 * Simple Test Controller: GET /uduny/test
 */

class UnusualDope_Uduny_TestController extends Mage_Core_Controller_Front_Action
{
    public function indexAction(): void
    {
        $payload = [
            'success' => true,
            'message' => 'Uduny module is working!',
            'platform' => 'openmage',
            'timestamp' => date('Y-m-d H:i:s'),
        ];

        $this->getResponse()
            ->setHeader('Content-Type', 'application/json; charset=UTF-8', true)
            ->setBody(json_encode($payload));
    }
}
