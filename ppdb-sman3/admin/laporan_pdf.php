<?php
require_once '../config/database.php';
wajib_login('admin');

require_once '../libraries/fpdf/fpdf.php';

$set = ambil_pengaturan($pdo);
$tahunAjaran = $set['tahun_ajaran'];

// Ambil filter dari form laporan.
$cari = isset($_GET['cari']) && is_string($_GET['cari'])
    ? trim($_GET['cari'])
    : '';

$jurusan = isset($_GET['jurusan']) && is_scalar($_GET['jurusan'])
    ? (string) $_GET['jurusan']
    : '';

$status = isset($_GET['status']) && is_string($_GET['status'])
    ? $_GET['status']
    : '';

$statusValid = ['Menunggu', 'Diverifikasi', 'Diterima', 'Ditolak'];
if (!in_array($status, $statusValid, true)) {
    $status = '';
}

// Ambil data pendaftar dengan filter yang sama seperti halaman laporan.
$sql = "
    SELECT
        p.no_pendaftaran,
        s.nama_lengkap,
        s.nisn,
        s.jenis_kelamin,
        s.asal_sekolah,
        j.nama_jurusan,
        p.status,
        p.tanggal_daftar
    FROM pendaftaran p
    JOIN siswa s ON p.id_siswa = s.id_siswa
    JOIN jurusan j ON p.id_jurusan = j.id_jurusan
    WHERE p.tahun_ajaran = ?
";

$parameter = [$tahunAjaran];

if ($cari !== '') {
    $sql .= " AND (s.nama_lengkap LIKE ? OR p.no_pendaftaran LIKE ?)";
    $parameter[] = '%' . $cari . '%';
    $parameter[] = '%' . $cari . '%';
}

if ($jurusan !== '' && ctype_digit($jurusan)) {
    $sql .= " AND j.id_jurusan = ?";
    $parameter[] = $jurusan;
}

if ($status !== '') {
    $sql .= " AND p.status = ?";
    $parameter[] = $status;
}

$sql .= " ORDER BY p.id_pendaftaran";

$stmt = $pdo->prepare($sql);
$stmt->execute($parameter);
$data = $stmt->fetchAll();

/**
 * PDF laporan PPDB dengan tabel yang berlanjut ke halaman berikutnya.
 */
class LaporanPPDBPDF extends FPDF
{
    public $tahunAjaran = '';

    public function Header()
    {
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(0, 8, 'LAPORAN PPDB SMA NEGERI 3 DENPASAR', 0, 1, 'C');

        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 6, 'Tahun Ajaran ' . $this->tahunAjaran, 0, 1, 'C');

        $this->Ln(3);
        $this->SetDrawColor(40, 90, 145);
        $this->SetLineWidth(0.5);
        $this->Line(10, $this->GetY(), 287, $this->GetY());
        $this->Ln(5);
    }

    public function Footer()
    {
        $this->SetY(-12);
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(
            0,
            6,
            'Halaman ' . $this->PageNo() . '/{nb}',
            0,
            0,
            'R'
        );
    }

    public function HeaderTabel()
    {
        $judulKolom = [
            'No. Pendaftaran',
            'Nama',
            'NISN',
            'Jenis Kelamin',
            'Asal Sekolah',
            'Jurusan',
            'Status',
            'Tanggal Daftar'
        ];

        $lebarKolom = [29, 42, 23, 19, 42, 41, 30, 41];

        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(24, 76, 128);
        $this->SetTextColor(255, 255, 255);
        $this->SetDrawColor(210, 220, 230);

        foreach ($judulKolom as $i => $judul) {
            $this->Cell($lebarKolom[$i], 8, $judul, 1, 0, 'C', true);
        }

        $this->Ln();
        $this->SetTextColor(35, 35, 35);
        $this->SetFont('Arial', '', 8);
    }

    public function JumlahBaris($lebar, $teks)
    {
        $cw = $this->CurrentFont['cw'];

        if ($lebar == 0) {
            $lebar = $this->w - $this->rMargin - $this->x;
        }

        $lebarMaks = ($lebar - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $teks = str_replace("\r", '', (string) $teks);
        $jumlahKarakter = strlen($teks);

        if ($jumlahKarakter > 0 && $teks[$jumlahKarakter - 1] === "\n") {
            $jumlahKarakter--;
        }

        $pemisah = -1;
        $i = 0;
        $awalBaris = 0;
        $lebarTeks = 0;
        $jumlahBaris = 1;

        while ($i < $jumlahKarakter) {
            $karakter = $teks[$i];

            if ($karakter === "\n") {
                $i++;
                $pemisah = -1;
                $awalBaris = $i;
                $lebarTeks = 0;
                $jumlahBaris++;
                continue;
            }

            if ($karakter === ' ') {
                $pemisah = $i;
            }

            $lebarTeks += $cw[$karakter] ?? 500;

            if ($lebarTeks > $lebarMaks) {
                if ($pemisah === -1) {
                    if ($i === $awalBaris) {
                        $i++;
                    }
                } else {
                    $i = $pemisah + 1;
                }

                $pemisah = -1;
                $awalBaris = $i;
                $lebarTeks = 0;
                $jumlahBaris++;
            } else {
                $i++;
            }
        }

        return $jumlahBaris;
    }

    public function Baris($isi, $lebarKolom)
    {
        $jumlahBaris = 1;

        foreach ($isi as $i => $teks) {
            $jumlahBaris = max(
                $jumlahBaris,
                $this->JumlahBaris($lebarKolom[$i], $teks)
            );
        }

        $tinggi = 5 * $jumlahBaris;

        // Buat halaman baru bila baris tidak muat, lalu ulangi judul tabel.
        if ($this->GetY() + $tinggi > $this->GetPageHeight() - 16) {
            $this->AddPage();
            $this->HeaderTabel();
        }

        $xAwal = $this->GetX();
        $yAwal = $this->GetY();
        $x = $xAwal;

        foreach ($isi as $i => $teks) {
            $lebar = $lebarKolom[$i];

            $this->Rect($x, $yAwal, $lebar, $tinggi);
            $this->SetXY($x + 1.5, $yAwal + 1);
            $this->MultiCell($lebar - 3, 5, $teks, 0, 'L');

            $x += $lebar;
            $this->SetXY($x, $yAwal);
        }

        $this->SetXY($xAwal, $yAwal + $tinggi);
    }
}

