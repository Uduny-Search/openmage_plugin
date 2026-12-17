<?php
/**
 * Adminhtml Debug Logs Controller (OpenMage)
 */

class UnusualDope_Uduny_Adminhtml_Uduny_DebugController extends Mage_Adminhtml_Controller_Action
{
    /**
     * @return bool
     */
    protected function _isAllowed(): bool
    {
        return (bool) Mage::getSingleton('admin/session')->isAllowed('uduny/debug');
    }

    public function indexAction(): void
    {
        $this->loadLayout()
            ->_setActiveMenu('uduny/debug')
            ->_title($this->__('Uduny'))
            ->_title($this->__('Debug Logs'))
            ->renderLayout();
    }

    public function refreshAction(): void
    {
        /** @var UnusualDope_Uduny_Model_Logger $logger */
        $logger = Mage::getSingleton('uduny/logger');
        $files = [];
        foreach ($logger->getLogFiles() as $file) {
            $files[] = [
                'filename' => $file['filename'],
                'size' => $this->formatBytes((int) $file['size']),
                'modified' => date('Y-m-d H:i:s', (int) $file['modified']),
            ];
        }

        $this->sendJson([
            'success' => true,
            'count' => count($files),
            'files' => $files,
        ]);
    }

    public function viewAction(): void
    {
        $filename = trim((string) $this->getRequest()->getParam('filename', ''));
        if ($filename === '') {
            $this->sendJson(['success' => false, 'message' => $this->__('Missing filename.')]);
            return;
        }

        /** @var UnusualDope_Uduny_Model_Logger $logger */
        $logger = Mage::getSingleton('uduny/logger');
        $contents = $logger->readLogFile($filename);
        if ($contents === null) {
            $this->sendJson(['success' => false, 'message' => $this->__('Log file not found.')]);
            return;
        }

        $this->sendJson([
            'success' => true,
            'filename' => basename($filename),
            'contents' => $contents,
        ]);
    }

    public function deleteAction(): void
    {
        $filename = trim((string) $this->getRequest()->getParam('filename', ''));
        if ($filename === '') {
            $this->sendJson(['success' => false, 'message' => $this->__('Missing filename.')]);
            return;
        }

        /** @var UnusualDope_Uduny_Model_Logger $logger */
        $logger = Mage::getSingleton('uduny/logger');
        $deleted = $logger->deleteLogFile($filename);

        $this->sendJson([
            'success' => $deleted,
            'message' => $deleted
                ? $this->__('Log file deleted.')
                : $this->__('Could not delete log file.'),
        ]);
    }

    public function clearAction(): void
    {
        /** @var UnusualDope_Uduny_Model_Logger $logger */
        $logger = Mage::getSingleton('uduny/logger');
        $count = $logger->clearAllLogs();

        $this->sendJson([
            'success' => true,
            'deleted' => $count,
            'message' => $this->__('Deleted %d log file(s).', $count),
        ]);
    }

    /**
     * @param int $bytes
     * @return string
     */
    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }

    /**
     * @param array $data
     * @return void
     */
    private function sendJson(array $data): void
    {
        $this->getResponse()
            ->setHeader('Content-Type', 'application/json; charset=UTF-8', true)
            ->setBody(json_encode($data));
    }
}
