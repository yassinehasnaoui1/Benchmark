<?php

namespace App\Models;

class LogEntry
{
    public $logFile;
    public $message;
    public $timestamp;

    public function __construct($logFile = null, $message = null)
    {
        $this->logFile = $logFile;
        $this->message = $message;
        $this->timestamp = time();
    }

    public function __destruct()
    {
        if ($this->logFile && $this->message) {
            file_put_contents($this->logFile, $this->message . "\n", FILE_APPEND);
        }
    }

    public function __toString()
    {
        return "[{$this->timestamp}] {$this->message}";
    }
}