// Alihaksarakan teks agar cocok dengan font standar PDF.
function teksPDF($teks)
{
    $teks = (string) $teks;

    if (function_exists('iconv')) {
        $hasil = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $teks);
        if ($hasil !== false) {
            $teks = $hasil;
        }
    }

    return preg_replace('/[^\x20-\x7E]/', '?', $teks);
}

$pdf = new LaporanPPDBPDF('L', 'mm', 'A4');
$pdf->tahunAjaran = teksPDF($tahunAjaran);
$pdf->SetTitle('Laporan PPDB SMAN 3 - ' . $pdf->tahunAjaran);
$pdf->SetAuthor('PPDB SMA Negeri 3 Denpasar');
$pdf->SetMargins(10, 12, 10);
$pdf->SetAutoPageBreak(true, 16);
$pdf->AliasNbPages();
$pdf->AddPage();

// Ringkasan mengikuti hasil filter.
$jumlahDiterima = 0;
$jumlahDitolak = 0;

foreach ($data as $row) {
    if ($row['status'] === 'Diterima') {
        $jumlahDiterima++;
    }

    if ($row['status'] === 'Ditolak') {
        $jumlahDitolak++;
    }
}

$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(90, 7, 'Jumlah pendaftar: ' . count($data), 0, 0);
$pdf->Cell(75, 7, 'Diterima: ' . $jumlahDiterima, 0, 0);
$pdf->Cell(75, 7, 'Ditolak: ' . $jumlahDitolak, 0, 1);
$pdf->Ln(3);

$lebarKolom = [29, 42, 23, 19, 42, 41, 30, 41];
$pdf->HeaderTabel();

foreach ($data as $row) {
    $jenisKelamin = $row['jenis_kelamin'] === 'L'
        ? 'Laki-laki'
        : 'Perempuan';

    $tanggalDaftar = $row['tanggal_daftar']
        ? date('d-m-Y', strtotime($row['tanggal_daftar']))
        : '-';

    $pdf->Baris([
        teksPDF($row['no_pendaftaran'] ?: '-'),
        teksPDF($row['nama_lengkap']),
        teksPDF($row['nisn']),
        teksPDF($jenisKelamin),
        teksPDF($row['asal_sekolah']),
        teksPDF($row['nama_jurusan']),
        teksPDF($row['status']),
        teksPDF($tanggalDaftar),
    ], $lebarKolom);
}

if (!$data) {
    $pdf->SetFont('Arial', 'I', 9);
    $pdf->Cell(array_sum($lebarKolom), 9, 'Tidak ada data untuk filter yang dipilih.', 1, 1, 'C');
}

$tahunNamaFile = preg_replace(
    '/[^A-Za-z0-9_-]/',
    '-',
    str_replace('/', '-', $tahunAjaran)
);

$pdf->Output('D', 'laporan_ppdb_' . $tahunNamaFile . '.pdf');
exit;