<?php

namespace App\Services;

use App\Contracts\SugarMarketPriceInterface;
use App\Models\SugarMarketPrice;
use DateTimeImmutable;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class SugarMarketPriceService extends Common
{
    private const SOURCE_URL = 'https://mscamyanmar.org/sugar-prices';
    private const MAX_PAGES = 1000;
    private const EXPECTED_HEADER_STRUCTURE = [
        [
            ['text' => 'အမျိုးအမည်', 'rowspan' => 2, 'colspan' => 1],
            ['text' => 'ပျမ်းမျှဈေးနှုန်း နှိုင်းယှဥ်ချက်', 'rowspan' => 1, 'colspan' => 2],
            ['text' => 'ယူနစ်', 'rowspan' => 2, 'colspan' => 1],
            ['text' => 'ဈေးကွက်', 'rowspan' => 2, 'colspan' => 1],
            ['text' => 'နေ့စွဲ', 'rowspan' => 2, 'colspan' => 1],
            ['text' => 'တက်/ကျ/ငြိမ်', 'rowspan' => 2, 'colspan' => 1],
            ['text' => 'မှတ်ချက်', 'rowspan' => 2, 'colspan' => 1],
        ],
        [
            ['text' => 'ယခင်အပတ်', 'rowspan' => 1, 'colspan' => 1],
            ['text' => 'ယခုအပတ်', 'rowspan' => 1, 'colspan' => 1],
        ],
    ];
    private const EXPECTED_DATA_COLUMNS = [
        'အမျိုးအမည်',
        'ယခင်အပတ်',
        'ယခုအပတ်',
        'ယူနစ်',
        'ဈေးကွက်',
        'နေ့စွဲ',
        'တက်/ကျ/ငြိမ်',
        'မှတ်ချက်',
    ];

    private readonly SugarMarketPriceInterface $sugarMarketPriceRepository;

    public function __construct(SugarMarketPriceInterface $repository)
    {
        $this->sugarMarketPriceRepository = $repository;
        parent::__construct($repository);
    }

    /**
     * @return array{
     *     pages_fetched: int,
     *     source_rows_fetched: int,
     *     records_processed: int,
     *     database_affected_rows_reported: int
     * }
     */
    public function synchronize(): array
    {
        [$sourceRows, $pagesFetched] = $this->fetchAllPages();

        if ($sourceRows === []) {
            throw new RuntimeException('MSCA returned no sugar market price rows.');
        }

        $fetchedAt = now()->toDateTimeString();
        $records = array_map(
            fn (array $sourceRow): array => $this->toDatabaseRecord($sourceRow, $fetchedAt),
            $sourceRows
        );
        $records = $this->deduplicateAndValidateConflicts($records);

        $databaseAffectedRows = DB::transaction(
            fn (): int => $this->sugarMarketPriceRepository->upsertValidatedBatch($records),
            3
        );

        $this->forgetCache(SugarMarketPrice::class);

        return [
            'pages_fetched' => $pagesFetched,
            'source_rows_fetched' => count($sourceRows),
            'records_processed' => count($records),
            'database_affected_rows_reported' => $databaseAffectedRows,
        ];
    }

    public function getLatestPrices(): Collection
    {
        return $this->sugarMarketPriceRepository->getLatestPrices();
    }

    public function getHistory(
        ?string $fromDate = null,
        ?string $toDate = null,
        ?string $productName = null,
        ?string $marketLabel = null,
        int $perPage = 20,
        ?string $month = null
    ): LengthAwarePaginator {
        if ($perPage < 1 || $perPage > 100) {
            throw new InvalidArgumentException('The page size must be between 1 and 100.');
        }

        $fromDate = $this->validateHistoryDate($fromDate, 'fromDate');
        $toDate = $this->validateHistoryDate($toDate, 'toDate');
        $month = $this->validateHistoryMonth($month);

        if ($month !== null) {
            if ($fromDate !== null || $toDate !== null) {
                throw new InvalidArgumentException('A month filter cannot be combined with a date range.');
            }

            $monthStart = DateTimeImmutable::createFromFormat('!Y-m', $month);

            if ($monthStart === false) {
                throw new InvalidArgumentException('The month value must use YYYY-MM format.');
            }

            $fromDate = $monthStart->format('Y-m-d');
            $toDate = $monthStart->modify('last day of this month')->format('Y-m-d');
        }

        if ($fromDate !== null && $toDate !== null && $fromDate > $toDate) {
            throw new InvalidArgumentException('The history start date must not be after its end date.');
        }

        return $this->sugarMarketPriceRepository->getHistory(
            $fromDate,
            $toDate,
            $this->normalizeOptionalFilter($productName),
            $this->normalizeOptionalFilter($marketLabel),
            $perPage
        );
    }

    /**
     * @return array{0: list<array<string, string>>, 1: int}
     */
    private function fetchAllPages(): array
    {
        $url = $this->validateSourceUrl(self::SOURCE_URL, false);
        $visitedUrls = [];
        $sourceRows = [];

        while ($url !== null) {
            if (isset($visitedUrls[$url])) {
                throw new RuntimeException("MSCA pagination loop detected at {$url}.");
            }

            if (count($visitedUrls) >= self::MAX_PAGES) {
                throw new RuntimeException('MSCA pagination exceeded the safety limit.');
            }

            $visitedUrls[$url] = true;

            $response = Http::timeout(30)
                ->withoutRedirecting()
                ->accept('text/html')
                ->get($url);

            $status = $response->status();

            if ($status >= 300 && $status < 400) {
                throw new RuntimeException(
                    "MSCA returned an unexpected redirect (HTTP {$status}) for {$url}."
                );
            }

            $response->throw();

            if ($status !== 200) {
                throw new RuntimeException(
                    "MSCA returned unexpected HTTP status {$status} for {$url}."
                );
            }

            [$pageRows, $nextUrl] = $this->parsePage($response->body(), $url);

            foreach ($pageRows as $pageRow) {
                $pageRow['source_url'] = $url;
                $sourceRows[] = $pageRow;
            }

            $url = $nextUrl;
        }

        return [$sourceRows, count($visitedUrls)];
    }

    /**
     * @return array{0: list<array<string, string>>, 1: ?string}
     */
    private function parsePage(string $html, string $pageUrl): array
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $previousLibxmlErrorState = libxml_use_internal_errors(true);

        try {
            $loaded = $document->loadHTML($html, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlErrorState);
        }

        if (! $loaded) {
            throw new RuntimeException("Unable to parse the MSCA page at {$pageUrl}.");
        }

        $xpath = new DOMXPath($document);
        $tables = $xpath->query(
            "//table[contains(concat(' ', normalize-space(@class), ' '), ' table-bordered ')]"
        );

        if ($tables === false || $tables->length !== 1) {
            throw new RuntimeException(
                "Expected one sugar price table on {$pageUrl}; found "
                . ($tables === false ? 'an invalid XPath result' : $tables->length)
                . '.'
            );
        }

        $table = $tables->item(0);

        if (! $table instanceof DOMElement) {
            throw new RuntimeException("The sugar price table is invalid on {$pageUrl}.");
        }

        $this->validateTableHeaders($xpath, $table, $pageUrl);

        $rows = $xpath->query('./tbody/tr', $table);

        if ($rows === false || $rows->length === 0) {
            throw new RuntimeException("The sugar price table has no data rows on {$pageUrl}.");
        }

        $pageRows = [];

        foreach ($rows as $row) {
            $cells = $xpath->query('./td', $row);

            if ($cells === false || $cells->length !== 8) {
                throw new RuntimeException(
                    "Expected eight cells per price row on {$pageUrl}."
                );
            }

            $values = [];

            foreach ($cells as $cell) {
                $values[] = $this->readCellText($cell->textContent);
            }

            $pageRows[] = [
                'product_name' => $values[0],
                'previous_week_price' => $values[1],
                'current_week_price' => $values[2],
                'unit_label' => $values[3],
                'market_label' => $values[4],
                'report_date' => $values[5],
                'trend_label' => $values[6],
                'remark' => $values[7],
            ];
        }

        return [$pageRows, $this->findNextPageUrl($xpath, $pageUrl)];
    }

    private function validateTableHeaders(
        DOMXPath $xpath,
        DOMElement $table,
        string $pageUrl
    ): void {
        $headerSections = $xpath->query('./thead', $table);

        if ($headerSections === false || $headerSections->length !== 1) {
            throw new RuntimeException("Expected one table header section on {$pageUrl}.");
        }

        $headerRows = $xpath->query('./tr', $headerSections->item(0));

        if (
            $headerRows === false
            || $headerRows->length !== count(self::EXPECTED_HEADER_STRUCTURE)
        ) {
            throw new RuntimeException(
                "The MSCA table header row structure changed on {$pageUrl}."
            );
        }

        $headerGrid = [];

        foreach (self::EXPECTED_HEADER_STRUCTURE as $rowIndex => $expectedCells) {
            $headerRow = $headerRows->item($rowIndex);
            $cells = $xpath->query('./th|./td', $headerRow);

            if ($cells === false || $cells->length !== count($expectedCells)) {
                throw new RuntimeException(
                    "The MSCA table header columns changed on {$pageUrl}."
                );
            }

            $columnIndex = 0;

            foreach ($expectedCells as $cellIndex => $expectedCell) {
                $cell = $cells->item($cellIndex);

                if (! $cell instanceof DOMElement || strtolower($cell->tagName) !== 'th') {
                    throw new RuntimeException(
                        "The MSCA table header contains an unexpected cell on {$pageUrl}."
                    );
                }

                $text = $this->readCellText($cell->textContent);
                $rowspan = $this->readHeaderSpan($cell, 'rowspan', $pageUrl);
                $colspan = $this->readHeaderSpan($cell, 'colspan', $pageUrl);

                if (
                    $text !== $expectedCell['text']
                    || $rowspan !== $expectedCell['rowspan']
                    || $colspan !== $expectedCell['colspan']
                ) {
                    throw new RuntimeException(
                        "The MSCA table header labels or spans changed on {$pageUrl}."
                    );
                }

                while (isset($headerGrid[$rowIndex][$columnIndex])) {
                    $columnIndex++;
                }

                for ($rowOffset = 0; $rowOffset < $rowspan; $rowOffset++) {
                    $gridRow = $rowIndex + $rowOffset;

                    if ($gridRow >= count(self::EXPECTED_HEADER_STRUCTURE)) {
                        throw new RuntimeException(
                            "The MSCA table header spans beyond its rows on {$pageUrl}."
                        );
                    }

                    for ($columnOffset = 0; $columnOffset < $colspan; $columnOffset++) {
                        $gridColumn = $columnIndex + $columnOffset;

                        if (isset($headerGrid[$gridRow][$gridColumn])) {
                            throw new RuntimeException(
                                "The MSCA table header cells overlap on {$pageUrl}."
                            );
                        }

                        $headerGrid[$gridRow][$gridColumn] = $text;
                    }
                }

                $columnIndex += $colspan;
            }
        }

        $lastHeaderRow = count(self::EXPECTED_HEADER_STRUCTURE) - 1;
        ksort($headerGrid[$lastHeaderRow]);

        if (
            count($headerGrid[$lastHeaderRow]) !== count(self::EXPECTED_DATA_COLUMNS)
            || array_values($headerGrid[$lastHeaderRow]) !== self::EXPECTED_DATA_COLUMNS
        ) {
            throw new RuntimeException(
                "The MSCA table data columns are not in the expected order on {$pageUrl}."
            );
        }
    }

    private function readHeaderSpan(
        DOMElement $cell,
        string $attribute,
        string $pageUrl
    ): int {
        $value = $cell->getAttribute($attribute);

        if ($value === '') {
            return 1;
        }

        if (preg_match('/^[1-9]\d*$/D', $value) !== 1) {
            throw new RuntimeException(
                "The MSCA table has an invalid {$attribute} value on {$pageUrl}."
            );
        }

        return (int) $value;
    }

    private function findNextPageUrl(DOMXPath $xpath, string $currentUrl): ?string
    {
        $links = $xpath->query(
            "//ul[contains(concat(' ', normalize-space(@class), ' '), ' pagination ')]"
            . "//a[contains(concat(' ', normalize-space(@rel), ' '), ' next ')]"
        );

        if ($links === false) {
            throw new RuntimeException("Unable to inspect pagination links on {$currentUrl}.");
        }

        $nextUrls = [];

        foreach ($links as $link) {
            if (! $link instanceof DOMElement) {
                throw new RuntimeException("Invalid pagination link on {$currentUrl}.");
            }

            $href = trim($link->getAttribute('href'));

            if ($href === '') {
                throw new RuntimeException("An MSCA next-page link has no URL on {$currentUrl}.");
            }

            $nextUrl = $this->resolveAndValidateNextUrl($href);
            $nextUrls[$nextUrl] = true;
        }

        if (count($nextUrls) > 1) {
            throw new RuntimeException(
                "MSCA returned conflicting next-page URLs on {$currentUrl}."
            );
        }

        return $nextUrls === [] ? null : array_key_first($nextUrls);
    }

    private function resolveAndValidateNextUrl(string $href): string
    {
        $href = html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if (str_starts_with($href, '//')) {
            $candidate = 'https:' . $href;
        } elseif (preg_match('/^[a-z][a-z0-9+.-]*:/i', $href) === 1) {
            $candidate = $href;
        } else {
            $parts = parse_url($href);

            if (
                $parts === false
                || isset($parts['fragment'])
                || ! in_array($parts['path'] ?? '', ['', 'sugar-prices', '/sugar-prices'], true)
            ) {
                throw new RuntimeException('MSCA returned an unsupported pagination URL.');
            }

            $query = isset($parts['query']) ? '?' . $parts['query'] : '';
            $candidate = self::SOURCE_URL . $query;
        }

        return $this->validateSourceUrl($candidate, true);
    }

    private function validateSourceUrl(string $url, bool $pagination): string
    {
        $parts = parse_url($url);

        if (
            $parts === false
            || strtolower($parts['scheme'] ?? '') !== 'https'
            || strtolower($parts['host'] ?? '') !== 'mscamyanmar.org'
            || ($parts['path'] ?? '') !== '/sugar-prices'
            || (isset($parts['port']) && $parts['port'] !== 443)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['fragment'])
        ) {
            throw new RuntimeException('Rejected an MSCA URL outside the allowed host and path.');
        }

        $query = [];
        parse_str($parts['query'] ?? '', $query);

        foreach (array_keys($query) as $parameter) {
            if (! in_array($parameter, ['page', 'month'], true)) {
                throw new RuntimeException('Rejected an unsupported MSCA pagination parameter.');
            }
        }

        if ($pagination) {
            $page = $query['page'] ?? null;

            if (! is_string($page) || ! ctype_digit($page) || (int) $page < 1) {
                throw new RuntimeException('Rejected an invalid MSCA page number.');
            }
        }

        if (isset($query['month'])) {
            if (
                ! is_string($query['month'])
                || preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $query['month']) !== 1
            ) {
                throw new RuntimeException('Rejected an invalid MSCA month filter.');
            }
        }

        return $url;
    }

    /**
     * @param array<string, string> $sourceRow
     * @return array<string, string|null>
     */
    private function toDatabaseRecord(array $sourceRow, string $fetchedAt): array
    {
        $productName = $sourceRow['product_name'];
        $marketLabel = $sourceRow['market_label'];
        $unitLabel = $sourceRow['unit_label'];
        $remark = $sourceRow['remark'] === '' ? null : $sourceRow['remark'];
        $reportDate = $this->parseReportDate($sourceRow['report_date']);

        $normalizedIdentity = [
            'report_date' => $reportDate,
            'product_name' => $this->normalizeIdentityLabel($productName),
            'market_label' => $this->normalizeIdentityLabel($marketLabel),
            'unit_label' => $this->normalizeIdentityLabel($unitLabel),
            'remark' => $this->normalizeIdentityLabel($remark),
        ];

        foreach (['product_name', 'market_label', 'unit_label'] as $requiredField) {
            if ($normalizedIdentity[$requiredField] === '') {
                throw new RuntimeException("MSCA row is missing {$requiredField}.");
            }
        }

        $canonicalIdentity = json_encode(
            $normalizedIdentity,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );

        return [
            'report_date' => $reportDate,
            'product_name' => $productName,
            'previous_week_price' => $this->parsePrice($sourceRow['previous_week_price']),
            'current_week_price' => $this->parsePrice($sourceRow['current_week_price']),
            'unit_label' => $unitLabel,
            'market_label' => $marketLabel,
            'trend_label' => $sourceRow['trend_label'] === '' ? null : $sourceRow['trend_label'],
            'remark' => $remark,
            'source_identity_hash' => hash('sha256', $canonicalIdentity),
            'source_url' => $sourceRow['source_url'],
            'fetched_at' => $fetchedAt,
            'created_at' => $fetchedAt,
            'updated_at' => $fetchedAt,
        ];
    }

    /**
     * @param list<array<string, string|null>> $records
     * @return list<array<string, string|null>>
     */
    private function deduplicateAndValidateConflicts(array $records): array
    {
        $uniqueRecords = [];

        foreach ($records as $record) {
            $identity = $record['source_identity_hash'];

            if (! isset($uniqueRecords[$identity])) {
                $uniqueRecords[$identity] = $record;
                continue;
            }

            $existing = $uniqueRecords[$identity];

            if (
                $existing['previous_week_price'] !== $record['previous_week_price']
                || $existing['current_week_price'] !== $record['current_week_price']
                || $this->normalizeIdentityLabel($existing['trend_label'])
                    !== $this->normalizeIdentityLabel($record['trend_label'])
            ) {
                throw new RuntimeException(
                    "Conflicting MSCA rows share identity {$identity}; synchronization was aborted."
                );
            }
        }

        return array_values($uniqueRecords);
    }

    private function parseReportDate(string $value): string
    {
        $date = DateTimeImmutable::createFromFormat('!d-m-Y', $value);
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('d-m-Y') !== $value
        ) {
            throw new RuntimeException("Invalid MSCA report date: {$value}.");
        }

        return $date->format('Y-m-d');
    }

    private function parsePrice(string $value): string
    {
        $normalized = trim($value);

        if (
            preg_match(
                '/^(?<integer>\d+|\d{1,3}(?:,\d{3})+)(?:\.(?<fraction>\d{1,2}))?$/D',
                $normalized,
                $matches
            ) !== 1
        ) {
            throw new RuntimeException("Invalid MSCA price value: {$value}.");
        }

        $integerPart = str_replace(',', '', $matches['integer']);
        $integerPart = ltrim($integerPart, '0');
        $integerPart = $integerPart === '' ? '0' : $integerPart;

        if (strlen($integerPart) > 12) {
            throw new RuntimeException('MSCA price exceeds the supported decimal precision.');
        }

        return $integerPart . '.' . str_pad($matches['fraction'] ?? '', 2, '0');
    }

    private function readCellText(string $value): string
    {
        $normalized = preg_replace('/[\p{Z}\s]+/u', ' ', $value);

        if ($normalized === null) {
            throw new RuntimeException('Unable to normalize text from an MSCA table cell.');
        }

        return trim($normalized);
    }

    private function normalizeIdentityLabel(?string $value): string
    {
        if (! class_exists(\Normalizer::class)) {
            throw new RuntimeException('The PHP intl extension is required for identity normalization.');
        }

        $normalized = \Normalizer::normalize($value ?? '', \Normalizer::FORM_C);

        if (! is_string($normalized)) {
            throw new RuntimeException('Unable to normalize an MSCA identity field.');
        }

        $normalized = str_replace(["\u{200B}", "\u{FEFF}"], '', $normalized);
        $normalized = preg_replace('/[\p{Z}\s]+/u', ' ', $normalized);

        if ($normalized === null) {
            throw new RuntimeException('Unable to normalize an MSCA identity field.');
        }

        return trim($normalized);
    }

    private function validateHistoryDate(?string $value, string $field): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $value = trim($value);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value
        ) {
            throw new InvalidArgumentException("The {$field} value must use YYYY-MM-DD format.");
        }

        return $value;
    }

    private function validateHistoryMonth(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        if (preg_match('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/D', $value) !== 1) {
            throw new InvalidArgumentException('The month value must use YYYY-MM format.');
        }

        return $value;
    }

    private function normalizeOptionalFilter(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
