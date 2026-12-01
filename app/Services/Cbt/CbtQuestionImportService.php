<?php

namespace App\Services\Cbt;

use DOMDocument;
use DOMXPath;
use ZipArchive;

class CbtQuestionImportService
{
    /**
     * Generate a UTF-8 CSV template with sample questions for all 5 types.
     */
    public function generateCsvTemplate(): string
    {
        $bom = "\xEF\xBB\xBF";
        $headers = ['nomor', 'tipe_soal', 'bobot', 'pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci'];

        $samples = [
            ['1', 'PG', '2', 'Hasil dari 15 + 25 x 2 adalah ...', '80', '65', '55', '70', '', 'B'],
            ['2', 'PGK', '3', 'Manakah yang merupakan bilangan prima? (Pilih lebih dari satu)', '2', '4', '5', '9', '', 'A,C'],
            ['3', 'BS', '2', 'Tentukan Benar (B) atau Salah (S) untuk pernyataan berikut:', 'Jakarta adalah ibu kota Indonesia', 'Matahari terbit dari sebelah barat', '', '', '', 'B,S'],
            ['4', 'MENJODOHKAN', '3', 'Pasangkan negara dengan ibu kotanya secara tepat:', 'Indonesia=Jakarta', 'Jepang=Tokyo', 'Malaysia=Kuala Lumpur', '', '', 'AUTO'],
            ['5', 'URAIAN', '5', 'Jelaskan secara singkat proses terjadinya fotosintesis pada tumbuhan!', '', '', '', '', '', 'Tumbuhan menggunakan cahaya matahari, air, dan CO2 untuk menghasilkan glukosa dan oksigen.'],
        ];

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $headers);
        foreach ($samples as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $bom.$csv;
    }

