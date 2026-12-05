<?php

declare(strict_types=1);
/*
|--------------------------------------------------------------------------
| PHP Source Similarity Checker
|--------------------------------------------------------------------------
| Compares PHP files using PHP's native tokenizer.
| Ignores whitespace and comments.
| Preserves PHP token types and values.
|--------------------------------------------------------------------------
*/

$original = 'C:/xampp/htdocs/compare/app';
$project  = 'C:/xampp/htdocs/Warehouse inventory/app';

$reportPath = 'C:/xampp/htdocs/php-similarity-report.csv';

function collectPhpFiles(string $directory): array
{
    if (!is_dir($directory)) {
        throw new RuntimeException("Directory not found: {$directory}");
    }

    $files = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(
            $directory,
            FilesystemIterator::SKIP_DOTS
        )
    );

    foreach ($iterator as $file) {
        if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
            continue;
        }

        $relative = substr(
            $file->getPathname(),
            strlen($directory) + 1
        );

        $relative = str_replace('\\', '/', $relative);

        $files[$relative] = $file->getPathname();
    }

    ksort($files);

    return $files;
}

function getPhpTokens(string $file): array
{
    $source = file_get_contents($file);

    if ($source === false) {
        throw new RuntimeException("Cannot read file: {$file}");
    }

    $rawTokens = token_get_all($source);

    $tokens = [];

    foreach ($rawTokens as $token) {
        if (is_array($token)) {
            [$id, $text] = $token;

            if (in_array($id, [
                T_WHITESPACE,
                T_COMMENT,
                T_DOC_COMMENT,
            ], true)) {
                continue;
            }

            $tokens[] = [
                'type'  => token_name($id),
                'value' => $text,
            ];
        } else {
            $tokens[] = [
                'type'  => 'CHAR',
                'value' => $token,
            ];
        }
    }

    return $tokens;
}

function createShingles(array $tokens, int $size = 5): array
{
    $count = count($tokens);
    $shingles = [];

    if ($count === 0) {
        return [];
    }

    if ($count < $size) {
        $size = $count;
    }

    for ($i = 0; $i <= $count - $size; $i++) {
        $parts = [];

        for ($j = 0; $j < $size; $j++) {
            $parts[] = json_encode(
                $tokens[$i + $j],
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
        }

        $shingles[] = implode('|', $parts);
    }

    return array_values(array_unique($shingles));
}

function calculateSimilarity(array $original, array $project): float
{
    if ($original === [] && $project === []) {
        return 100.0;
    }

    if ($original === [] || $project === []) {
        return 0.0;
    }

    $a = createShingles($original);
    $b = createShingles($project);

    $intersection = count(array_intersect($a, $b));
    $union = count(array_unique(array_merge($a, $b)));

    if ($union === 0) {
        return 100.0;
    }

    return round(($intersection / $union) * 100, 2);
}

function tokensAreIdentical(array $a, array $b): bool
{
    return $a === $b;
}

$originalFiles = collectPhpFiles($original);
$projectFiles  = collectPhpFiles($project);

$results = [];

foreach ($originalFiles as $relative => $originalPath) {
    if (!isset($projectFiles[$relative])) {
        $results[] = [
            'File'       => $relative,
            'Similarity' => 0,
            'Status'     => 'MISSING',
            'OriginalTokens' => 0,
            'ProjectTokens'  => 0,
        ];

        continue;
    }

    $originalTokens = getPhpTokens($originalPath);
    $projectTokens  = getPhpTokens($projectFiles[$relative]);

    $identical = tokensAreIdentical(
        $originalTokens,
        $projectTokens
    );

    $similarity = calculateSimilarity(
        $originalTokens,
        $projectTokens
    );

    $results[] = [
        'File'       => $relative,
        'Similarity' => $similarity,
        'Status'     => $identical
            ? 'TOKEN-IDENTICAL'
            : 'MODIFIED',
        'OriginalTokens' => count($originalTokens),
        'ProjectTokens'  => count($projectTokens),
    ];
}

$extraFiles = [];

foreach ($projectFiles as $relative => $path) {
    if (!isset($originalFiles[$relative])) {
        $extraFiles[] = [
            'File'       => $relative,
            'Similarity' => '',
            'Status'     => 'EXTRA',
            'OriginalTokens' => '',
            'ProjectTokens'  => '',
        ];
    }
}

$identical = array_filter(
    $results,
    fn ($row) => $row['Status'] === 'TOKEN-IDENTICAL'
);

$modified = array_filter(
    $results,
    fn ($row) => $row['Status'] === 'MODIFIED'
);

$missing = array_filter(
    $results,
    fn ($row) => $row['Status'] === 'MISSING'
);

$matched = array_filter(
    $results,
    fn ($row) => $row['Status'] !== 'MISSING'
);

$average = $matched === []
    ? 0
    : round(
        array_sum(array_column($matched, 'Similarity'))
        / count($matched),
        2
    );

echo PHP_EOL;
echo "========== PHP SIMILARITY REPORT ==========" . PHP_EOL;
echo "Original PHP files : " . count($originalFiles) . PHP_EOL;
echo "Project PHP files  : " . count($projectFiles) . PHP_EOL;
echo "Token-identical    : " . count($identical) . PHP_EOL;
echo "Modified           : " . count($modified) . PHP_EOL;
echo "Missing            : " . count($missing) . PHP_EOL;
echo "Extra              : " . count($extraFiles) . PHP_EOL;
echo "Average similarity : {$average}%" . PHP_EOL;
echo "===========================================" . PHP_EOL;

usort(
    $results,
    fn ($a, $b) => $b['Similarity'] <=> $a['Similarity']
);

echo PHP_EOL . "TOP 20 SIMILAR FILES:" . PHP_EOL;

foreach (array_slice($results, 0, 20) as $row) {
    printf(
        "%6.2f%% | %-16s | %s" . PHP_EOL,
        $row['Similarity'],
        $row['Status'],
        $row['File']
    );
}

$handle = fopen($reportPath, 'w');

if ($handle === false) {
    throw new RuntimeException("Cannot create CSV report.");
}

fputcsv($handle, [
    'File',
    'Similarity',
    'Status',
    'OriginalTokens',
    'ProjectTokens',
]);

foreach (array_merge($results, $extraFiles) as $row) {
    fputcsv($handle, $row);
}

fclose($handle);

echo PHP_EOL;
echo "CSV report saved to: {$reportPath}" . PHP_EOL;
