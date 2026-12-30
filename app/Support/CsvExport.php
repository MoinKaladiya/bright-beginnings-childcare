<?php

namespace App\Support;

class CsvExport
{
    public static function download($fileName, $headings, $rows)
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, $headings, ',', '"', '');

            foreach ($rows as $row) {
                foreach ($row as &$value) {
                    if (is_string($value) && preg_match('/^[\s]*[=+@-]/u', $value)) {
                        $value = "'".$value;
                    }
                }
                unset($value);
                fputcsv($file, $row, ',', '"', '');
            }
            fclose($file);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
