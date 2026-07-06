<?php

namespace Database\Seeders;

use App\Models\ScanTarget;
use App\Models\NotificationLog;
use Illuminate\Database\Seeder;

class NotificationLogSeeder extends Seeder
{
    public function run(): void
    {
        $targets = ScanTarget::all();
        $totalCreated = 0;

        $notifications = [
            'downtime' => [
                'messages' => [
                    '⚠️ DOWN: {name} tidak dapat diakses. HTTP {status} - {time}',
                    '🚨 Alert: {name} mengalami downtime. Waktu respon {ms}ms',
                    '❌ {name} timeout setelah 30 detik. Server mungkin mati.',
                    '🔴 CRITICAL: {name} mengembalikan HTTP {status}',
                ],
                'channel' => 'telegram',
            ],
            'defacement' => [
                'messages' => [
                    '🚨 DEFACEMENT: Konten {name} berubah! Hash berbeda dari baseline.',
                    '🔴 SUSPICIOUS: Keyword mencurigakan ditemukan di {name}',
                    '⚠️ PERINGATAN DINI: {name} terindikasi defacement.',
                ],
                'channel' => 'telegram',
            ],
            'new_vuln_high' => [
                'messages' => [
                    '🔴 High Vulnerability: "{alert}" ditemukan di {name} - CWE-{cwe}',
                    '🚨 KRITIS: Temuan High baru pada {name}: {alert}',
                    '⚠️ Segera tindak lanjuti: {alert} pada {name}',
                ],
                'channel' => 'telegram',
            ],
            'new_vuln_medium' => [
                'messages' => [
                    '🟡 Medium Vulnerability: "{alert}" pada {name} - CWE-{cwe}',
                    '📋 Temuan Medium baru: {alert} di {name}',
                ],
                'channel' => 'telegram',
            ],
            'domain_recovered' => [
                'messages' => [
                    '✅ RECOVERED: {name} sudah kembali normal setelah {duration} menit downtime.',
                    '🟢 {name} online kembali. Downtime: {duration} menit.',
                ],
                'channel' => 'telegram',
            ],
            'scan_completed' => [
                'messages' => [
                    '✅ Scan selesai: {name} - {type} scan. Ditemukan: {high} High, {medium} Medium, {low} Low',
                    '📊 Hasil scan {name}: {high} High, {medium} Medium, {low} Low dalam {duration} menit',
                ],
                'channel' => 'telegram',
            ],
        ];

        // Notifikasi 7 hari ke belakang
        foreach ($targets as $target) {
            $numNotifs = rand(5, 15);
            
            for ($i = 0; $i < $numNotifs; $i++) {
                $type = array_rand($notifications);
                $template = $notifications[$type]['messages'][array_rand($notifications[$type]['messages'])];
                
                $message = str_replace(
                    ['{name}', '{status}', '{time}', '{ms}', '{alert}', '{cwe}', '{duration}', '{type}', '{high}', '{medium}', '{low}'],
                    [
                        $target->name,
                        rand(200, 504),
                        now()->subHours(rand(1, 168))->format('H:i:s'),
                        rand(100, 3000),
                        ['SQL Injection', 'XSS', 'CSRF', 'LFI', 'RFI'][rand(0, 4)],
                        rand(79, 918),
                        rand(5, 120),
                        ['baseline', 'active'][rand(0, 1)],
                        rand(0, 5),
                        rand(0, 10),
                        rand(0, 15),
                    ],
                    $template
                );

                NotificationLog::create([
                    'target_id' => $target->id,
                    'notif_type' => $type,
                    'message' => $message,
                    'sent_at' => now()->subHours(rand(1, 168))->subMinutes(rand(0, 59)),
                    'channel' => $notifications[$type]['channel'],
                ]);
                $totalCreated++;
            }
        }

        // Notifikasi global (tanpa target)
        $globalNotifs = [
            ['type' => 'system', 'message' => '🔄 Sistem monitoring di-restart untuk pemeliharaan rutin.', 'channel' => 'telegram'],
            ['type' => 'system', 'message' => '📈 Rata-rata uptime 30 hari: 98.7% - Ada 3 domain dengan uptime < 95%', 'channel' => 'telegram'],
            ['type' => 'report', 'message' => '📊 Laporan mingguan CSIRT siap. Total: 15 High, 34 Medium, 52 Low', 'channel' => 'email'],
            ['type' => 'update', 'message' => '🆙 ZAP Scanner diupdate ke versi 2.14.0', 'channel' => 'telegram'],
        ];

        foreach ($globalNotifs as $notif) {
            NotificationLog::create([
                'target_id' => null,
                'notif_type' => $notif['type'],
                'message' => $notif['message'],
                'sent_at' => now()->subHours(rand(1, 72)),
                'channel' => $notif['channel'],
            ]);
            $totalCreated++;
        }

        $this->command->info("✅ {$totalCreated} notification logs berhasil dibuat!");
    }
}