<?php
namespace App;

class DuplicateDetector {
    private $mode;

    public function __construct($mode = 'smart') {
        $this->mode = $mode;
    }

    /**
     * Detect duplicates in a single Excel file based on specified columns.
     */
    public function detect(ExcelReader $reader, $columns, $type = 'string') {
        $seen = [];
        $duplicates = [];
        $generator = $reader->getRowsGenerator();
        
        $rowNo = 1;
        foreach ($generator as $row) {
            $keyParts = [];
            foreach ($columns as $col) {
                $val = $row[$col] ?? '';
                if ($type === 'ic') {
                    $keyParts[] = Normalizer::normalizeIc($val, $this->mode);
                } else {
                    $keyParts[] = Normalizer::normalizeString($val, $this->mode);
                }
            }
            $key = implode('|||', $keyParts);
            
            if (empty(str_replace('|||', '', $key))) {
                $rowNo++;
                continue;
            }

            if (isset($seen[$key])) {
                $duplicates[] = [
                    'original_row' => $seen[$key]['row_no'],
                    'duplicate_row' => $rowNo,
                    'data' => $row
                ];
            } else {
                $seen[$key] = [
                    'row_no' => $rowNo,
                    'data' => $row
                ];
            }
            $rowNo++;
        }

        return [
            'total_rows' => $rowNo - 1,
            'duplicate_count' => count($duplicates),
            'duplicates' => $duplicates
        ];
    }
}
