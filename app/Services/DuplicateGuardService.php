<?php

namespace App\Services;

use App\Models\Beasiswa;
use App\Models\BeasiswaBaznas;
use App\Models\Dosen;
use App\Models\Institusi;
use App\Models\Kejuaraan;
use App\Models\LogoProdi;
use App\Models\PrestasiBelmawa;
use App\Models\PrestasiMandiri;
use App\Models\Rekognisi;
use App\Models\Sertifikasi;
use App\Models\SkpKegiatan;
use App\Models\TemplateLpj;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class DuplicateGuardService
{
    public static function normalize(?string $value): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $value)));
    }

    /**
     * Extract normalized student identifiers (NIMs & names) from JSON data_mahasiswa array.
     *
     * @return array<int, string>
     */
    public static function extractStudentKeys(?array $students): array
    {
        if (empty($students)) {
            return [];
        }

        $keys = [];
        foreach ($students as $student) {
            if (!is_array($student)) {
                continue;
            }
            $nim = self::normalize($student['nim'] ?? '');
            $nama = self::normalize($student['nama'] ?? '');
            if ($nim !== '') {
                $keys[] = 'nim:' . $nim;
            } elseif ($nama !== '') {
                $keys[] = 'nama:' . $nama;
            }
        }

        return array_values(array_unique($keys));
    }

    protected static function hasStudentOverlap(array $keysA, array $keysB): bool
    {
        if (empty($keysA) || empty($keysB)) {
            return true;
        }

        return !empty(array_intersect($keysA, $keysB));
    }

    public function findDuplicatePrestasiMandiri(
        string $namaKompetisi,
        string $namaCabang,
        int|string|null $tahun,
        array $dataMahasiswa,
        ?int $ignoreId = null
    ): ?PrestasiMandiri {
        $normKomp = self::normalize($namaKompetisi);
        $normCabang = self::normalize($namaCabang);
        $targetKeys = self::extractStudentKeys($dataMahasiswa);

        $candidates = PrestasiMandiri::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->when($tahun, fn ($q) => $q->where('tahun', $tahun))
            ->get();

        foreach ($candidates as $item) {
            if (
                self::normalize($item->nama_kompetisi) === $normKomp &&
                self::normalize($item->nama_cabang) === $normCabang &&
                self::hasStudentOverlap($targetKeys, self::extractStudentKeys($item->data_mahasiswa))
            ) {
                return $item;
            }
        }

        return null;
    }

    public function findDuplicatePrestasiBelmawa(
        string $namaLomba,
        int|string|null $tahun,
        ?string $nim,
        ?string $namaMahasiswa,
        ?int $ignoreId = null
    ): ?PrestasiBelmawa {
        $normLomba = self::normalize($namaLomba);
        $normNim = self::normalize($nim);
        $normNama = self::normalize($namaMahasiswa);

        $candidates = PrestasiBelmawa::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->when($tahun, fn ($q) => $q->where('tahun', $tahun))
            ->get();

        foreach ($candidates as $item) {
            if (self::normalize($item->nama_lomba) !== $normLomba) {
                continue;
            }

            $itemNim = self::normalize($item->nim);
            $itemNama = self::normalize($item->nama_mahasiswa);

            if ($normNim !== '' && $itemNim !== '' && $normNim === $itemNim) {
                return $item;
            }
            if ($normNim === '' && $normNama !== '' && $normNama === $itemNama) {
                return $item;
            }
            if ($normNim === '' && $normNama === '' && $itemNim === '' && $itemNama === '') {
                return $item;
            }
        }

        return null;
    }

    public function findDuplicateRekognisi(
        string $namaRekognisi,
        int|string|null $tahun,
        array $dataMahasiswa,
        ?int $ignoreId = null
    ): ?Rekognisi {
        $normNama = self::normalize($namaRekognisi);
        $targetKeys = self::extractStudentKeys($dataMahasiswa);

        $candidates = Rekognisi::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->when($tahun, fn ($q) => $q->where('tahun', $tahun))
            ->get();

        foreach ($candidates as $item) {
            if (
                self::normalize($item->nama_rekognisi) === $normNama &&
                self::hasStudentOverlap($targetKeys, self::extractStudentKeys($item->data_mahasiswa))
            ) {
                return $item;
            }
        }

        return null;
    }

    public function findDuplicateSertifikasi(
        string $namaSertifikasi,
        int|string|null $tahun,
        array $dataMahasiswa,
        ?int $ignoreId = null
    ): ?Sertifikasi {
        $normNama = self::normalize($namaSertifikasi);
        $targetKeys = self::extractStudentKeys($dataMahasiswa);

        $candidates = Sertifikasi::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->when($tahun, fn ($q) => $q->where('tahun', $tahun))
            ->get();

        foreach ($candidates as $item) {
            if (
                self::normalize($item->nama_sertifikasi) === $normNama &&
                self::hasStudentOverlap($targetKeys, self::extractStudentKeys($item->data_mahasiswa))
            ) {
                return $item;
            }
        }

        return null;
    }

    public function findDuplicateKejuaraan(
        string $namaAjang,
        int|string|null $tahun,
        ?string $tingkatLevel,
        ?int $ignoreId = null
    ): ?Kejuaraan {
        $normAjang = self::normalize($namaAjang);
        $normLevel = self::normalize($tingkatLevel);

        $candidates = Kejuaraan::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->when($tahun, fn ($q) => $q->where('tahun', $tahun))
            ->get();

        foreach ($candidates as $item) {
            if (
                self::normalize($item->nama_ajang) === $normAjang &&
                self::normalize($item->tingkat_level) === $normLevel
            ) {
                return $item;
            }
        }

        return null;
    }

    public function findDuplicateSkp(
        int $userId,
        string $namaKegiatan,
        ?string $tanggalKegiatan,
        ?int $ignoreId = null
    ): ?SkpKegiatan {
        $normNama = self::normalize($namaKegiatan);

        $candidates = SkpKegiatan::query()
            ->where('user_id', $userId)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get();

        foreach ($candidates as $item) {
            $sameDate = empty($tanggalKegiatan) || empty($item->tanggal_kegiatan)
                || $item->tanggal_kegiatan->format('Y-m-d') === date('Y-m-d', strtotime($tanggalKegiatan));

            if (self::normalize($item->nama_kegiatan) === $normNama && $sameDate) {
                return $item;
            }
        }

        return null;
    }

    public function findDuplicateDosen(
        ?string $nidnNuptk,
        string $namaDosen,
        ?string $programStudi,
        ?int $ignoreId = null
    ): ?Dosen {
        $normNidn = self::normalize($nidnNuptk);
        $normNama = self::normalize($namaDosen);
        $normProdi = self::normalize($programStudi);

        $candidates = Dosen::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get();

        foreach ($candidates as $item) {
            if ($normNidn !== '' && self::normalize($item->nidn_nuptk) === $normNidn) {
                return $item;
            }
            if (self::normalize($item->nama_dosen) === $normNama && self::normalize($item->program_studi) === $normProdi) {
                return $item;
            }
        }

        return null;
    }

    public function findDuplicateInstitusi(
        ?string $kodePt,
        string $namaPt,
        ?int $ignoreId = null
    ): ?Institusi {
        $normKode = self::normalize($kodePt);
        $normNama = self::normalize($namaPt);

        $candidates = Institusi::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get();

        foreach ($candidates as $item) {
            if ($normKode !== '' && self::normalize($item->kode_pt) === $normKode) {
                return $item;
            }
            if ($normNama !== '' && self::normalize($item->nama_pt) === $normNama) {
                return $item;
            }
        }

        return null;
    }

    public function findDuplicateLogoProdi(
        ?string $kategori,
        ?string $namaOrganisasi,
        ?string $programStudi,
        ?int $ignoreId = null
    ): ?LogoProdi {
        $normKat = self::normalize($kategori);
        $normOrg = self::normalize($namaOrganisasi);
        $normProdi = self::normalize($programStudi);

        $candidates = LogoProdi::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get();

        foreach ($candidates as $item) {
            if (
                self::normalize($item->kategori) === $normKat &&
                self::normalize($item->nama_organisasi) === $normOrg &&
                self::normalize($item->program_studi) === $normProdi
            ) {
                return $item;
            }
        }

        return null;
    }

    public function findDuplicateTemplateLpj(
        string $kategori,
        string $nama,
        ?int $ignoreId = null
    ): ?TemplateLpj {
        $normKat = self::normalize($kategori);
        $normNama = self::normalize($nama);

        $candidates = TemplateLpj::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get();

        foreach ($candidates as $item) {
            if (self::normalize($item->kategori) === $normKat && self::normalize($item->nama) === $normNama) {
                return $item;
            }
        }

        return null;
    }

    public function findDuplicateBeasiswaBaznas(
        string $npm,
        int|string $tahun,
        ?int $ignoreId = null
    ): ?BeasiswaBaznas {
        $normNpm = self::normalize($npm);

        $candidates = BeasiswaBaznas::query()
            ->where('tahun', $tahun)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get();

        foreach ($candidates as $item) {
            if (self::normalize($item->npm) === $normNpm) {
                return $item;
            }
        }

        return null;
    }

    public function findDuplicateBeasiswa(
        string $jenisBeasiswa,
        string $nim,
        int|string $tahun,
        ?string $periode = null,
        ?int $ignoreId = null
    ): ?Beasiswa {
        $normNim = self::normalize($nim);
        $normPeriode = self::normalize($periode);

        $candidates = Beasiswa::query()
            ->where('jenis_beasiswa', $jenisBeasiswa)
            ->where('tahun', $tahun)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get();

        foreach ($candidates as $item) {
            if (self::normalize($item->nim) === $normNim && self::normalize($item->periode) === $normPeriode) {
                return $item;
            }
        }

        return null;
    }

    public function findDuplicateUser(?string $email, ?string $nim, ?int $ignoreId = null): ?User
    {
        $normEmail = self::normalize($email);
        $normNim = self::normalize($nim);

        $candidates = User::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get();

        foreach ($candidates as $item) {
            if ($normEmail !== '' && self::normalize($item->email) === $normEmail) {
                return $item;
            }
            if ($normNim !== '' && self::normalize($item->nim) === $normNim) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Clean up existing duplicate records across all tables (keeps oldest record, deletes newer duplicates).
     *
     * @return array<string, int>
     */
    public function deduplicateAll(bool $dryRun = false): array
    {
        $removed = [
            'prestasi_mandiri' => 0,
            'prestasi_belmawa' => 0,
            'rekognisi'        => 0,
            'sertifikasi'      => 0,
            'kejuaraan'        => 0,
            'skp_kegiatan'     => 0,
            'dosen'            => 0,
            'institusi'        => 0,
            'logo_prodi'       => 0,
            'template_lpj'     => 0,
            'beasiswa'         => 0,
            'beasiswa_baznas'  => 0,
        ];

        // 1. Prestasi Mandiri
        $seen = [];
        foreach (PrestasiMandiri::orderBy('id')->get() as $item) {
            $students = self::extractStudentKeys($item->data_mahasiswa);
            sort($students);
            $sig = implode('|', [
                self::normalize($item->nama_kompetisi),
                self::normalize($item->nama_cabang),
                (string) ($item->tahun ?? ''),
                implode(',', $students),
            ]);
            if (isset($seen[$sig])) {
                if (!$dryRun) $item->delete();
                $removed['prestasi_mandiri']++;
            } else {
                $seen[$sig] = $item->id;
            }
        }

        // 2. Prestasi Belmawa
        $seen = [];
        foreach (PrestasiBelmawa::orderBy('id')->get() as $item) {
            $studentKey = self::normalize($item->nim) ?: self::normalize($item->nama_mahasiswa);
            $sig = implode('|', [
                self::normalize($item->nama_lomba),
                (string) ($item->tahun ?? ''),
                $studentKey,
            ]);
            if (isset($seen[$sig])) {
                if (!$dryRun) $item->delete();
                $removed['prestasi_belmawa']++;
            } else {
                $seen[$sig] = $item->id;
            }
        }

        // 3. Rekognisi
        $seen = [];
        foreach (Rekognisi::orderBy('id')->get() as $item) {
            $students = self::extractStudentKeys($item->data_mahasiswa);
            sort($students);
            $sig = implode('|', [
                self::normalize($item->nama_rekognisi),
                (string) ($item->tahun ?? ''),
                implode(',', $students),
            ]);
            if (isset($seen[$sig])) {
                if (!$dryRun) $item->delete();
                $removed['rekognisi']++;
            } else {
                $seen[$sig] = $item->id;
            }
        }

        // 4. Sertifikasi
        $seen = [];
        foreach (Sertifikasi::orderBy('id')->get() as $item) {
            $students = self::extractStudentKeys($item->data_mahasiswa);
            sort($students);
            $sig = implode('|', [
                self::normalize($item->nama_sertifikasi),
                (string) ($item->tahun ?? ''),
                implode(',', $students),
            ]);
            if (isset($seen[$sig])) {
                if (!$dryRun) $item->delete();
                $removed['sertifikasi']++;
            } else {
                $seen[$sig] = $item->id;
            }
        }

        // 5. Kejuaraan
        $seen = [];
        foreach (Kejuaraan::orderBy('id')->get() as $item) {
            $sig = implode('|', [
                self::normalize($item->nama_ajang),
                (string) ($item->tahun ?? ''),
                self::normalize($item->tingkat_level),
            ]);
            if (isset($seen[$sig])) {
                if (!$dryRun) $item->delete();
                $removed['kejuaraan']++;
            } else {
                $seen[$sig] = $item->id;
            }
        }

        // 6. SKP Kegiatan
        $seen = [];
        foreach (SkpKegiatan::orderBy('id')->get() as $item) {
            $sig = implode('|', [
                (string) $item->user_id,
                self::normalize($item->nama_kegiatan),
                $item->tanggal_kegiatan ? $item->tanggal_kegiatan->format('Y-m-d') : '',
            ]);
            if (isset($seen[$sig])) {
                if (!$dryRun) $item->delete();
                $removed['skp_kegiatan']++;
            } else {
                $seen[$sig] = $item->id;
            }
        }

        // 7. Dosen
        $seenNidn = [];
        $seenName = [];
        foreach (Dosen::orderBy('id')->get() as $item) {
            $nidn = self::normalize($item->nidn_nuptk);
            $nameSig = self::normalize($item->nama_dosen) . '|' . self::normalize($item->program_studi);
            $isDup = ($nidn !== '' && isset($seenNidn[$nidn])) || isset($seenName[$nameSig]);
            if ($isDup) {
                if (!$dryRun) $item->delete();
                $removed['dosen']++;
            } else {
                if ($nidn !== '') $seenNidn[$nidn] = $item->id;
                $seenName[$nameSig] = $item->id;
            }
        }

        // 8. Institusi
        $seenKode = [];
        $seenNama = [];
        foreach (Institusi::orderBy('id')->get() as $item) {
            $kode = self::normalize($item->kode_pt);
            $nama = self::normalize($item->nama_pt);
            $isDup = ($kode !== '' && isset($seenKode[$kode])) || ($nama !== '' && isset($seenNama[$nama]));
            if ($isDup) {
                if (!$dryRun) $item->delete();
                $removed['institusi']++;
            } else {
                if ($kode !== '') $seenKode[$kode] = $item->id;
                if ($nama !== '') $seenNama[$nama] = $item->id;
            }
        }

        // 9. Logo Prodi
        $seen = [];
        foreach (LogoProdi::orderBy('id')->get() as $item) {
            $sig = implode('|', [
                self::normalize($item->kategori),
                self::normalize($item->nama_organisasi),
                self::normalize($item->program_studi),
            ]);
            if (isset($seen[$sig])) {
                if (!$dryRun) $item->delete();
                $removed['logo_prodi']++;
            } else {
                $seen[$sig] = $item->id;
            }
        }

        // 10. Template LPJ
        $seen = [];
        foreach (TemplateLpj::orderBy('id')->get() as $item) {
            $sig = self::normalize($item->kategori) . '|' . self::normalize($item->nama);
            if (isset($seen[$sig])) {
                if (!$dryRun) $item->delete();
                $removed['template_lpj']++;
            } else {
                $seen[$sig] = $item->id;
            }
        }

        // 11. Beasiswa
        $seen = [];
        foreach (Beasiswa::orderBy('id')->get() as $item) {
            $sig = implode('|', [
                self::normalize($item->jenis_beasiswa),
                self::normalize($item->nim),
                (string) ($item->tahun ?? ''),
                self::normalize($item->periode),
            ]);
            if (isset($seen[$sig])) {
                if (!$dryRun) $item->delete();
                $removed['beasiswa']++;
            } else {
                $seen[$sig] = $item->id;
            }
        }

        // 12. Beasiswa BAZNAS
        $seen = [];
        foreach (BeasiswaBaznas::orderBy('id')->get() as $item) {
            $sig = self::normalize($item->npm) . '|' . (string) ($item->tahun ?? '');
            if (isset($seen[$sig])) {
                if (!$dryRun) $item->delete();
                $removed['beasiswa_baznas']++;
            } else {
                $seen[$sig] = $item->id;
            }
        }

        return $removed;
    }
}
