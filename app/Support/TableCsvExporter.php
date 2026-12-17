<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class TableCsvExporter
{
    public static function download(EloquentBuilder|QueryBuilder $query, string $filename, array $headers, callable $row): StreamedResponse
    {
        return response()->streamDownload(static function () use ($query, $headers, $row): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headers, ',', '"', '');
            foreach ($query->lazy(500) as $record) {
                $values = array_map(static function ($value): string {
                    $text = (string) ($value ?? '');
                    return preg_match('/^[\x00-\x20]*[=+\-@]/', $text) || preg_match('/^[\x00-\x1F]/', $text)
                        ? "'".$text : $text;
                }, $row($record));
                fputcsv($output, $values, ',', '"', '');
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
