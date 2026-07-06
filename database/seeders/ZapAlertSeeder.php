<?php

namespace Database\Seeders;

use App\Models\ScanTarget;
use App\Models\ZapAlert;
use App\Models\ZapScanRun;
use Illuminate\Database\Seeder;

class ZapAlertSeeder extends Seeder
{
    public function run(): void
    {
        $targets = ScanTarget::all();
        $totalCreated = 0;

        // Daftar temuan keamanan umum berdasarkan OWASP Top 10
        $alertsByRisk = [
            'High' => [
                ['name' => 'SQL Injection', 'cwe' => 89, 'desc' => 'Parameter tidak difilter dengan baik, memungkinkan injeksi SQL.', 'solution' => 'Gunakan prepared statements atau parameterized queries.'],
                ['name' => 'Cross-Site Scripting (XSS) Reflected', 'cwe' => 79, 'desc' => 'Input pengguna direfleksikan langsung ke halaman tanpa sanitasi.', 'solution' => 'Encode output HTML, gunakan Content Security Policy.'],
                ['name' => 'Cross-Site Scripting (XSS) Stored', 'cwe' => 79, 'desc' => 'Skrip berbahaya disimpan di server dan dijalankan saat halaman diakses.', 'solution' => 'Sanitasi input, encode output, validasi server-side.'],
                ['name' => 'Remote File Inclusion', 'cwe' => 98, 'desc' => 'Aplikasi menyertakan file dari URL eksternal tanpa validasi.', 'solution' => 'Batasi include path, validasi input dengan whitelist.'],
                ['name' => 'Command Injection', 'cwe' => 77, 'desc' => 'Input pengguna diteruskan ke shell command.', 'solution' => 'Hindari exec/system calls, gunakan escapeshellarg().'],
                ['name' => 'Local File Inclusion', 'cwe' => 22, 'desc' => 'Path traversal memungkinkan akses file sensitif.', 'solution' => 'Batasi path akses, gunakan whitelist direktori.'],
                ['name' => 'Insecure Direct Object Reference (IDOR)', 'cwe' => 639, 'desc' => 'ID objek diekspos tanpa otorisasi yang memadai.', 'solution' => 'Implementasi akses kontrol berbasis pengguna.'],
                ['name' => 'Broken Authentication - Session Hijacking', 'cwe' => 384, 'desc' => 'Session token tidak diamankan dengan baik.', 'solution' => 'Gunakan HTTPS, secure cookie flag, regenerasi session.'],
            ],
            'Medium' => [
                ['name' => 'Cross-Site Request Forgery (CSRF)', 'cwe' => 352, 'desc' => 'Token CSRF tidak divalidasi pada form penting.', 'solution' => 'Implementasi token CSRF untuk semua form state-changing.'],
                ['name' => 'Missing Security Headers', 'cwe' => 693, 'desc' => 'Header keamanan seperti X-Frame-Options tidak ada.', 'solution' => 'Tambahkan header: X-Frame-Options, X-XSS-Protection, X-Content-Type-Options.'],
                ['name' => 'Unvalidated Redirects and Forwards', 'cwe' => 601, 'desc' => 'Parameter redirect tidak divalidasi.', 'solution' => 'Jangan gunakan input pengguna untuk redirect.'],
                ['name' => 'Insecure Cookies', 'cwe' => 614, 'desc' => 'Cookie tidak menggunakan Secure dan HttpOnly flags.', 'solution' => 'Set cookie dengan Secure, HttpOnly, SameSite flags.'],
                ['name' => 'Directory Listing Enabled', 'cwe' => 548, 'desc' => 'Direktori publik memperlihatkan daftar file.', 'solution' => 'Nonaktifkan directory listing di konfigurasi web server.'],
                ['name' => 'Information Disclosure - Sensitive Comment', 'cwe' => 200, 'desc' => 'Komentar HTML mengandung informasi sensitif.', 'solution' => 'Hapus komentar debug dari kode produksi.'],
                ['name' => 'Server-Side Request Forgery (SSRF)', 'cwe' => 918, 'desc' => 'Server dapat dipaksa mengakses URL internal.', 'solution' => 'Validasi URL, batasi akses ke resource internal.'],
                ['name' => 'Weak Password Policy', 'cwe' => 521, 'desc' => 'Tidak ada kebijakan password yang kuat.', 'solution' => 'Terapkan minimal panjang password 8 karakter dengan kombinasi huruf, angka, dan simbol.'],
            ],
            'Low' => [
                ['name' => 'SSL Certificate Expired', 'cwe' => 298, 'desc' => 'Sertifikat SSL sudah kedaluwarsa atau akan kedaluwarsa.', 'solution' => 'Perbarui sertifikat SSL sebelum masa berlaku habis.'],
                ['name' => 'Missing X-Content-Type-Options Header', 'cwe' => 693, 'desc' => 'Header X-Content-Type-Options tidak diset.', 'solution' => 'Set header X-Content-Type-Options: nosniff.'],
                ['name' => 'Server Version Disclosure', 'cwe' => 200, 'desc' => 'Header Server memperlihatkan versi software.', 'solution' => 'Konfigurasi web server untuk menyembunyikan versi.'],
                ['name' => 'Cookie Without SameSite Attribute', 'cwe' => 1275, 'desc' => 'Cookie tidak memiliki atribut SameSite.', 'solution' => 'Set SameSite=Lax atau SameSite=Strict pada cookie.'],
                ['name' => 'HTML Form Without CSRF Protection', 'cwe' => 352, 'desc' => 'Form HTML tidak memiliki token CSRF.', 'solution' => 'Tambahkan token CSRF pada setiap form.'],
            ],
            'Informational' => [
                ['name' => 'Login Page Detected', 'cwe' => null, 'desc' => 'Halaman login ditemukan selama pemindaian.', 'solution' => 'Pastikan halaman login menggunakan HTTPS dan memiliki proteksi brute force.'],
                ['name' => 'File Upload Form Detected', 'cwe' => null, 'desc' => 'Form upload file ditemukan.', 'solution' => 'Validasi tipe file, batasi ukuran, simpan di luar webroot.'],
                ['name' => 'Contact Form Detected', 'cwe' => null, 'desc' => 'Form kontak ditemukan.', 'solution' => 'Gunakan CAPTCHA untuk mencegah spam.'],
                ['name' => 'Using Outdated JavaScript Library', 'cwe' => 1104, 'desc' => 'Library JavaScript yang digunakan sudah usang.', 'solution' => 'Perbarui library ke versi terbaru.'],
            ],
        ];

        foreach ($targets as $target) {
            $scanRuns = $target->scanRuns;

            foreach ($alertsByRisk as $risk => $alerts) {
                $numAlerts = match($risk) {
                    'High' => rand(1, 3),
                    'Medium' => rand(2, 5),
                    'Low' => rand(3, 6),
                    'Informational' => rand(2, 4),
                };

                for ($i = 0; $i < $numAlerts; $i++) {
                    $alertData = $alerts[array_rand($alerts)];
                    $scanRun = $scanRuns->random();

                    ZapAlert::create([
                        'target_id' => $target->id,
                        'scan_run_id' => $scanRun->id,
                        'alert_name' => $alertData['name'],
                        'risk_level' => $risk,
                        'confidence' => rand(1, 3),
                        'affected_url' => $target->url . '/' . $this->randomPath(),
                        'description' => $alertData['desc'],
                        'solution' => $alertData['solution'],
                        'cwe_id' => $alertData['cwe'],
                        'first_seen_run_id' => $scanRuns->first()->id,
                        'is_new' => rand(1, 5) === 1,
                        'status' => $this->randomStatus($risk),
                    ]);
                    $totalCreated++;
                }
            }
        }

        $this->command->info("✅ {$totalCreated} alerts berhasil dibuat!");
    }

    private function randomPath(): string
    {
        $paths = [
            'index.php?page=home',
            'login.php',
            'admin/dashboard.php',
            'api/v1/users',
            'search.php?q=test',
            'contact.php',
            'upload.php',
            'download.php?file=report',
            'assets/js/app.js',
            'config.php.bak',
        ];
        return $paths[array_rand($paths)];
    }

    private function randomStatus($risk): string
    {
        // High risk: lebih banyak open
        if ($risk === 'High') {
            return 'open';
        }
        
        $statuses = ['open', 'open', 'open', 'acknowledged', 'false_positive', 'fixed'];
        return $statuses[array_rand($statuses)];
    }
}