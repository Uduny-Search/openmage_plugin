<?php
/**
 * Adminhtml Debug Logs Block
 */

class UnusualDope_Uduny_Block_Adminhtml_Debug extends Mage_Adminhtml_Block_Template
{
    /**
     * @return bool
     */
    public function isDebugModeEnabled(): bool
    {
        return Mage::helper('uduny')->isDebugMode();
    }

    /**
     * @return string
     */
    public function getLogDirectory(): string
    {
        return Mage::getSingleton('uduny/logger')->getLogDirectory();
    }

    /**
     * @return array
     */
    public function getLogFiles(): array
    {
        $files = [];
        foreach (Mage::getSingleton('uduny/logger')->getLogFiles() as $file) {
            $files[] = [
                'filename' => $file['filename'],
                'size' => $this->formatBytes((int) $file['size']),
                'modified' => date('Y-m-d H:i:s', (int) $file['modified']),
            ];
        }
        return $files;
    }

    /**
     * @return string
     */
    public function getRefreshUrl(): string
    {
        return (string) $this->getUrl('adminhtml/uduny_debug/refresh');
    }

    /**
     * @return string
     */
    public function getViewUrl(): string
    {
        return (string) $this->getUrl('adminhtml/uduny_debug/view');
    }

    /**
     * @return string
     */
    public function getDeleteUrl(): string
    {
        return (string) $this->getUrl('adminhtml/uduny_debug/delete');
    }

    /**
     * @return string
     */
    public function getClearUrl(): string
    {
        return (string) $this->getUrl('adminhtml/uduny_debug/clear');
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
}
