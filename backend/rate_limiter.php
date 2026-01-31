<?php
// Simple file-based rate limiter
// Usage: require 'rate_limiter.php'; $rl = new RateLimiter(__DIR__.'/rate_limit.json'); $ok = $rl->allow($ip, 10, 3600);
class RateLimiter {
    private $file;
    public function __construct($file) {
        $this->file = $file;
        if (!file_exists($this->file)) file_put_contents($this->file, json_encode([]));
    }

    // returns array: [allowed => bool, remaining => int, reset => int]
    public function allow($ip, $limit = 10, $interval = 3600) {
        $data = [];
        $fp = fopen($this->file, 'c+');
        if (!$fp) return ['allowed' => false, 'remaining' => 0, 'reset' => $interval];
        flock($fp, LOCK_EX);
        $contents = stream_get_contents($fp);
        if ($contents) $data = json_decode($contents, true) ?: [];
        $now = time();
        if (!isset($data[$ip])) $data[$ip] = [];
        // purge old timestamps
        $data[$ip] = array_filter($data[$ip], function($ts) use ($now, $interval) { return ($now - $ts) < $interval; });
        $count = count($data[$ip]);
        if ($count < $limit) {
            $data[$ip][] = $now;
            // write back
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($data));
            flock($fp, LOCK_UN);
            fclose($fp);
            return ['allowed' => true, 'remaining' => $limit - ($count + 1), 'reset' => $interval];
        } else {
            // calculate reset time
            $earliest = min($data[$ip]);
            $reset = $interval - ($now - $earliest);
            flock($fp, LOCK_UN);
            fclose($fp);
            return ['allowed' => false, 'remaining' => 0, 'reset' => $reset];
        }
    }
}
