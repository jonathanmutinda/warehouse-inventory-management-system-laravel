<?php

declare(strict_types=1);

namespace App\Services\Report;

use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportCsvExportService
{
    /**
     * Stream a CSV report download.
     *
     * @param list<string> $headers
     * @param iterable<array<int, mixed>> $rows
     */
    public function download(
        string $filenamePrefix,
        array $headers,
        iterable $rows
    ): StreamedResponse {
        $filename = $this->generateFilename($filenamePrefix);

        return response()->streamDownload(
            function () use ($headers, $rows): void {
                $output = fopen('php://output', 'wb');

                if ($output === false) {
                    throw new RuntimeException(
                        'Unable to open the CSV output stream.'
                    );
                }

                try {
                    $this->writeRow($output, $headers);

                    foreach ($rows as $row) {
                        $this->writeRow(
                            $output,
                            $this->stringifyRow($row)
                        );
                    }
                } finally {
                    fclose($output);
                }
            },
            $filename,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
                'Pragma' => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    /**
     * Convert row values into CSV-compatible strings.
     *
     * Numeric values remain numeric text. Untrusted text values
     * beginning with spreadsheet formula characters are prefixed
     * to prevent spreadsheet formula execution.
     *
     * @param array<int, mixed> $row
     * @return list<string>
     */
    private function stringifyRow(array $row): array
    {
        return array_map(
            function (mixed $value): string {
                if ($value === null) {
                    return '';
                }

                if (is_bool($value)) {
                    return $value ? '1' : '0';
                }

                if (is_scalar($value)) {
                    $stringValue = (string) $value;

                    if (
                        is_string($value)
                        && $this->isPotentialFormula($stringValue)
                    ) {
                        return "'" . $stringValue;
                    }

                    return $stringValue;
                }

                return '';
            },
            array_values($row)
        );
    }

    /**
     * Detect text values that spreadsheet applications may
     * interpret as formulas.
     */
    private function isPotentialFormula(string $value): bool
    {
        return preg_match(
            '/^[\x00-\x20]*[=+\-@]/',
            $value
        ) === 1;
    }

    /**
     * Write one CSV record using standard CSV escaping.
     *
     * @param resource $output
     * @param array<int, mixed> $row
     */
    private function writeRow($output, array $row): void
    {
        $result = fputcsv(
            $output,
            $this->stringifyRow($row),
            ',',
            '"',
            '',
            "\r\n"
        );

        if ($result === false) {
            throw new RuntimeException(
                'Unable to write a CSV report row.'
            );
        }
    }

    /**
     * Generate a safe CSV filename.
     */
    private function generateFilename(string $prefix): string
    {
        $prefix = trim($prefix);

        $safePrefix = preg_replace(
            '/[^A-Za-z0-9_-]+/',
            '-',
            $prefix
        );

        $safePrefix = trim((string) $safePrefix, '-_');

        if ($safePrefix === '') {
            $safePrefix = 'report';
        }

        return sprintf(
            '%s-%s.csv',
            $safePrefix,
            now()->format('Y-m-d-H-i-s')
        );
    }
}
