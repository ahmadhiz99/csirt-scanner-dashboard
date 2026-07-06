<?php

namespace Database\Seeders;

use App\Models\ScanTarget;
use Illuminate\Database\Seeder;

class ScanTargetSeeder extends Seeder
{
    public function run(): void
    {
        $targets = [
            // Domain Pemerintahan Kabupaten Barito Utara
            [
                'name' => 'Portal Utama Kab. Barito Utara',
                'url' => 'https://baritoutarakab.go.id',
                'opd_pemilik' => 'Diskominfo',
                'has_server_access' => true,
                'server_host' => '103.25.xx.1',
                'notes' => 'Server utama di PDN',
            ],
            [
                'name' => 'Website Diskominfo',
                'url' => 'https://diskominfo.baritoutarakab.go.id',
                'opd_pemilik' => 'Diskominfo',
                'has_server_access' => true,
                'server_host' => '103.25.xx.2',
                'notes' => 'Akses SSH via jump box',
            ],
            [
                'name' => 'Website Disdukcapil',
                'url' => 'https://disdukcapil.baritoutarakab.go.id',
                'opd_pemilik' => 'Disdukcapil',
                'has_server_access' => false,
                'server_host' => null,
                'notes' => 'Hosting eksternal',
            ],
            [
                'name' => 'Website Bappeda',
                'url' => 'https://bappeda.baritoutarakab.go.id',
                'opd_pemilik' => 'Bappeda',
                'has_server_access' => false,
                'server_host' => null,
                'notes' => null,
            ],
            [
                'name' => 'Website BPKAD',
                'url' => 'https://bpkad.baritoutarakab.go.id',
                'opd_pemilik' => 'BPKAD',
                'has_server_access' => false,
                'server_host' => null,
                'notes' => 'Hosting bersama dengan Diskominfo',
            ],
            [
                'name' => 'Website Inspektorat',
                'url' => 'https://inspektorat.baritoutarakab.go.id',
                'opd_pemilik' => 'Inspektorat',
                'has_server_access' => false,
                'server_host' => null,
                'notes' => null,
            ],
            [
                'name' => 'Website Dinas Pendidikan',
                'url' => 'https://disdik.baritoutarakab.go.id',
                'opd_pemilik' => 'Disdik',
                'has_server_access' => true,
                'server_host' => '103.25.xx.3',
                'notes' => 'Server di Dinas Pendidikan',
            ],
            [
                'name' => 'Website Dinas Kesehatan',
                'url' => 'https://dinkes.baritoutarakab.go.id',
                'opd_pemilik' => 'Dinkes',
                'has_server_access' => false,
                'server_host' => null,
                'notes' => 'Hosting eksternal',
            ],
            [
                'name' => 'Website Dinas PUPR',
                'url' => 'https://pupr.baritoutarakab.go.id',
                'opd_pemilik' => 'PUPR',
                'has_server_access' => false,
                'server_host' => null,
                'notes' => null,
            ],
            [
                'name' => 'Website Setda',
                'url' => 'https://setda.baritoutarakab.go.id',
                'opd_pemilik' => 'Setda',
                'has_server_access' => true,
                'server_host' => '103.25.xx.4',
                'notes' => 'Server dengan akses terbatas',
            ],
            [
                'name' => 'SIPD (Sistem Informasi Pembangunan Daerah)',
                'url' => 'https://sipd.baritoutarakab.go.id',
                'opd_pemilik' => 'Bappeda',
                'has_server_access' => true,
                'server_host' => '103.25.xx.5',
                'notes' => 'Aplikasi internal',
            ],
            [
                'name' => 'E-Office',
                'url' => 'https://eoffice.baritoutarakab.go.id',
                'opd_pemilik' => 'Diskominfo',
                'has_server_access' => true,
                'server_host' => '103.25.xx.6',
                'notes' => 'Aplikasi perkantoran elektronik',
            ],
            [
                'name' => 'Website Dinas Pertanian',
                'url' => 'https://pertanian.baritoutarakab.go.id',
                'opd_pemilik' => 'Dinas Pertanian',
                'has_server_access' => false,
                'server_host' => null,
                'notes' => null,
            ],
            [
                'name' => 'Website Dinas Perdagangan',
                'url' => 'https://disdag.baritoutarakab.go.id',
                'opd_pemilik' => 'Disdag',
                'has_server_access' => false,
                'server_host' => null,
                'notes' => null,
            ],
            [
                'name' => 'Website Dinas Sosial',
                'url' => 'https://dinsos.baritoutarakab.go.id',
                'opd_pemilik' => 'Dinsos',
                'has_server_access' => false,
                'server_host' => null,
                'notes' => 'Hosting bersama',
            ],
        ];

        foreach ($targets as $data) {
            ScanTarget::create($data);
        }

        $this->command->info('✅ ' . count($targets) . ' target domain berhasil dibuat!');
    }
}