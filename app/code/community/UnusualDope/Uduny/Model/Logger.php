<?php
/**
 * Uduny Daily File Logger (var/log/uduny/YYYY-MM-DD.log)
 */

class UnusualDope_Uduny_Model_Logger
{
    /**
     * Log debug message (only when debug mode is enabled)
     *
     * @param string $message
     * @param array $context
     * @return void
     */
    public function debug(string $message, array $context = []): void
    {
        /** @var UnusualDope_Uduny_Helper_Data $helper */
        $helper = Mage::helper('uduny');
        if ($helper->isDebugMode()) {
            $this->log('DEBUG', $message, $context);
        }
    }

    /**
     * Log info message
     *
     * @param string $message
     * @param array $context
     * @return void
     */
    public function info(string $message, array $context = []): void
    {
        $this->log('INFO', $message, $context);
    }

    /**
     * Log error message
     *
     * @param string $message
     * @param array $context
     * @return void
     */
    public function error(string $message, array $context = []): void
    {
        $this->log('ERROR', $message, $context);
    }

    /**
     * Get log directory path
     *
     * @return string
     */
    public function getLogDirectory(): string
    {
        return Mage::getBaseDir('var') . DS . 'log' . DS . 'uduny';
    }

    /**
     * Get all log files sorted by filename descending
     *
     * @return array
     */
    public function getLogFiles(): array
    {
        $logDir = $this->getLogDirectory();
        $files = [];

        if (is_dir($logDir)) {
            $entries = @scandir($logDir) ?: [];
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $fullPath = $logDir . DS . $entry;
                if (is_file($fullPath) && pathinfo($fullPath, PATHINFO_EXTENSION) === 'log') {
                    $files[$entry] = [
                        'path' => $fullPath,
                        'filename' => $entry,
                        'size' => (int) (@filesize($fullPath) ?: 0),
                        'modified' => (int) (@filemtime($fullPath) ?: 0),
                    ];
                }
            }
        }

        krsort($files);
        return $files;
    }

    /**
     * Read log file contents safely
     *
     * @param string $filename
     * @return string|null
     */
    public function readLogFile(string $filename): ?string
    {
        $safe = basename($filename);
        if (pathinfo($safe, PATHINFO_EXTENSION) !== 'log') {
            return null;
        }

        $logFile = $this->getLogDirectory() . DS . $safe;
        if (is_file($logFile) && is_readable($logFile)) {
            $contents = @file_get_contents($logFile);
            return $contents !== false ? $contents : null;
        }

        return null;
    }

    /**
     * Delete a single log file safely
     *
     * @param string $filename
     * @return bool
     */
    public function deleteLogFile(string $filename): bool
    {
        $safe = basename($filename);
        if (pathinfo($safe, PATHINFO_EXTENSION) !== 'log') {
            return false;
        }

        $logFile = $this->getLogDirectory() . DS . $safe;
        if (is_file($logFile)) {
            return (bool) @unlink($logFile);
        }

        return false;
    }

    /**
     * Delete all log files
     *
     * @return int
     */
    public function clearAllLogs(): int
    {
        $count = 0;
        foreach ($this->getLogFiles() as $file) {
            if ($this->deleteLogFile($file['filename'])) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Append formatted log line
     *
     * @param string $level
     * @param string $message
     * @param array $context
     * @return void
     */
    private function log(string $level, string $message, array $context = []): void
    {
        try {
            $logDir = $this->getLogDirectory();
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0775, true);
            }

            $logFile = $logDir . DS . date('Y-m-d') . '.log';
            $timestamp = date('Y-m-d H:i:s');
            $contextStr = !empty($context) ? ' ' . json_encode($context) : '';
            $line = "[{$timestamp}] [{$level}] {$message}{$contextStr}" . PHP_EOL;

            @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
        } catch (Exception $e) {
            // Never break storefront or export on logging errors
        }
    }
}
