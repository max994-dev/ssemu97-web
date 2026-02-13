<?php
require_once dirname(__FILE__) . '/../vendor/GeoIP2/vendor/autoload.php';
use GeoIp2\Database\Reader;

class GeoIP2
{
    private $reader;

    public function __construct()
    {
        // Try multiple possible paths
        $possiblePaths = [
            BASE_PATH . '/app/vendor/GeoIP2/vendor/GeoLite2-City.mmdb',
            dirname(__FILE__) . '/../vendor/GeoIP2/vendor/GeoLite2-City.mmdb',
            __DIR__ . '/../vendor/GeoIP2/vendor/GeoLite2-City.mmdb',
        ];
        
        $dbPath = null;
        foreach ($possiblePaths as $path) {
            $realPath = realpath($path);
            if ($realPath && file_exists($realPath) && is_readable($realPath)) {
                $dbPath = $realPath;
                break;
            }
        }
        
        if (!$dbPath) {
            throw new Exception('GeoLite2-City.mmdb database file not found or not readable. Tried paths: ' . implode(', ', $possiblePaths));
        }
        
        $this->reader = new Reader($dbPath);
    }

    public function getCountryAndCity($ip)
    {
        try {
            $record = $this->reader->city($ip);

            return [
                'country' => $record->country->name,
                'city' => $record->city->name
            ];
        } catch (Exception $e) {
            return false;
        }
    }

    public function getCountry($ip)
    {
        try {
            $record = $this->reader->city($ip);

            return $record->country->name;
        } catch (Exception $e) {
            return false;
        }
    }
}