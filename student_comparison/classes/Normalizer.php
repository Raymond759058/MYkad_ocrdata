<?php
namespace App;

class Normalizer {
    
    /**
     * Normalize IC Number.
     * Examples: 
     * 010101-01-5555 -> 010101015555
     * 010101 01 5555 -> 010101015555
     */
    public static function normalizeIc($ic, $mode = 'smart') {
        if (empty($ic)) return '';
        if ($mode === 'exact') return trim($ic);
        
        // Smart mode: remove dash, slash, dot, spaces
        $ic = preg_replace('/[\-\/\.\s]/', '', $ic);
        return trim($ic);
    }

    /**
     * Normalize strings (e.g., Names)
     * Smart Match should ignore uppercase, lowercase, multiple spaces,
     * leading/trailing spaces, special characters, dash, slash, dot.
     */
    public static function normalizeString($str, $mode = 'smart') {
        if (empty($str)) return '';
        if ($mode === 'exact') return trim($str);
        
        // Smart mode
        $str = strtolower($str);
        // Remove special characters, keeping only alphanumeric and spaces
        $str = preg_replace('/[^a-z0-9\s]/', '', $str);
        // Replace multiple spaces with a single space
        $str = preg_replace('/\s+/', ' ', $str);
        
        return trim($str);
    }

    /**
     * Compare two values based on mode.
     */
    public static function compare($valA, $valB, $type = 'string', $mode = 'smart') {
        if ($type === 'ic') {
            $valA = self::normalizeIc($valA, $mode);
            $valB = self::normalizeIc($valB, $mode);
        } else {
            $valA = self::normalizeString($valA, $mode);
            $valB = self::normalizeString($valB, $mode);
        }
        
        return $valA === $valB;
    }
}