    /**
     * Parse uploaded CSV file into normalized question arrays.
     *
     * @return array<int, array<string, mixed>>
     */
    public function parseCsvFile(string $filePath, int $startNumber = 1): array
    {
        $raw = file_get_contents($filePath);
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        // Strip UTF-8 BOM if present
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $firstLine = $lines[0] ?? '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $raw);
        rewind($handle);

        $header = null;
        $questions = [];
        $nextNum = $startNumber;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($row === [null] || count(array_filter($row, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }

            if ($header === null) {
                $header = array_map(fn ($h) => strtolower(trim((string) $h)), $row);

                continue;
            }

            $assoc = [];
            foreach ($header as $idx => $colName) {
                $assoc[$colName] = trim((string) ($row[$idx] ?? ''));
            }

            $parsed = $this->normalizeSpreadsheetRow($assoc, $nextNum);
            if ($parsed !== null) {
                $questions[] = $parsed;
                $nextNum = $parsed['question_number'] + 1;
            }
        }

        fclose($handle);

        return $questions;
    }

    /**
     * Parse plain text pasted questions into normalized question arrays.
     *
     * @return array<int, array<string, mixed>>
     */
    public function parsePlainText(string $text, int $startNumber = 1): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", trim($text));
        if ($normalized === '') {
            return [];
        }

        // Split on lines starting with number + dot/paren, e.g. "1. " or "1) "
        $blocks = preg_split('/(?=^\s*\d+[\.\)]\s+)/m', $normalized) ?: [];
        $questions = [];
        $nextNum = $startNumber;

        foreach ($blocks as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }

            $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), fn ($l) => $l !== ''));
            if (count($lines) === 0) {
                continue;
            }

            $number = $nextNum;
            $first = $lines[0];
            if (preg_match('/^(\d+)[\.\)]\s*(.+)$/', $first, $m)) {
                $number = max(1, (int) $m[1]);
                $lines[0] = trim($m[2]);
            }

            $type = 'PG';
            $weight = 1.0;
            $keyRaw = '';
            $options = [];
            $questionLines = [];

            foreach ($lines as $line) {
                if (preg_match('/^\[(PG|PGK|BS|MENJODOHKAN|URAIAN)\]\s*(.*)$/i', $line, $m)) {
                    $type = strtoupper($m[1]);
                    if (trim($m[2]) !== '') {
                        $questionLines[] = trim($m[2]);
                    }

                    continue;
                }

                if (preg_match('/^(?:bobot|skor)\s*:\s*([\d\.]+)/i', $line, $m)) {
                    $weight = max(0.5, (float) $m[1]);

                    continue;
                }

                if (preg_match('/^(?:kunci|jawaban)\s*:\s*(.+)$/i', $line, $m)) {
                    $keyRaw = trim($m[1]);

                    continue;
                }

                if (preg_match('/^([A-E])[\.\)]\s*(.+)$/i', $line, $m)) {
                    $options[] = [
                        'code' => strtoupper($m[1]),
                        'text' => trim($m[2]),
                    ];

                    continue;
                }

                $questionLines[] = $line;
            }

            $questionText = trim(implode("\n", $questionLines));
            if ($questionText === '') {
                continue;
            }

            if (count($options) === 0 && $type === 'PG') {
                $type = 'URAIAN';
            }

            $answerKey = null;
            $formattedOptions = null;

            if ($type === 'PG') {
                $formattedOptions = $options;
                $answerKey = strtoupper(preg_replace('/[^A-E]/i', '', $keyRaw) ?: ($options[0]['code'] ?? 'A'));
            } elseif ($type === 'PGK') {
                $formattedOptions = $options;
                $parts = array_values(array_filter(array_map(
                    fn ($x) => strtoupper(trim($x)),
                    preg_split('/[,\s;]+/', $keyRaw) ?: []
                )));
                $answerKey = count($parts) > 0 ? $parts : [($options[0]['code'] ?? 'A')];
            } else {
                $type = 'URAIAN';
                $answerKey = $keyRaw;
            }

            $questions[] = [
                'question_number' => $number,
                'question_type' => $type,
                'question_text' => $questionText,
                'options' => $formattedOptions,
                'answer_key' => $answerKey,
                'weight' => $weight,
            ];

            $nextNum = $number + 1;
        }

        return $questions;
    }

    /**
     * Parse a Word (.docx) document into normalized question arrays.
     *
     * @return array<int, array<string, mixed>>
     */
    public function parseDocxFile(string $filePath, int $startNumber = 1): array
    {
        if (! class_exists(ZipArchive::class)) {
            return [];
        }

        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            return [];
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if (! $xml) {
            return [];
        }

        $dom = new DOMDocument;
        $prevUseErrors = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        if (! $loaded) {
            return [];
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        // First try structured table rows if a table with >= 4 columns exists
        $tables = $xpath->query('//w:body/w:tbl');
        if ($tables && $tables->length > 0) {
            $tableQuestions = $this->parseDocxTable($xpath, $tables->item(0), $startNumber);
            if (count($tableQuestions) > 0) {
                return $tableQuestions;
            }
        }

        // Otherwise extract paragraph lines and parse as numbered text
        $paragraphs = $xpath->query('//w:p');
        $lines = [];
        if ($paragraphs) {
            foreach ($paragraphs as $p) {
                $texts = $xpath->query('.//w:t', $p);
                $line = '';
                if ($texts) {
                    foreach ($texts as $t) {
                        $line .= $t->nodeValue;
                    }
                }
                $line = trim($line);
                if ($line !== '') {
                    $lines[] = $line;
                }
            }
        }

        return $this->parsePlainText(implode("\n", $lines), $startNumber);
    }

    /**
     * Normalize a row from CSV/Word table into question array.
     *
     * @param  array<string, string>  $row
     * @return array<string, mixed>|null
     */
    protected function normalizeSpreadsheetRow(array $row, int $fallbackNumber): ?array
    {
        $questionText = $row['pertanyaan'] ?? $row['soal'] ?? '';
        if ($questionText === '') {
            return null;
        }

        $number = (int) ($row['nomor'] ?? $row['no'] ?? 0);
        if ($number <= 0) {
            $number = $fallbackNumber;
        }

        $type = strtoupper($row['tipe_soal'] ?? $row['tipe'] ?? 'PG');
        if (! in_array($type, ['PG', 'PGK', 'BS', 'MENJODOHKAN', 'URAIAN'], true)) {
            $type = 'PG';
        }

        $weight = (float) ($row['bobot'] ?? 1);
        if ($weight <= 0) {
            $weight = 1.0;
        }

        $rawOpts = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $letter) {
            $val = trim((string) ($row['opsi_'.$letter] ?? ''));
            if ($val !== '') {
                $rawOpts[] = ['code' => strtoupper($letter), 'text' => $val];
            }
        }

        $rawKey = trim((string) ($row['kunci'] ?? $row['jawaban'] ?? ''));

        if ($type === 'PG') {
            return [
                'question_number' => $number,
                'question_type' => 'PG',
                'question_text' => $questionText,
                'options' => $rawOpts,
                'answer_key' => strtoupper(preg_replace('/[^A-E]/i', '', $rawKey) ?: ($rawOpts[0]['code'] ?? 'A')),
                'weight' => $weight,
            ];
        }

        if ($type === 'PGK') {
            $keys = array_values(array_filter(array_map(
                fn ($x) => strtoupper(trim($x)),
                preg_split('/[,\s;]+/', $rawKey) ?: []
            )));

            return [
                'question_number' => $number,
                'question_type' => 'PGK',
                'question_text' => $questionText,
                'options' => $rawOpts,
                'answer_key' => count($keys) > 0 ? $keys : [($rawOpts[0]['code'] ?? 'A')],
                'weight' => $weight,
            ];
        }

        if ($type === 'BS') {
            $items = [];
            $keyParts = array_values(array_map(
                fn ($x) => strtoupper(trim($x)) === 'S' ? 'S' : 'B',
                preg_split('/[,\s;]+/', $rawKey) ?: []
            ));
            $bsKeyMap = [];
            foreach ($rawOpts as $idx => $opt) {
                $id = 'p'.($idx + 1);
                $items[] = ['id' => $id, 'statement' => $opt['text']];
                $bsKeyMap[$id] = $keyParts[$idx] ?? 'B';
            }

            return [
                'question_number' => $number,
                'question_type' => 'BS',
                'question_text' => $questionText,
                'options' => ['items' => $items],
                'answer_key' => $bsKeyMap,
                'weight' => $weight,
            ];
        }

        if ($type === 'MENJODOHKAN') {
            $premises = [];
            $responses = [];
            $matchKeys = [];

            foreach ($rawOpts as $idx => $opt) {
                if (str_contains($opt['text'], '=')) {
                    [$left, $right] = array_map('trim', explode('=', $opt['text'], 2));
                } else {
                    $left = $opt['text'];
                    $right = $opt['text'];
                }
                $mId = 'm'.($idx + 1);
                $rId = 'r'.($idx + 1);
                $premises[] = ['id' => $mId, 'text' => $left];
                $responses[] = ['id' => $rId, 'text' => $right];
                $matchKeys[$mId] = $rId;
            }

            return [
                'question_number' => $number,
                'question_type' => 'MENJODOHKAN',
                'question_text' => $questionText,
                'options' => ['premises' => $premises, 'responses' => $responses],
                'answer_key' => $matchKeys,
                'weight' => $weight,
            ];
        }

        return [
            'question_number' => $number,
            'question_type' => 'URAIAN',
            'question_text' => $questionText,
            'options' => null,
            'answer_key' => $rawKey,
            'weight' => $weight,
        ];
    }

    /**
     * Extract table rows from Word XML if formatted like the CSV template.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function parseDocxTable(DOMXPath $xpath, \DOMNode $table, int $startNumber): array
    {
        $rows = $xpath->query('.//w:tr', $table);
        if (! $rows || $rows->length < 2) {
            return [];
        }

        $header = null;
        $questions = [];
        $nextNum = $startNumber;

        foreach ($rows as $rowNode) {
            $cells = $xpath->query('./w:tc', $rowNode);
            if (! $cells || $cells->length < 3) {
                continue;
            }

            $values = [];
            foreach ($cells as $cell) {
                $texts = $xpath->query('.//w:t', $cell);
                $cellStr = '';
                if ($texts) {
                    foreach ($texts as $t) {
                        $cellStr .= $t->nodeValue;
                    }
                }
                $values[] = trim($cellStr);
            }

            if ($header === null) {
                $candidate = array_map(fn ($v) => strtolower(trim($v)), $values);
                if (in_array('pertanyaan', $candidate, true) || in_array('soal', $candidate, true)) {
                    $header = $candidate;

                    continue;
                }

                return [];
            }

            $assoc = [];
            foreach ($header as $idx => $colName) {
                $assoc[$colName] = $values[$idx] ?? '';
            }

            $parsed = $this->normalizeSpreadsheetRow($assoc, $nextNum);
            if ($parsed !== null) {
                $questions[] = $parsed;
                $nextNum = $parsed['question_number'] + 1;
            }
        }

        return $questions;
    }
}
