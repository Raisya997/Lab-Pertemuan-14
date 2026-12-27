<?php
declare(strict_types=1);

// 1. FACTORY PATTERN — Pembuatan objek notifikasi

interface Notifikasi
{
    public function kirim(string $pesan): string;
}

class EmailNotifikasi implements Notifikasi
{
    public function kirim(string $pesan): string
    {
        return "Email berhasil dikirim: {$pesan}";
    }
}

class WhatsAppNotifikasi implements Notifikasi
{
    public function kirim(string $pesan): string
    {
        return "WhatsApp berhasil dikirim: {$pesan}";
    }
}

class NotifikasiFactory
{
       public static function buat(string $jenis): Notifikasi
    {
        return match (strtolower(trim($jenis))) {
            'email' => new EmailNotifikasi(),
            'wa'    => new WhatsAppNotifikasi(),
            default => throw new InvalidArgumentException(
                "Jenis notifikasi '{$jenis}' tidak dikenal. Gunakan 'email' atau 'wa'."
            ),
        };
    }
}

// 2. STRATEGY PATTERN — Algoritma perhitungan nilai

interface StrategiNilai
{
    /** @param array<int, int|float> $n */
    public function hitung(array $n): float;
}

class RataRata implements StrategiNilai
{
    public function hitung(array $n): float
    {
        if ($n === []) {
            throw new InvalidArgumentException('Daftar nilai tidak boleh kosong.');
        }

        foreach ($n as $nilai) {
            if (!is_numeric($nilai)) {
                throw new InvalidArgumentException('Semua nilai harus berupa angka.');
            }
        }

        return (float) (array_sum($n) / count($n));
    }
}

class Berbobot implements StrategiNilai
{
       public function hitung(array $n): float
    {
        if (count($n) !== 3) {
            throw new InvalidArgumentException(
                'Strategi berbobot membutuhkan tepat 3 nilai: tugas, UTS, dan UAS.'
            );
        }

        foreach ($n as $nilai) {
            if (!is_numeric($nilai)) {
                throw new InvalidArgumentException('Semua nilai harus berupa angka.');
            }
        }

        $nilai = array_values($n);

        return (float) (
            ($nilai[0] * 0.30) +
            ($nilai[1] * 0.30) +
            ($nilai[2] * 0.40)
        );
    }
}

class Rapor
{
    public function __construct(private StrategiNilai $strategi)
    {
    }

    /** @param array<int, int|float> $n */
    public function nilaiAkhir(array $n): float
    {
        return $this->strategi->hitung($n);
    }

    // Strategi dapat diganti tanpa mengubah class Rapor.
    public function ubahStrategi(StrategiNilai $strategi): void
    {
        $this->strategi = $strategi;
    }
}

// 3. PENGUJIAN PROGRAM SESUAI KETENTUAN LAB

echo "=== PENGUJIAN FACTORY PATTERN ===" . PHP_EOL;

$notifikasi = NotifikasiFactory::buat('wa');
echo $notifikasi->kirim('Informasi: kegiatan perkuliahan akan dimulai.') . PHP_EOL;

// Pengujian jenis tidak dikenal harus menghasilkan InvalidArgumentException.
try {
    NotifikasiFactory::buat('telegram');
} catch (InvalidArgumentException $e) {
    echo "Validasi jenis tidak dikenal: " . $e->getMessage() . PHP_EOL;
}

echo PHP_EOL . "=== PENGUJIAN STRATEGY PATTERN ===" . PHP_EOL;

// Wajib: RataRata [80, 90, 100] = 90
$rapor = new Rapor(new RataRata());
$hasilRataRata = $rapor->nilaiAkhir([80, 90, 100]);
echo "Strategi RataRata [80, 90, 100] = "
    . number_format($hasilRataRata, 0) . PHP_EOL;

// Wajib: Berbobot (80, 70, 90) = 81
$rapor->ubahStrategi(new Berbobot());
$hasilBerbobot = $rapor->nilaiAkhir([80, 70, 90]);
echo "Strategi Berbobot (80, 70, 90) = "
    . number_format($hasilBerbobot, 0) . PHP_EOL;

/*
 * 4. IDENTIFIKASI MASALAH DAN ANALISIS PATTERN
 * MASALAH 1 — Pembuatan notifikasi bercampur dengan kode utama.
 * Pattern  — Factory.
 * Alasan   — Kode pemanggil cukup meminta jenis notifikasi melalui
 *            NotifikasiFactory::buat(). Detail pembuatan objek Email
 *            atau WhatsApp dipusatkan di satu tempat.
 * Dampak   — Mengurangi ketergantungan (coupling), memudahkan penambahan
 *            jenis notifikasi baru, dan membuat kode utama lebih rapi.
 *
 * MASALAH 2 — Perhitungan nilai bergantung pada satu algoritma.
 * Pattern  — Strategy.
 * Alasan   — Rata-rata dan berbobot merupakan algoritma berbeda.
 *            Keduanya dibuat sebagai implementasi StrategiNilai sehingga
 *            Rapor tidak perlu mengetahui detail rumus yang digunakan.
 * Dampak   — Algoritma dapat diganti saat program berjalan, mudah diuji,
 *            dan penambahan metode penilaian tidak mengubah class Rapor.
 *
 * 5. CLASS DIAGRAM (UML — representasi teks)
  * FACTORY:
 *                 <<interface>>
 *                   Notifikasi
 *                  + kirim()
 *                       ^
 *              _________|_________
 *             |                   |
 *       EmailNotifikasi    WhatsAppNotifikasi
 *
 *             NotifikasiFactory
 *             + buat(jenis): Notifikasi
 *                ..> Notifikasi
 *
 * STRATEGY:
 *                 <<interface>>
 *                 StrategiNilai
 *                 + hitung(n): float
 *                       ^
 *              _________|_________
 *             |                   |
 *          RataRata             Berbobot
 *
 *                    Rapor
 *             - strategi: StrategiNilai
 *             + nilaiAkhir(n): float
 *             + ubahStrategi(s): void
 *                    |
 *                    | memiliki/menggunakan
 *                    v
 *               StrategiNilai
 *
 * Relasi:
 * - EmailNotifikasi dan WhatsAppNotifikasi mengimplementasikan Notifikasi.
 * - NotifikasiFactory membuat objek yang bertipe Notifikasi.
 * - RataRata dan Berbobot mengimplementasikan StrategiNilai.
 * - Rapor menggunakan StrategiNilai melalui komposisi/delegasi perilaku.
 */
