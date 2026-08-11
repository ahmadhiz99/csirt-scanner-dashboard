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
            $response = $this->client->get('JSON/core/view/version/', [
                'query' => [
                    'apikey' => $this->apiKey,
                ]
            ]);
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

            if ($scanId === null || $scanId === '') {
                return ['success' => false, 'error' => 'Gagal memulai spider'];
            }
            
            $this->waitForSpiderToComplete($scanId);

	    sleep(3);
            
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

    // Karena instance menumpuk perlu adanya disable Dom XSS
    public function disableClientSideScanners()
    {
        try {
            // 40026 = Cross Site Scripting (DOM Based)
            // Tambahkan ID lain di sini kalau ada rule client-side lain yang mau dimatikan
            $domXssIds = '40026';

            $response = $this->client->get('JSON/ascan/action/disableScanners/', [
                'query' => [
                    'apikey' => $this->apiKey,
                    'ids' => $domXssIds,
                ]
            ]);

            $data = json_decode($response->getBody(), true);
            return ['success' => ($data['Result'] ?? '') === 'OK'];
        } catch (\Exception $e) {
            Log::error('Gagal disable client-side scanners: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // Melakukan reset session ZAP untuk membersihkan state sebelumnya, terutama untuk menghindari rule client-side yang menumpuk
    public function resetSession()
    {
        try {
            $response = $this->client->get('JSON/core/action/newSession/', [
                'query' => [
                    'apikey' => $this->apiKey,
                    'name' => '',
                    'overwrite' => 'true',
                ]
            ]);
            $data = json_decode($response->getBody(), true);
            return ['success' => ($data['Result'] ?? '') === 'OK'];
        } catch (\Exception $e) {
            Log::error('Gagal reset sesi ZAP: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    protected function getBrowserPids()
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $output = shell_exec('powershell -Command "Get-Process firefox,geckodriver -ErrorAction SilentlyContinue | Select-Object -ExpandProperty Id"');
        } else {
            $output = shell_exec("pgrep -f 'firefox|geckodriver' 2>/dev/null");
        }

        return array_filter(array_map('trim', explode("\n", $output ?? '')));
    }

    protected function killPids(array $pids)
    {
        foreach ($pids as $pid) {
            if (PHP_OS_FAMILY === 'Windows') {
                exec("taskkill /F /PID " . escapeshellarg($pid) . " 2>NUL");
            } else {
                exec("kill -9 " . escapeshellarg($pid) . " 2>/dev/null");
            }
        }
    }

    public function forceKillBrowserProcesses()
    {
        try {
            if (PHP_OS_FAMILY === 'Windows') {
                exec('taskkill /F /IM geckodriver.exe /T 2>NUL');
                exec('taskkill /F /IM firefox.exe /T 2>NUL');
            } else {
                exec("pkill -9 -f 'geckodriver' 2>/dev/null");
                exec("pkill -9 -f 'firefox' 2>/dev/null");
            }
            return ['success' => true];
        } catch (\Exception $e) {
            Log::error('Gagal force kill browser processes: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // public function activeScan($url)
    // {
    //     try {
    //         $response = $this->client->get('JSON/ascan/action/scan/', [
    //             'query' => [
    //                 'apikey' => $this->apiKey,
    //                 'url' => $url,
    //                 'recurse' => true,
    //                 'inScopeOnly' => false,
    //                 'scanPolicyName' => '',
    //                 'method' => '',
    //                 'postData' => '',
    //             ]
    //         ]);
            
    //         $data = json_decode($response->getBody(), true);
    //         $scanId = $data['scan'] ?? null;
            
    //         if (!$scanId) {
    //             return ['success' => false, 'error' => 'Gagal memulai active scan'];
    //         }
            
    //         $this->waitForActiveScanToComplete($scanId);
            
    //         return ['success' => true, 'scanId' => $scanId];
    //     } catch (\Exception $e) {
    //         return ['success' => false, 'error' => $e->getMessage()];
    //     }
    // }

    public function activeScan($url)
    {
        try {
            $response = $this->client->get('JSON/ascan/action/scan/', [
                'query' => [
                    'apikey' => $this->apiKey,
                    'url' => $url,
                    'recurse' => 'true',
                    'inScopeOnly' => 'false',
                    'scanPolicyName' => '',
                    'method' => '',
                    'postData' => '',
                ]
            ]);

            $body = (string) $response->getBody();
            Log::info('ZAP activeScan raw response: ' . $body);

            $data = json_decode($response->getBody(), true);
            $scanId = $data['scan'] ?? null;

            if ($scanId === null || $scanId === '') {
                return ['success' => false, 'error' => 'Gagal memulai active scan'];
            }

            $this->waitForActiveScanToComplete($scanId);

            return ['success' => true, 'scanId' => $scanId];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // protected function waitForActiveScanToComplete($scanId)
    // {
    //     $maxRetries = 120;
    //     $retry = 0;
        
    //     while ($retry < $maxRetries) {
    //         try {
    //             $response = $this->client->get('JSON/ascan/view/status/', [
    //                 'query' => [
    //                     'apikey' => $this->apiKey,
    //                     'scanId' => $scanId,
    //                 ]
    //             ]);
                
    //             $data = json_decode($response->getBody(), true);
    //             $status = (int)($data['status'] ?? 0);
                
    //             if ($status >= 100) {
    //                 return true;
    //             }
                
    //             sleep(5);
    //             $retry++;
    //         } catch (\Exception $e) {
    //             sleep(5);
    //             $retry++;
    //         }
    //     }
        
    //     throw new \Exception('Active scan timeout setelah 10 menit');
    // }

    protected function waitForActiveScanToComplete($scanId)
    {
        $maxRetries = 240; // naikkan jadi 20 menit
        $retry = 0;
        $lastStatus = -1;
        $stuckCount = 0;

        while ($retry < $maxRetries) {
            try {
                $response = $this->client->get('JSON/ascan/view/status/', [
                    'query' => ['apikey' => $this->apiKey, 'scanId' => $scanId]
                ]);

                $data = json_decode($response->getBody(), true);
                $status = (int)($data['status'] ?? 0);

                Log::info("ZAP activeScan progress: scanId={$scanId}, status={$status}%");

                if ($status >= 100) {
                    return true;
                }

                // Deteksi stuck: kalau progress sama persis selama 6x cek berturut-turut (30 detik), anggap macet
                if ($status === $lastStatus) {
                    $stuckCount++;
                    if ($stuckCount >= 24) { // 24 x 5s = 2 menit tanpa progress sama sekali
                        throw new \Exception("Active scan macet di {$status}% selama 2 menit, dihentikan lebih awal");
                    }
                } else {
                    $stuckCount = 0;
                    $lastStatus = $status;
                }

                sleep(5);
                $retry++;
            } catch (\Exception $e) {
                if (str_contains($e->getMessage(), 'macet')) {
                    throw $e; // lempar lagi supaya ditangkap di RunAutoScan
                }
                sleep(5);
                $retry++;
            }
        }

        throw new \Exception('Active scan timeout setelah ' . round($maxRetries * 5 / 60) . ' menit');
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
