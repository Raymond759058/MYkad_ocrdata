<?php
namespace App;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use Dompdf\Dompdf;
use Dompdf\Options;
use PDO;

class Exporter {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function export($comparisonId, $format = 'xlsx') {
        $stmt = $this->db->prepare("SELECT * FROM comparison_results WHERE comparison_id = ? ORDER BY id ASC");
        $stmt->execute([$comparisonId]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $statsStmt = $this->db->prepare("SELECT * FROM comparisons WHERE id = ?");
        $statsStmt->execute([$comparisonId]);
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

        if (!$stats) {
            die("Comparison not found.");
        }

        $filename = "Comparison_Result_" . date('Ymd_His');

        if ($format === 'pdf') {
            return $this->exportPdf($results, $stats, $filename);
        } else if ($format === 'csv') {
            return $this->exportCsv($results, $filename);
        } else {
            return $this->exportExcel($results, $stats, $filename);
        }
    }

    private function exportExcel($results, $stats, $filename) {
        $spreadsheet = new Spreadsheet();
        
        // Summary Sheet
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Summary');
        
        $sheet->setCellValue('A1', 'Comparison Summary');
        $sheet->setCellValue('A3', 'Total File A');
        $sheet->setCellValue('B3', $stats['total_a']);
        $sheet->setCellValue('A4', 'Total File B');
        $sheet->setCellValue('B4', $stats['total_b']);
        $sheet->setCellValue('A5', 'Matched');
        $sheet->setCellValue('B5', $stats['matched']);
        $sheet->setCellValue('A6', 'Missing in File A');
        $sheet->setCellValue('B6', $stats['missing_a']);
        $sheet->setCellValue('A7', 'Missing in File B');
        $sheet->setCellValue('B7', $stats['missing_b']);
        $sheet->setCellValue('A8', 'Duplicates A');
        $sheet->setCellValue('B8', $stats['duplicates_a']);
        
        // Detailed Results Sheet
        $spreadsheet->createSheet();
        $spreadsheet->setActiveSheetIndex(1);
        $sheet2 = $spreadsheet->getActiveSheet();
        $sheet2->setTitle('Detailed Results');

        $headers = ['No', 'Status', 'Name A', 'Name B', 'IC A', 'IC B', 'Student ID A', 'Student ID B', 'Remarks'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet2->setCellValue($col . '1', $header);
            $col++;
        }

        $rowNo = 2;
        foreach ($results as $row) {
            $sheet2->setCellValue('A' . $rowNo, $row['row_no']);
            $sheet2->setCellValue('B' . $rowNo, $row['status']);
            $sheet2->setCellValue('C' . $rowNo, $row['name_a']);
            $sheet2->setCellValue('D' . $rowNo, $row['name_b']);
            $sheet2->setCellValue('E' . $rowNo, $row['ic_a']);
            $sheet2->setCellValue('F' . $rowNo, $row['ic_b']);
            $sheet2->setCellValue('G' . $rowNo, $row['student_id_a']);
            $sheet2->setCellValue('H' . $rowNo, $row['student_id_b']);
            $sheet2->setCellValue('I' . $rowNo, $row['remarks']);
            $rowNo++;
        }

        $spreadsheet->setActiveSheetIndex(0);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'. $filename .'.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    private function exportCsv($results, $filename) {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = ['No', 'Status', 'Name A', 'Name B', 'IC A', 'IC B', 'Student ID A', 'Student ID B', 'Remarks'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '1', $header);
            $col++;
        }

        $rowNo = 2;
        foreach ($results as $row) {
            $sheet->setCellValue('A' . $rowNo, $row['row_no']);
            $sheet->setCellValue('B' . $rowNo, $row['status']);
            $sheet->setCellValue('C' . $rowNo, $row['name_a']);
            $sheet->setCellValue('D' . $rowNo, $row['name_b']);
            $sheet->setCellValue('E' . $rowNo, $row['ic_a']);
            $sheet->setCellValue('F' . $rowNo, $row['ic_b']);
            $sheet->setCellValue('G' . $rowNo, $row['student_id_a']);
            $sheet->setCellValue('H' . $rowNo, $row['student_id_b']);
            $sheet->setCellValue('I' . $rowNo, $row['remarks']);
            $rowNo++;
        }

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment;filename="'. $filename .'.csv"');
        header('Cache-Control: max-age=0');

        $writer = new Csv($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    private function exportPdf($results, $stats, $filename) {
        $html = '<h2>Comparison Summary</h2>';
        $html .= '<p>Total A: '.$stats['total_a'].'</p>';
        $html .= '<p>Total B: '.$stats['total_b'].'</p>';
        $html .= '<p>Matched: '.$stats['matched'].'</p>';
        
        $html .= '<h2>Detailed Results</h2>';
        $html .= '<table border="1" cellpadding="5" cellspacing="0" style="width: 100%; font-size: 10px;">';
        $html .= '<tr><th>No</th><th>Status</th><th>Name A</th><th>Name B</th><th>IC A</th><th>IC B</th></tr>';
        
        // Limit to 500 rows for PDF to avoid memory issues on huge datasets
        $count = 0;
        foreach ($results as $row) {
            if ($count >= 500) break;
            $html .= '<tr>';
            $html .= '<td>'.$row['row_no'].'</td>';
            $html .= '<td>'.$row['status'].'</td>';
            $html .= '<td>'.$row['name_a'].'</td>';
            $html .= '<td>'.$row['name_b'].'</td>';
            $html .= '<td>'.$row['ic_a'].'</td>';
            $html .= '<td>'.$row['ic_b'].'</td>';
            $html .= '</tr>';
            $count++;
        }
        $html .= '</table>';
        if (count($results) > 500) {
            $html .= '<p><em>Showing first 500 rows. Export to Excel for complete results.</em></p>';
        }

        $options = new Options();
        $options->set('defaultFont', 'Helvetica');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $dompdf->stream($filename . '.pdf', ["Attachment" => true]);
        exit;
    }
}
