<?php
namespace App;

class ComparisonEngine {
    private $mode;
    private $matchRules;

    public function __construct($mode = 'smart', $matchRules = []) {
        $this->mode = $mode;
        // matchRules: array of ['a' => 'HeaderA', 'b' => 'HeaderB', 'type' => 'string|ic']
        $this->matchRules = $matchRules;
    }

    /**
     * Generate a unique key for a row based on match rules.
     */
    private function generateKey($row, $isA = true) {
        $keyParts = [];
        foreach ($this->matchRules as $rule) {
            $colName = $isA ? $rule['a'] : $rule['b'];
            $val = $row[$colName] ?? '';
            
            if ($rule['type'] === 'ic') {
                $val = Normalizer::normalizeIc($val, $this->mode);
            } else {
                $val = Normalizer::normalizeString($val, $this->mode);
            }
            $keyParts[] = $val;
        }
        return implode('|||', $keyParts);
    }

    /**
     * Run the comparison.
     */
    public function compare(ExcelReader $readerA, ExcelReader $readerB) {
        $results = [];
        $stats = [
            'total_a' => 0,
            'total_b' => 0,
            'matched' => 0,
            'not_matched' => 0,
            'missing_a' => 0,
            'missing_b' => 0,
            'duplicates_a' => 0,
            'duplicates_b' => 0,
            'invalid_records' => 0,
            'modified_records' => 0
        ];

        // 1. Index File B
        $mapB = [];
        $genB = $readerB->getRowsGenerator();
        foreach ($genB as $rowB) {
            $stats['total_b']++;
            $key = $this->generateKey($rowB, false);
            
            if (empty(str_replace('|||', '', $key))) {
                $stats['invalid_records']++;
                continue;
            }

            if (isset($mapB[$key])) {
                $stats['duplicates_b']++;
                // We keep a list of duplicates to mark them later if needed
                $mapB[$key]['_duplicates'][] = $rowB;
            } else {
                $mapB[$key] = $rowB;
                $mapB[$key]['_duplicates'] = [];
                $mapB[$key]['_matched'] = false;
            }
        }

        // 2. Iterate File A and Compare
        $mapA = [];
        $genA = $readerA->getRowsGenerator();
        $rowNo = 1;
        
        foreach ($genA as $rowA) {
            $stats['total_a']++;
            $key = $this->generateKey($rowA, true);
            
            if (empty(str_replace('|||', '', $key))) {
                $stats['invalid_records']++;
                continue;
            }

            if (isset($mapA[$key])) {
                $stats['duplicates_a']++;
                // Handle duplicate in File A
                $results[] = $this->buildResultRow($rowNo, $rowA, null, 'Duplicate (File A)', 'Found duplicate in File A');
            } else {
                $mapA[$key] = true;
                
                if (isset($mapB[$key])) {
                    $stats['matched']++;
                    $mapB[$key]['_matched'] = true;
                    // Check for modification if there are other columns, but for now we mark Match
                    // Real implementation of 'modified' would compare other non-key columns.
                    $results[] = $this->buildResultRow($rowNo, $rowA, $mapB[$key], 'Match', '');
                } else {
                    $stats['missing_b']++;
                    $results[] = $this->buildResultRow($rowNo, $rowA, null, 'Missing in File B', 'Not found in File B');
                }
            }
            $rowNo++;
        }

        // 3. Find Missing in File A (unmatched from File B)
        foreach ($mapB as $key => $rowB) {
            if (!$rowB['_matched']) {
                $stats['missing_a']++;
                $results[] = $this->buildResultRow($rowNo, null, $rowB, 'Missing in File A', 'Not found in File A');
                $rowNo++;
            }
        }

        return ['stats' => $stats, 'results' => $results];
    }

    private function buildResultRow($rowNo, $rowA, $rowB, $status, $remarks) {
        // We extract common fields to display in DataTables. 
        // This relies on the UI sending mapping for Name, IC, Student ID.
        // For simplicity in engine, we just serialize full row or extract first few keys.
        
        return [
            'row_no' => $rowNo,
            'name_a' => $rowA ? (array_values($rowA)[0] ?? '') : '',
            'name_b' => $rowB ? (array_values($rowB)[0] ?? '') : '',
            'ic_a' => $rowA ? (array_values($rowA)[1] ?? '') : '',
            'ic_b' => $rowB ? (array_values($rowB)[1] ?? '') : '',
            'student_id_a' => $rowA ? (array_values($rowA)[2] ?? '') : '',
            'student_id_b' => $rowB ? (array_values($rowB)[2] ?? '') : '',
            'status' => $status,
            'difference' => '',
            'remarks' => $remarks
        ];
    }
}
