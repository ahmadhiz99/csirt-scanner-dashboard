<?php

namespace Database\Seeders;

use App\Models\ScanTarget;
use Illuminate\Database\Seeder;

class ScanTargetSeeder extends Seeder
{
    public function run(): void
    {
        $targets = [
            ['name' => 'Aset NOC', 'url' => 'http://asetnoc.baritoutarakab.go.id/'],
            ['name' => 'Website Bappeda', 'url' => 'http://bappeda.baritoutarakab.go.id/'],
            ['name' => 'Portal Utama Kab. Barito Utara', 'url' => 'http://baritoutarakab.go.id/'],
            ['name' => 'Portal Utama (cPanel Alias)', 'url' => 'http://baritoutarakab.go.id.103-247-8-47.cpanel.site/'],
            ['name' => 'Batara FM', 'url' => 'http://batarafm.baritoutarakab.go.id/'],
            ['name' => 'Berita Barito Utara', 'url' => 'http://berita.baritoutarakab.go.id/'],
            ['name' => 'BKPSDM', 'url' => 'http://bkpsdm.baritoutarakab.go.id/'],
            ['name' => 'Capil', 'url' => 'http://capil.baritoutarakab.go.id/'],
            ['name' => 'Coba Batara FM', 'url' => 'http://coba.batarafm.baritoutarakab.go.id/'],
            ['name' => 'Corona Info', 'url' => 'http://corona.baritoutarakab.go.id/'],
            ['name' => 'Desa Lemo II', 'url' => 'http://desa-lemo-ii.baritoutarakab.go.id/'],
            ['name' => 'Disdalduk', 'url' => 'http://disdalduk.baritoutarakab.go.id/'],
            ['name' => 'Disdaldukp3a', 'url' => 'http://disdaldukp3a.baritoutarakab.go.id/'],
            ['name' => 'Website Dinas Pendidikan', 'url' => 'http://disdik.baritoutarakab.go.id/'],
            ['name' => 'Website Disdukcapil', 'url' => 'http://disdukcapil.baritoutarakab.go.id/'],
            ['name' => 'Dinas Kesehatan (Diskes)', 'url' => 'http://diskes.baritoutarakab.go.id/'],
            ['name' => 'Diskominfo Sandi', 'url' => 'http://diskominfosandi.baritoutarakab.go.id/'],
            ['name' => 'DPMPTSP', 'url' => 'http://dispmptsp.baritoutarakab.go.id/'],
            ['name' => 'Disprkpp', 'url' => 'http://disprkpp.baritoutarakab.go.id/'],
            ['name' => 'Dinas PUPR', 'url' => 'http://dispupr.baritoutarakab.go.id/'],
            ['name' => 'Dissiptaka', 'url' => 'http://dissiptaka.baritoutarakab.go.id/'],
            ['name' => 'Dissospmd', 'url' => 'http://dissospmd.baritoutarakab.go.id/'],
            ['name' => 'Dinas Pertanian (Distan)', 'url' => 'http://distan.baritoutarakab.go.id/'],
            ['name' => 'DLH Batara', 'url' => 'http://dlhbatara.baritoutarakab.go.id/'],
            ['name' => 'DNS', 'url' => 'http://dns.baritoutarakab.go.id/'],
            ['name' => 'E-Agenda', 'url' => 'http://eagenda.baritoutarakab.go.id/'],
            ['name' => 'E-BPHTB', 'url' => 'http://ebphtb.baritoutarakab.go.id/'],
            ['name' => 'E-Kinerja', 'url' => 'http://ekinerja.baritoutarakab.go.id/'],
            ['name' => 'E-Layanan', 'url' => 'http://elayanan.baritoutarakab.go.id/'],
            ['name' => 'E-SIG', 'url' => 'http://esig.baritoutarakab.go.id/'],
            ['name' => 'E-SPTPD', 'url' => 'http://esptpd.baritoutarakab.go.id/'],
            ['name' => 'E-STTS', 'url' => 'http://estts.baritoutarakab.go.id/'],
            ['name' => 'JDIH', 'url' => 'http://jdih.baritoutarakab.go.id/'],
            ['name' => 'JDIH Setwan', 'url' => 'http://jdihsetwan.baritoutarakab.go.id/'],
            ['name' => 'Kecamatan Gunung Purei', 'url' => 'http://kecgpurei.baritoutarakab.go.id/'],
            ['name' => 'Kecamatan Gunung Timang', 'url' => 'http://kecgtimang.baritoutarakab.go.id/'],
            ['name' => 'Kecamatan Lahei Barat', 'url' => 'http://keclahbar.baritoutarakab.go.id/'],
            ['name' => 'Kecamatan Lahei', 'url' => 'http://keclahei.baritoutarakab.go.id/'],
            ['name' => 'Kecamatan Montallat', 'url' => 'http://kecmontallat.baritoutarakab.go.id/'],
            ['name' => 'Kecamatan Teweh Baru', 'url' => 'http://kectbaru.baritoutarakab.go.id/'],
            ['name' => 'Kecamatan Teweh Tengah', 'url' => 'http://kectewehtengah.baritoutarakab.go.id/'],
            ['name' => 'Kecamatan Teweh Selatan', 'url' => 'http://kectselatan.baritoutarakab.go.id/'],
            ['name' => 'Kecamatan Teweh Tengah (Alt)', 'url' => 'http://kecttengah.baritoutarakab.go.id/'],
            ['name' => 'Kecamatan Teweh Timur', 'url' => 'http://kecttimur.baritoutarakab.go.id/'],
            ['name' => 'KIM (Kelompok Informasi Masyarakat)', 'url' => 'http://kim.baritoutarakab.go.id/'],
            ['name' => 'Lapor Barito Utara', 'url' => 'http://lapor.baritoutarakab.go.id/'],
            ['name' => 'LPSE', 'url' => 'http://lpse.baritoutarakab.go.id/'],
            ['name' => 'Mail Server', 'url' => 'http://mail.baritoutarakab.go.id/'],
            ['name' => 'My PBB', 'url' => 'http://mypbb.baritoutarakab.go.id/'],
            ['name' => 'My Retribusi', 'url' => 'http://myretribusi.baritoutarakab.go.id/'],
            ['name' => 'My SPPT', 'url' => 'http://mysppt.baritoutarakab.go.id/'],
            ['name' => 'Perkimtan', 'url' => 'http://perkimtan.baritoutarakab.go.id/'],
            ['name' => 'Website Dinas Pertanian (Alt)', 'url' => 'http://pertanian.baritoutarakab.go.id/'],
            ['name' => 'PPID', 'url' => 'http://ppid.baritoutarakab.go.id/'],
            ['name' => 'Profil Barito Utara', 'url' => 'http://profil.baritoutarakab.go.id/'],
            ['name' => 'Saber Pungli', 'url' => 'http://saberpungli.baritoutarakab.go.id/'],
            ['name' => 'SAPA', 'url' => 'http://sapa.baritoutarakab.go.id/'],
            ['name' => 'Satpol PP & Damkar', 'url' => 'http://satpolppdamkar.baritoutarakab.go.id/'],
            ['name' => 'Satu Data', 'url' => 'http://satudata.baritoutarakab.go.id/'],
            ['name' => 'Sekretariat DPRD', 'url' => 'http://sekretariatdprd.baritoutarakab.go.id/'],
            ['name' => 'Website Setda', 'url' => 'http://setda.baritoutarakab.go.id/'],
            ['name' => 'Setwan', 'url' => 'http://setwan.baritoutarakab.go.id/'],
            ['name' => 'SIBAGA', 'url' => 'http://sibaga.baritoutarakab.go.id/'],
            ['name' => 'Signer', 'url' => 'http://signer.baritoutarakab.go.id/'],
            ['name' => 'SIMAYA', 'url' => 'http://simaya.baritoutarakab.go.id/'],
            ['name' => 'SIMDA', 'url' => 'http://simda.baritoutarakab.go.id/'],
            ['name' => 'SIMPATDA', 'url' => 'http://simpatda.baritoutarakab.go.id/'],
            ['name' => 'SISKEUDES', 'url' => 'http://siskeudes.baritoutarakab.go.id/'],
            ['name' => 'SISPBE', 'url' => 'http://sispbe.baritoutarakab.go.id/'],
            ['name' => 'SPMB Disdik', 'url' => 'http://spmb.disdik.baritoutarakab.go.id/'],
            ['name' => 'SPMB01', 'url' => 'http://spmb01.baritoutarakab.go.id/'],
            ['name' => 'Tapping Box', 'url' => 'http://tappingbox.baritoutarakab.go.id/'],
            ['name' => 'UKPBJ', 'url' => 'http://ukpbj.baritoutarakab.go.id/'],
            ['name' => 'Web Setapi', 'url' => 'http://websetapi.baritoutarakab.go.id/'],
            ['name' => 'CSIRT Barito Utara', 'url' => 'https://csirt.baritoutarakab.go.id/'],
            ['name' => 'Layanan CSIRT', 'url' => 'https://layanan-csirt.baritoutarakab.go.id/'],
        ];

        foreach ($targets as $data) {
            ScanTarget::updateOrCreate(
                ['url' => $data['url']],
                [
                    'name' => $data['name'],
                    'opd_pemilik' => $data['opd_pemilik'] ?? null,
                    'has_server_access' => $data['has_server_access'] ?? false,
                    'server_host' => $data['server_host'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]
            );
        }

        $this->command->info('✅ ' . count($targets) . ' target domain berhasil dibuat/diperbarui!');
    }
}