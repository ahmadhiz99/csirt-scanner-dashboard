<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class ZapService
{
    protected $client;
    protected $apiKey;
    protected $zapHost;
    protected $zapPort;

    public function __construct()
    {
        $this->zapHost = env('ZAP_HOST', 'localhost');
        $this->zapPort = env('ZAP_PORT', '8090');
        $this->apiKey = env('ZAP_API_KEY', '');
        
        $this->client = new Client([
            'base_uri' => "http://{$this->zapHost}:{$this->zapPort}/",
            'timeout' => 300,
            'verify' => false,
        ]);
    }

    public function checkConnection()
    {
        try {
            $response = $this->client->get('JSON/core/view/version/');
            $data = json_decode($response->getBody(), true);
            return [
                'success' => true,
                'version' => $data['version'] ?? 'unknown',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function spider($url, $maxChildren = 10)
    {
        try {
            $response = $this->client->get('JSON/spider/action/scan/', [
                'query' => [
                    'apikey' => $this->apiKey,
                    'url' => $url,
                    'maxChildren' => $maxChildren,
                    'recurse' => true,
                ]
            ]);
            
            $data = json_decode($response->getBody(), true);
            $scanId = $data['scan'] ?? null;
            
            if (!$scanId) {
                return ['success' => false, 'error' => 'Gagal memulai spider'];
            }
            
            $this->waitForSpiderToComplete($scanId);
            
            return ['success' => true, 'scanId' => $scanId];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    protected function waitForSpiderToComplete($scanId)
    {
        $maxRetries = 60;
        $retry = 0;
        
        while ($retry < $maxRetries) {
            try {
                $response = $this->client->get('JSON/spider/view/status/', [
                    'query' => [
                        'apikey' => $this->apiKey,
                        'scanId' => $scanId,
                    ]
                ]);
                
                $data = json_decode($response->getBody(), true);
                $status = (int)($data['status'] ?? 0);
                
                if ($status >= 100) {
                    return true;
                }
                
                sleep(5);
                $retry++;
            } catch (\Exception $e) {
                sleep(5);
                $retry++;
            }
        }
        
        throw new \Exception('Spider timeout setelah 5 menit');
    }

    public function activeScan($url)
    {
        try {
            $response = $this->client->get('JSON/ascan/action/scan/', [
                'query' => [
                    'apikey' => $this->apiKey,
                    'url' => $url,
                    'recurse' => true,
                    'inScopeOnly' => false,
                    'scanPolicyName' => '',
                    'method' => '',
                    'postData' => '',
                ]
            ]);
            
            $data = json_decode($response->getBody(), true);
            $scanId = $data['scan'] ?? null;
            
            if (!$scanId) {
                return ['success' => false, 'error' => 'Gagal memulai active scan'];
            }
            
            $this->waitForActiveScanToComplete($scanId);
            
            return ['success' => true, 'scanId' => $scanId];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    protected function waitForActiveScanToComplete($scanId)
    {
        $maxRetries = 120;
        $retry = 0;
        
        while ($retry < $maxRetries) {
            try {
                $response = $this->client->get('JSON/ascan/view/status/', [
                    'query' => [
                        'apikey' => $this->apiKey,
                        'scanId' => $scanId,
                    ]
                ]);
                
                $data = json_decode($response->getBody(), true);
                $status = (int)($data['status'] ?? 0);
                
                if ($status >= 100) {
                    return true;
                }
                
                sleep(5);
                $retry++;
            } catch (\Exception $e) {
                sleep(5);
                $retry++;
            }
        }
        
        throw new \Exception('Active scan timeout setelah 10 menit');
    }

    public function getAlerts($url = '', $risk = '')
    {
        try {
            $params = [
                'apikey' => $this->apiKey,
                'baseurl' => $url,
                'start' => 0,
                'count' => 1000,
            ];
            
            if ($risk) {
                $params['risk'] = $risk;
            }
            
            $response = $this->client->get('JSON/core/view/alerts/', [
                'query' => $params
            ]);
            
            $data = json_decode($response->getBody(), true);
            return [
                'success' => true,
                'alerts' => $data['alerts'] ?? [],
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function fullScan($url)
    {
        // 1. Cek koneksi
        $connection = $this->checkConnection();
        if (!$connection['success']) {
            return [
                'success' => false,
                'error' => 'Tidak terhubung ke ZAP: ' . $connection['error'],
            ];
        }

        // 2. Spider
        $spider = $this->spider($url);
        if (!$spider['success']) {
            return [
                'success' => false,
                'error' => 'Spider gagal: ' . $spider['error'],
            ];
        }

        // 3. Active Scan
        $activeScan = $this->activeScan($url);
        if (!$activeScan['success']) {
            return [
                'success' => false,
                'error' => 'Active scan gagal: ' . $activeScan['error'],
            ];
        }

        // 4. Get Alerts
        $alerts = $this->getAlerts($url);
        
        return [
            'success' => true,
            'alerts' => $alerts['alerts'] ?? [],
        ];
    }
}