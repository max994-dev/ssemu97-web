<?php

function cache_get($key, $ttl = 60)
{
    $cacheFile = BASE_PATH . '/cache/' . md5($key) . '.cache';
    
    if (!file_exists($cacheFile)) {
        return false;
    }
    
    $data = @unserialize(file_get_contents($cacheFile));
    
    if ($data === false || (time() - $data['time']) > $ttl) {
        @unlink($cacheFile);
        return false;
    }
    
    return $data['value'];
}

function cache_set($key, $value, $ttl = 60)
{
    $cacheDir = BASE_PATH . '/cache';
    
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0755, true);
    }
    
    $cacheFile = $cacheDir . '/' . md5($key) . '.cache';
    
    $data = [
        'time' => time(),
        'value' => $value
    ];
    
    @file_put_contents($cacheFile, serialize($data), LOCK_EX);
}

function cache_delete($key)
{
    $cacheFile = BASE_PATH . '/cache/' . md5($key) . '.cache';
    @unlink($cacheFile);
}

function cache_clear()
{
    $cacheDir = BASE_PATH . '/cache';
    if (is_dir($cacheDir)) {
        $files = glob($cacheDir . '/*.cache');
        foreach ($files as $file) {
            @unlink($file);
        }
    }
}
