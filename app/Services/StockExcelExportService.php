<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockExcelExportService
{
    /**
     * Ekspor Laporan Rekapitulasi Stok Produk Cabang ke format .xlsx
     */
    public function exportStockReport(
        Branch $branch,
        Collection $items,
        User $user,
        string $filterType = 'all',
        string $searchQuery = ''
    ): StreamedResponse {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Stok');

        // Pastikan gridlines terlihat saat dibuka di Excel
        $sheet->setShowGridLines(true);

        // 1. Title Block (Baris 1 - 2)
        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A1', 'OPTIK GUMELAR');
        $sheet->getStyle('A1')->getFont()->setName('Calibri')->setSize(16)->setBold(true)->getColor()->setRGB('075766');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:H2');
        $sheet->setCellValue('A2', 'LAPORAN REKAPITULASI PERSEDIAAN STOK CABANG');
        $sheet->getStyle('A2')->getFont()->setName('Calibri')->setSize(12)->setBold(true)->getColor()->setRGB('334155');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // 2. Metadata Box (Baris 4 - 6)
        $filterLabel = match ($filterType) {
            'frame' => 'Khusus Frame Kacamata',
            'lens' => 'Khusus Lensa',
            'accessory' => 'Khusus Aksesoris',
            default => 'Semua Tipe Produk',
        };
        if (!empty($searchQuery)) {
            $filterLabel .= " (Kata Kunci: \"{$searchQuery}\")";
        }

        $sheet->setCellValue('A4', 'Nama Cabang');
        $sheet->setCellValue('B4', ': ' . ($branch->name ?? 'Semua Cabang') . ' (' . ($branch->code ?? '-') . ')');
        $sheet->setCellValue('F4', 'Tanggal Unduh');
        $sheet->setCellValue('G4', ': ' . date('d/m/Y H:i') . ' WIB');

        $sheet->setCellValue('A5', 'Alamat Cabang');
        $sheet->setCellValue('B5', ': ' . ($branch->address ?? '-'));
        $sheet->setCellValue('F5', 'Petugas Export');
        $sheet->setCellValue('G5', ': ' . ($user->name ?? 'Admin') . ' (' . ($user->role ?? 'ADMIN') . ')');

        $sheet->setCellValue('A6', 'Kategori Filter');
        $sheet->setCellValue('B6', ': ' . $filterLabel);
        $sheet->setCellValue('F6', 'Total Item');
        $sheet->setCellValue('G6', ': ' . count($items) . ' produk');

        $sheet->getStyle('A4:A6')->getFont()->setBold(true)->getColor()->setRGB('475569');
        $sheet->getStyle('F4:F6')->getFont()->setBold(true)->getColor()->setRGB('475569');
        $sheet->getStyle('B4:B6')->getFont()->setBold(true);
        $sheet->getStyle('G4:G6')->getFont()->setBold(true);

        // 3. Table Header (Baris 8)
        $headerRow = 8;
        $headers = [
            'A' => 'NO',
            'B' => 'CABANG',
            'C' => 'KATEGORI',
            'D' => 'NAMA PRODUK',
            'E' => 'HARGA SATUAN (RP)',
            'F' => 'STOK CABANG INI',
            'G' => 'TOTAL 4 CABANG',
            'H' => 'ESTIMASI NILAI ASET (RP)',
        ];

        foreach ($headers as $col => $title) {
            $cell = $col . $headerRow;
            $sheet->setCellValue($cell, $title);
        }

        // Styling Table Header (Teal Background, White Bold Text)
        $sheet->getRowDimension($headerRow)->setRowHeight(28);
        $headerRange = 'A' . $headerRow . ':H' . $headerRow;
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 10,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '075766'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '043B45'],
                ],
            ],
        ]);

        // 4. Data Rows (Mulai Baris 9)
        $currentRow = $headerRow + 1;
        $no = 1;

        foreach ($items as $item) {
            $price = (float) ($item['price'] ?? 0);
            $branchStock = (int) ($item['stock'] ?? 0);
            $totalAll = (int) ($item['total_all_branches'] ?? $branchStock);
            $subtotalAsset = $price * $branchStock;

            $sheet->getRowDimension($currentRow)->setRowHeight(22);

            $sheet->setCellValue('A' . $currentRow, $no++);
            $sheet->setCellValue('B' . $currentRow, $branch->name ?? '-');
            $sheet->setCellValue('C' . $currentRow, strtoupper($item['category'] ?? '-'));
            $sheet->setCellValue('D' . $currentRow, $item['product_name'] ?? '-');
            $sheet->setCellValue('E' . $currentRow, $price);
            $sheet->setCellValue('F' . $currentRow, $branchStock);
            $sheet->setCellValue('G' . $currentRow, $totalAll);
            $sheet->setCellValue('H' . $currentRow, "=E{$currentRow}*F{$currentRow}");

            // Format Alignment & Number
            $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('B' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('C' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle('E' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('F' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('G' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('H' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $sheet->getStyle('E' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('F' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('G' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('H' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');

            // Zebra Striping untuk kemudahan pembacaan
            $rowBg = ($no % 2 === 0) ? 'FFFFFF' : 'F8FAFC';
            $sheet->getStyle('A' . $currentRow . ':H' . $currentRow)->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $rowBg],
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E2E8F0'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

            $currentRow++;
        }

        // 5. Total Row / Footer Summary
        $lastDataRow = $currentRow - 1;
        $sheet->getRowDimension($currentRow)->setRowHeight(25);

        $sheet->mergeCells('A' . $currentRow . ':D' . $currentRow);
        $sheet->setCellValue('A' . $currentRow, 'TOTAL PERSEDIAAN CABANG');
        $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $sheet->setCellValue('E' . $currentRow, '-');
        $sheet->getStyle('E' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        if ($currentRow > $headerRow + 1) {
            $sheet->setCellValue('F' . $currentRow, "=SUM(F" . ($headerRow + 1) . ":F{$lastDataRow})");
            $sheet->setCellValue('G' . $currentRow, "=SUM(G" . ($headerRow + 1) . ":G{$lastDataRow})");
            $sheet->setCellValue('H' . $currentRow, "=SUM(H" . ($headerRow + 1) . ":H{$lastDataRow})");
        } else {
            $sheet->setCellValue('F' . $currentRow, 0);
            $sheet->setCellValue('G' . $currentRow, 0);
            $sheet->setCellValue('H' . $currentRow, 0);
        }

        $sheet->getStyle('F' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('G' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('H' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $sheet->getStyle('F' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('G' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('H' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');

        $totalRange = 'A' . $currentRow . ':H' . $currentRow;
        $sheet->getStyle($totalRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 10,
                'color' => ['rgb' => '0F172A'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E2E8F0'],
            ],
            'borders' => [
                'top' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '94A3B8'],
                ],
                'bottom' => [
                    'borderStyle' => Border::BORDER_DOUBLE,
                    'color' => ['rgb' => '0F172A'],
                ],
                'left' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
                'right' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
                'inside' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        // 6. Auto-fit column widths with minimum padding
        $columns = [
            'A' => 8,   // No
            'B' => 20,  // Cabang
            'C' => 18,  // Kategori
            'D' => 38,  // Nama Produk
            'E' => 22,  // Harga Satuan
            'F' => 18,  // Stok Cabang
            'G' => 18,  // Total 4 Cabang
            'H' => 26,  // Estimasi Nilai Aset
        ];

        foreach ($columns as $col => $minWidth) {
            $sheet->getColumnDimension($col)->setWidth($minWidth);
        }

        // Response stream
        $branchCode = $branch->code ?? 'all';
        $filename = "Laporan_Stok_{$branchCode}_" . date('Ymd_His') . ".xlsx";

        return $this->streamSpreadsheet($spreadsheet, $filename);
    }

    /**
     * Ekspor Laporan Riwayat Mutasi Stok (Audit Trail) ke format .xlsx
     */
    public function exportMutationReport(
        Branch $branch,
        Collection $logs,
        User $user,
        string $filterType = 'all',
        string $searchQuery = ''
    ): StreamedResponse {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Riwayat Mutasi');

        $sheet->setShowGridLines(true);

        // 1. Title Block (Baris 1 - 2)
        $sheet->mergeCells('A1:L1');
        $sheet->setCellValue('A1', 'OPTIK GUMELAR');
        $sheet->getStyle('A1')->getFont()->setName('Calibri')->setSize(16)->setBold(true)->getColor()->setRGB('075766');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:L2');
        $sheet->setCellValue('A2', 'LAPORAN RIWAYAT MUTASI STOK PRODUK (AUDIT LOG)');
        $sheet->getStyle('A2')->getFont()->setName('Calibri')->setSize(12)->setBold(true)->getColor()->setRGB('334155');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // 2. Metadata Box (Baris 4 - 6)
        $filterLabel = match ($filterType) {
            'frame' => 'Khusus Frame Kacamata',
            'lens' => 'Khusus Lensa',
            'accessory' => 'Khusus Aksesoris',
            default => 'Semua Tipe Produk',
        };
        if (!empty($searchQuery)) {
            $filterLabel .= " (Kata Kunci: \"{$searchQuery}\")";
        }

        $sheet->setCellValue('A4', 'Nama Cabang');
        $sheet->setCellValue('B4', ': ' . ($branch->name ?? 'Semua Cabang') . ' (' . ($branch->code ?? '-') . ')');
        $sheet->setCellValue('I4', 'Tanggal Unduh');
        $sheet->setCellValue('J4', ': ' . date('d/m/Y H:i') . ' WIB');

        $sheet->setCellValue('A5', 'Alamat Cabang');
        $sheet->setCellValue('B5', ': ' . ($branch->address ?? '-'));
        $sheet->setCellValue('I5', 'Petugas Export');
        $sheet->setCellValue('J5', ': ' . ($user->name ?? 'Admin') . ' (' . ($user->role ?? 'ADMIN') . ')');

        $sheet->setCellValue('A6', 'Kategori Filter');
        $sheet->setCellValue('B6', ': ' . $filterLabel);
        $sheet->setCellValue('I6', 'Total Mutasi');
        $sheet->setCellValue('J6', ': ' . count($logs) . ' transaksi tercatat');

        $sheet->getStyle('A4:A6')->getFont()->setBold(true)->getColor()->setRGB('475569');
        $sheet->getStyle('I4:I6')->getFont()->setBold(true)->getColor()->setRGB('475569');
        $sheet->getStyle('B4:B6')->getFont()->setBold(true);
        $sheet->getStyle('J4:J6')->getFont()->setBold(true);

        // 3. Table Header (Baris 8)
        $headerRow = 8;
        $headers = [
            'A' => 'NO',
            'B' => 'ID MUTASI',
            'C' => 'TANGGAL & WAKTU',
            'D' => 'CABANG',
            'E' => 'PETUGAS / USER',
            'F' => 'TIPE MUTASI',
            'G' => 'JENIS PRODUK',
            'H' => 'NAMA PRODUK',
            'I' => 'JUMLAH (QTY)',
            'J' => 'STOK SEBELUM',
            'K' => 'STOK SESUDAH',
            'L' => 'KETERANGAN / ALASAN',
        ];

        foreach ($headers as $col => $title) {
            $cell = $col . $headerRow;
            $sheet->setCellValue($cell, $title);
        }

        // Styling Table Header (Navy/Slate Elegant Background)
        $sheet->getRowDimension($headerRow)->setRowHeight(28);
        $headerRange = 'A' . $headerRow . ':L' . $headerRow;
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 10,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E293B'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '0F172A'],
                ],
            ],
        ]);

        // 4. Data Rows (Mulai Baris 9)
        $currentRow = $headerRow + 1;
        $no = 1;

        foreach ($logs as $log) {
            $qty = (int) $log->quantity;
            $before = (int) $log->stock_before;
            $after = (int) $log->stock_after;

            $actionText = match ($log->type) {
                'IN' => 'MASUK (IN)',
                'OUT' => 'KELUAR (OUT)',
                default => 'PENYESUAIAN (ADJ)',
            };

            $sheet->getRowDimension($currentRow)->setRowHeight(22);

            $sheet->setCellValue('A' . $currentRow, $no++);
            $sheet->setCellValue('B' . $currentRow, '#LOG-' . str_pad((string) $log->id, 5, '0', STR_PAD_LEFT));
            $sheet->setCellValue('C' . $currentRow, $log->created_at ? $log->created_at->format('d/m/Y H:i') : '-');
            $sheet->setCellValue('D' . $currentRow, $log->branch?->name ?? '-');
            $sheet->setCellValue('E' . $currentRow, $log->user?->name ?? 'Sistem');
            $sheet->setCellValue('F' . $currentRow, $actionText);
            $sheet->setCellValue('G' . $currentRow, strtoupper($log->product_type ?? '-'));
            $sheet->setCellValue('H' . $currentRow, $log->product_name ?? '-');
            $sheet->setCellValue('I' . $currentRow, $qty);
            $sheet->setCellValue('J' . $currentRow, $before);
            $sheet->setCellValue('K' . $currentRow, $after);
            $sheet->setCellValue('L' . $currentRow, $log->notes ?: '-');

            // Alignments & Number formats
            $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('B' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('C' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('E' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle('F' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('G' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('H' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle('I' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('J' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('K' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('L' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

            $sheet->getStyle('I' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('J' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('K' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');

            // Pewarnaan khusus pada kolom tipe aksi (IN = Hijau, OUT = Merah, ADJ = Amber)
            if ($log->type === 'IN') {
                $sheet->getStyle('F' . $currentRow)->getFont()->setBold(true)->getColor()->setRGB('15803D');
            } elseif ($log->type === 'OUT') {
                $sheet->getStyle('F' . $currentRow)->getFont()->setBold(true)->getColor()->setRGB('B91C1C');
            } else {
                $sheet->getStyle('F' . $currentRow)->getFont()->setBold(true)->getColor()->setRGB('B45309');
            }

            // Zebra Striping
            $rowBg = ($no % 2 === 0) ? 'FFFFFF' : 'F8FAFC';
            $sheet->getStyle('A' . $currentRow . ':L' . $currentRow)->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $rowBg],
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E2E8F0'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

            $currentRow++;
        }

        // 5. Total Row / Footer Summary
        $lastDataRow = $currentRow - 1;
        $sheet->getRowDimension($currentRow)->setRowHeight(25);

        $sheet->mergeCells('A' . $currentRow . ':H' . $currentRow);
        $sheet->setCellValue('A' . $currentRow, 'TOTAL KUANTITAS MUTASI');
        $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        if ($currentRow > $headerRow + 1) {
            $sheet->setCellValue('I' . $currentRow, "=SUM(I" . ($headerRow + 1) . ":I{$lastDataRow})");
        } else {
            $sheet->setCellValue('I' . $currentRow, 0);
        }

        $sheet->setCellValue('J' . $currentRow, '-');
        $sheet->setCellValue('K' . $currentRow, '-');
        $sheet->setCellValue('L' . $currentRow, '-');

        $sheet->getStyle('I' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('J' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('K' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('L' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle('I' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');

        $totalRange = 'A' . $currentRow . ':L' . $currentRow;
        $sheet->getStyle($totalRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 10,
                'color' => ['rgb' => '0F172A'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E2E8F0'],
            ],
            'borders' => [
                'top' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '94A3B8'],
                ],
                'bottom' => [
                    'borderStyle' => Border::BORDER_DOUBLE,
                    'color' => ['rgb' => '0F172A'],
                ],
                'left' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
                'right' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
                'inside' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        // 6. Lebar Kolom
        $columns = [
            'A' => 8,   // No
            'B' => 16,  // ID Mutasi
            'C' => 18,  // Tanggal & Waktu
            'D' => 20,  // Cabang
            'E' => 22,  // Petugas
            'F' => 22,  // Tipe Mutasi
            'G' => 16,  // Jenis Produk
            'H' => 35,  // Nama Produk
            'I' => 16,  // Qty
            'J' => 16,  // Sebelum
            'K' => 16,  // Sesudah
            'L' => 38,  // Keterangan
        ];

        foreach ($columns as $col => $minWidth) {
            $sheet->getColumnDimension($col)->setWidth($minWidth);
        }

        $branchCode = $branch->code ?? 'all';
        $filename = "Laporan_Mutasi_{$branchCode}_" . date('Ymd_His') . ".xlsx";

        return $this->streamSpreadsheet($spreadsheet, $filename);
    }

    /**
     * Mengalirkan Spreadsheet langsung ke browser sebagai file unduhan .xlsx
     */
    protected function streamSpreadsheet(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            // Simpan ke output stream PHP
            $writer->save('php://output');
        }, 200, $headers);
    }
}

