<?php
/**
 * Logger Class
 * 
 * Handles all logging operations for the application with different log levels
 * and formatted output
 */
class Logger {
    private static $instance = null;
    private $logFile;
    private $logLevel;
    private $rotateSize;
    private $maxFiles;

    private const LEVEL_ERROR = 'ERROR';
    private const LEVEL_WARNING = 'WARNING';
    private const LEVEL_INFO = 'INFO';
    private const LEVEL_DEBUG = 'DEBUG';

    private const LOG_LEVELS = [
        self::LEVEL_DEBUG => 0,
        self::LEVEL_INFO => 1,
        self::LEVEL_WARNING => 2,
        self::LEVEL_ERROR => 3
    ];

    private function __construct() {
        $this->logFile = __DIR__ . '/../logs/app.log';
        $this->logLevel = self::LEVEL_INFO; // Default level
        $this->rotateSize = 5 * 1024 * 1024; // 5MB
        $this->maxFiles = 5;
        
        // Create logs directory if it doesn't exist
        if (!is_dir(dirname($this->logFile))) {
            mkdir(dirname($this->logFile), 0755, true);
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Set the minimum log level
     * @param string $level
     */
    public function setLogLevel($level) {
        if (isset(self::LOG_LEVELS[$level])) {
            $this->logLevel = $level;
        }
    }

    /**
     * Log an error message
     * @param string $message
     * @param array $context
     */
    public function error($message, array $context = []) {
        $this->log(self::LEVEL_ERROR, $message, $context);
    }

    /**
     * Log a warning message
     * @param string $message
     * @param array $context
     */
    public function warning($message, array $context = []) {
        $this->log(self::LEVEL_WARNING, $message, $context);
    }

    /**
     * Log an info message
     * @param string $message
     * @param array $context
     */
    public function info($message, array $context = []) {
        $this->log(self::LEVEL_INFO, $message, $context);
    }

    /**
     * Log a debug message
     * @param string $message
     * @param array $context
     */
    public function debug($message, array $context = []) {
        $this->log(self::LEVEL_DEBUG, $message, $context);
    }

    /**
     * Write a log entry
     * @param string $level
     * @param string $message
     * @param array $context
     */
    private function log($level, $message, array $context = []) {
        if (self::LOG_LEVELS[$level] < self::LOG_LEVELS[$this->logLevel]) {
            return;
        }

        $this->rotate();
        
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = empty($context) ? '' : json_encode($context);
        
        // Get the calling file and line
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
        $caller = isset($trace[1]) ? basename($trace[1]['file']) . ':' . $trace[1]['line'] : 'unknown';
        
        // Format: [TIMESTAMP] LEVEL [FILE:LINE] MESSAGE {CONTEXT}
        $logEntry = sprintf(
            "[%s] %s [%s] %s %s\n",
            $timestamp,
            str_pad($level, 7),
            $caller,
            $message,
            $contextStr
        );
        
        file_put_contents($this->logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }

    /**
     * Rotate log files if size exceeds limit
     */
    private function rotate() {
        if (!file_exists($this->logFile) || filesize($this->logFile) < $this->rotateSize) {
            return;
        }
        
        // Remove oldest log file if it exists
        $oldestLog = $this->logFile . '.' . $this->maxFiles;
        if (file_exists($oldestLog)) {
            unlink($oldestLog);
        }
        
        // Shift existing log files
        for ($i = $this->maxFiles - 1; $i >= 1; $i--) {
            $oldFile = $this->logFile . '.' . $i;
            $newFile = $this->logFile . '.' . ($i + 1);
            if (file_exists($oldFile)) {
                rename($oldFile, $newFile);
            }
        }
        
        // Rename current log file
        rename($this->logFile, $this->logFile . '.1');
    }

    /**
     * Clean up old log files
     * @param int $days Number of days to keep logs
     */
    public function cleanup($days = 30) {
        $cutoff = time() - ($days * 24 * 60 * 60);
        
        for ($i = 1; $i <= $this->maxFiles; $i++) {
            $logFile = $this->logFile . '.' . $i;
            if (file_exists($logFile) && filemtime($logFile) < $cutoff) {
                unlink($logFile);
            }
        }
    }
}

    /**
     * Log an info message
     * @param string $message
     * @param array $context
     */
    public function info($message, array $context = []) {
        $this->log(self::LEVEL_INFO, $message, $context);
    }

    /**
     * Log a debug message
     * @param string $message
     * @param array $context
     */
    public function debug($message, array $context = []) {
        $this->log(self::LEVEL_DEBUG, $message, $context);
    }

    /**
     * Write log entry
     * @param string $level
     * @param string $message
     * @param array $context
     */
    private function log($level, $message, array $context = []) {
        $date = new DateTime();
        $logMessage = sprintf(
            "[%s] %s: %s %s\n",
            $date->format('Y-m-d H:i:s'),
            $level,
            $this->interpolate($message, $context),
            !empty($context) ? json_encode($context) : ''
        );

        file_put_contents($this->logFile, $logMessage, FILE_APPEND);

        // If in development environment, also write to error log
        if ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_ADDR'] === '127.0.0.1') {
            error_log($logMessage);
        }
    }

    /**
     * Interpolate message with context values
     * @param string $message
     * @param array $context
     * @return string
     */
    private function interpolate($message, array $context = []) {
        $replace = [];
        foreach ($context as $key => $val) {
            if (is_string($val) || is_numeric($val)) {
                $replace['{' . $key . '}'] = $val;
            }
        }
        return strtr($message, $replace);
    }

    /**
     * Set the minimum log level
     * @param string $level
     */
    public function setLogLevel($level) {
        $this->logLevel = $level;
    }
}
?>
