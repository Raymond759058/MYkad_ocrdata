<?php
namespace App;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

class ChunkReadFilter implements IReadFilter {
    private $startRow = 0;
    private $endRow   = 0;

    public function setRows($startRow, $chunkSize) {
        $this->startRow = $startRow;
        $this->endRow   = $startRow + $chunkSize - 1;
    }

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool {
        // Read headers (row 1) and the specified chunk
        if ($row == 1 || ($row >= $this->startRow && $row <= $this->endRow)) {
            return true;
        }
        return false;
    }
}

class ExcelReader {
    private $filepath;
    private $chunkSize = 5000;
    private $reader;
    private $chunkFilter;

    public function __construct($filepath) {
        $this->filepath = $filepath;
        $this->reader = IOFactory::createReaderForFile($filepath);
        $this->reader->setReadDataOnly(true);
        $this->chunkFilter = new ChunkReadFilter();
        $this->reader->setReadFilter($this->chunkFilter);
    }

    /**
     * Get Headers (First row)
     */
    public function getHeaders() {
        $this->chunkFilter->setRows(1, 1);
        $spreadsheet = $this->reader->load($this->filepath);
        $sheet = $spreadsheet->getActiveSheet();
        $rowIterator = $sheet->getRowIterator(1, 1);
        $headers = [];
        
        foreach ($rowIterator as $row) {
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
            foreach ($cellIterator as $cell) {
                $headers[] = $cell->getValue();
            }
        }
        
        $spreadsheet->disconnectWorksheets();
        return $headers;
    }

    /**
     * Get first N rows for preview (after header)
     */
    public function getPreview($limit = 20) {
        $this->chunkFilter->setRows(2, $limit);
        $spreadsheet = $this->reader->load($this->filepath);
        $sheet = $spreadsheet->getActiveSheet();
        
        $data = [];
        foreach ($sheet->getRowIterator(2, $limit + 1) as $row) {
            $rowData = [];
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
            $isEmpty = true;
            foreach ($cellIterator as $cell) {
                $val = $cell->getValue();
                $rowData[] = $val;
                if (!empty($val)) $isEmpty = false;
            }
            if (!$isEmpty) {
                $data[] = $rowData;
            }
        }
        
        $spreadsheet->disconnectWorksheets();
        return $data;
    }

    /**
     * Generator for iterating over all rows in chunks
     */
    public function getRowsGenerator() {
        $startRow = 2;
        $headers = $this->getHeaders();
        $colCount = count($headers);

        while (true) {
            $this->chunkFilter->setRows($startRow, $this->chunkSize);
            $spreadsheet = $this->reader->load($this->filepath);
            $sheet = $spreadsheet->getActiveSheet();
            
            $rowCount = 0;
            try {
                // Determine highest row loaded to avoid beyond highest row exception
                $highestLoadedRow = $sheet->getHighestRow();
                if ($startRow > $highestLoadedRow && $highestLoadedRow > 1) {
                    break;
                }
                
                $iterator = $sheet->getRowIterator($startRow, $startRow + $this->chunkSize - 1);
                foreach ($iterator as $row) {
                    $rowData = [];
                    $cellIterator = $row->getCellIterator();
                    $cellIterator->setIterateOnlyExistingCells(false);
                    $i = 0;
                    $isEmpty = true;
                    foreach ($cellIterator as $cell) {
                        if ($i >= $colCount) break;
                        $val = $cell->getValue();
                        $rowData[$headers[$i] ?? "Col_$i"] = $val;
                        if (!empty($val)) $isEmpty = false;
                        $i++;
                    }
                    
                    // Skip completely empty rows
                    if (!$isEmpty) {
                        yield $rowData;
                    }
                    $rowCount++;
                }
            } catch (\PhpOffice\PhpSpreadsheet\Exception $e) {
                // If the start row is beyond highest row, we have reached the end.
                break;
            }
            
            $spreadsheet->disconnectWorksheets();
            
            // If less rows were found than chunkSize, we've reached the end
            if ($rowCount < $this->chunkSize) {
                break;
            }
            
            $startRow += $this->chunkSize;
        }
    }
}
