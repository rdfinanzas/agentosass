<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\VendorExcelFile;

class ExcelProcessorService
{
    /**
     * Process an uploaded Excel file and extract data
     *
     * @param UploadedFile $file Uploaded Excel file
     * @param int $vendorId Vendor ID
     * @return array With structure: ['headers' => [], 'rows' => [], 'metadata' => []]
     * @throws \Exception
     */
    public function processExcelFile(UploadedFile $file, int $vendorId): array
    {
        $this->validateExcelFile($file);

        // Check if PhpSpreadsheet is available
        if (!class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            throw new \Exception(
                'PhpSpreadsheet no está instalado. Ejecuta: composer require phpoffice/phpspreadsheet'
            );
        }

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load(
                $file->getPathname(),
                \PhpOffice\PhpSpreadsheet\IOFactory::READ_WITH_EMPTY_VALUE
            );

            // Get the first worksheet
            $worksheet = $spreadsheet->getActiveSheet();

            // Convert to array
            $data = $worksheet->toArray();

            if (empty($data)) {
                throw new \Exception('El archivo Excel está vacío');
            }

            // First row contains headers
            $headers = array_shift($data);

            // Clean headers (remove spaces, special chars)
            $headers = $this->cleanHeaders($headers);

            // Process rows as associative arrays
            $rows = [];
            foreach ($data as $row) {
                if ($this->isRowEmpty($row)) {
                    continue;
                }

                $rows[] = $this->mapRowToHeaders($row, $headers);
            }

            return [
                'headers' => $headers,
                'rows' => $rows,
                'metadata' => [
                    'sheet_name' => $worksheet->getTitle(),
                    'row_count' => count($rows),
                    'column_count' => count($headers),
                    'file_size' => $file->getSize(),
                    'original_filename' => $file->getClientOriginalName(),
                ],
            ];

        } catch (\PhpOffice\PhpSpreadsheet\Reader\Exception $e) {
            throw new \Exception('Error al leer el archivo Excel: ' . $e->getMessage());
        } catch (\Exception $e) {
            Log::error('Error processing Excel file', [
                'vendor_id' => $vendorId,
                'file' => $file->getClientOriginalName(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Save Excel data as JSON
     *
     * @param array $data Processed Excel data
     * @param int $vendorId Vendor ID
     * @param string $fileName Original filename
     * @return VendorExcelFile Created model
     */
    public function saveExcelData(array $data, int $vendorId, string $fileName): VendorExcelFile
    {
        // Create directory if not exists
        $directory = storage_path("app/vendor_data/{$vendorId}/excel");
        if (!file_exists($directory)) {
            mkdir($directory, 0755, true);
        }

        // Generate UID and filename
        $uid = \YesSecurity::generateUid();
        $jsonFileName = "{$uid}_data.json";
        $jsonPath = "vendor_data/{$vendorId}/excel/{$jsonFileName}";

        // Save data as JSON
        $jsonData = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        file_put_contents(storage_path("app/{$jsonPath}"), $jsonData);

        // Create database record
        return VendorExcelFile::create([
            'vendors__id' => $vendorId,
            'uid' => $uid,
            'file_name' => $fileName,
            'file_path' => $jsonPath,
            'file_size' => strlen($jsonData),
            'sheet_name' => $data['metadata']['sheet_name'] ?? 'Hoja 1',
            'row_count' => $data['metadata']['row_count'] ?? 0,
            'column_count' => $data['metadata']['column_count'] ?? 0,
            'headers' => $data['headers'],
            'data_mapping' => $this->generateDataMapping($data['headers']),
            'is_active' => true,
        ]);
    }

    /**
     * Search in Excel data
     *
     * @param string $excelUid Excel file UID
     * @param string $searchQuery Text to search
     * @param string $searchColumn Column to search in (index or name)
     * @param int $vendorId Vendor ID
     * @return array Found results
     * @throws \Exception
     */
    public function searchInExcel(string $excelUid, string $searchQuery, string $searchColumn, int $vendorId): array
    {
        $excelFile = VendorExcelFile::where('uid', $excelUid)
            ->where('vendors__id', $vendorId)
            ->active()
            ->firstOrFail();

        // Read data from JSON
        $data = $excelFile->data;
        $headers = $data['headers'] ?? [];
        $rows = $data['rows'] ?? [];

        // Determine column index
        $columnIndex = $this->getColumnIndex($searchColumn, $headers);

        if ($columnIndex === null) {
            throw new \Exception("Columna '{$searchColumn}' no encontrada");
        }

        // Search for matches (partial match, case-insensitive)
        $results = [];
        $searchLower = strtolower($searchQuery);

        foreach ($rows as $row) {
            $rowValues = array_values($row);

            if (isset($rowValues[$columnIndex])) {
                $cellValue = strtolower($rowValues[$columnIndex]);

                if (strpos($cellValue, $searchLower) !== false) {
                    $results[] = $row;
                }
            }
        }

        // Update last used
        $excelFile->markAsUsed();

        return $results;
    }

    /**
     * Update Excel file with new data
     *
     * @param string $excelUid Excel file UID
     * @param UploadedFile $newFile New Excel file
     * @param int $vendorId Vendor ID
     * @return VendorExcelFile Updated model
     */
    public function updateExcelFile(string $excelUid, UploadedFile $newFile, int $vendorId): VendorExcelFile
    {
        $excelFile = VendorExcelFile::where('uid', $excelUid)
            ->where('vendors__id', $vendorId)
            ->firstOrFail();

        // Process new file
        $data = $this->processExcelFile($newFile, $vendorId);

        // Update JSON
        $jsonPath = storage_path("app/{$excelFile->file_path}");
        $jsonData = json_encode($data, JSON_UNESCAPED_UNICODE);
        file_put_contents($jsonPath, $jsonData);

        // Update record
        $excelFile->update([
            'file_name' => $newFile->getClientOriginalName(),
            'file_size' => $newFile->getSize(),
            'sheet_name' => $data['metadata']['sheet_name'] ?? 'Hoja 1',
            'row_count' => $data['metadata']['row_count'] ?? 0,
            'column_count' => $data['metadata']['column_count'] ?? 0,
            'headers' => $data['headers'],
            'data_mapping' => $this->generateDataMapping($data['headers']),
        ]);

        return $excelFile->refresh();
    }

    /**
     * Delete Excel file
     */
    public function deleteExcelFile(string $excelUid, int $vendorId): void
    {
        $excelFile = VendorExcelFile::where('uid', $excelUid)
            ->where('vendors__id', $vendorId)
            ->firstOrFail();

        // Delete JSON file
        $jsonPath = storage_path("app/{$excelFile->file_path}");
        if (file_exists($jsonPath)) {
            unlink($jsonPath);
        }

        // Soft delete database record
        $excelFile->delete();
    }

    /**
     * Validate Excel file
     */
    protected function validateExcelFile(UploadedFile $file): void
    {
        $allowedExtensions = ['xlsx', 'xls'];
        $extension = strtolower($file->getClientOriginalExtension());

        if (!in_array($extension, $allowedExtensions)) {
            throw new \Exception(
                "Formato no válido. Se permite: " . implode(', ', $allowedExtensions)
            );
        }

        $maxSize = 10 * 1024 * 1024; // 10 MB
        if ($file->getSize() > $maxSize) {
            throw new \Exception('El archivo es demasiado grande. Máximo 10 MB.');
        }

        $maxRows = 10000;
        if ($file->getSize() > 0) {
            // Rough estimation: 100 bytes per row average
            $estimatedRows = $file->getSize() / 100;
            if ($estimatedRows > $maxRows) {
                throw new \Exception("El archivo tiene demasiadas filas. Máximo {$maxRows} filas.");
            }
        }
    }

    /**
     * Clean header names
     */
    protected function cleanHeaders(array $headers): array
    {
        return array_map(function ($header) {
            return trim(preg_replace('/[^a-zA-Z0-9_\s]/', '', $header));
        }, $headers);
    }

    /**
     * Check if row is empty
     */
    protected function isRowEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if (!empty($value) && trim($value) !== '') {
                return false;
            }
        }
        return true;
    }

    /**
     * Map row values to headers
     */
    protected function mapRowToHeaders(array $row, array $headers): array
    {
        $mapped = [];
        foreach ($headers as $index => $header) {
            $mapped[$header] = $row[$index] ?? null;
        }
        return $mapped;
    }

    /**
     * Generate data mapping from headers
     */
    protected function generateDataMapping(array $headers): array
    {
        $mapping = [];
        foreach ($headers as $index => $header) {
            // Map by header name and by column letter
            $columnLetter = $this->numberToColumnLetter($index);
            $mapping[$header] = [
                'letter' => $columnLetter,
                'index' => $index,
            ];
        }
        return $mapping;
    }

    /**
     * Convert column number to letter (0 = A, 1 = B, etc.)
     */
    protected function numberToColumnLetter(int $number): string
    {
        $letter = '';
        while ($number >= 0) {
            $letter = chr($number % 26 + ord('A')) . $letter;
            $number = intdiv($number, 26) - 1;
        }
        return $letter;
    }

    /**
     * Get column index from letter or header name
     */
    protected function getColumnIndex(string $column, array $headers): ?int
    {
        // If it's a letter (A, B, C...)
        if (preg_match('/^[A-Z]+$/', $column)) {
            $index = 0;
            for ($i = 0; $i < strlen($column); $i++) {
                $index = $index * 26 + (ord($column[$i]) - ord('A'));
            }
            return $index;
        }

        // If it's a header name, search for it
        foreach ($headers as $index => $header) {
            if (strcasecmp($header, $column) === 0) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Get column letters from count
     */
    public function getColumnLetters(int $count): array
    {
        $columns = [];
        for ($i = 0; $i < $count; $i++) {
            $columns[] = $this->numberToColumnLetter($i);
        }
        return $columns;
    }

    /**
     * Validate Excel structure before processing
     */
    public function validateExcelStructure(array $data): array
    {
        $warnings = [];
        $errors = [];

        $headers = $data['headers'] ?? [];
        $rows = $data['rows'] ?? [];

        // Check if has headers
        if (empty($headers)) {
            $errors[] = 'El archivo no tiene encabezados (fila 1 vacía)';
        }

        // Check if has data rows
        if (empty($rows)) {
            $warnings[] = 'El archivo no tiene filas de datos';
        }

        // Check for duplicate headers
        $headerCounts = array_count_values($headers);
        foreach ($headerCounts as $header => $count) {
            if ($count > 1) {
                $warnings[] = "El encabezado '{$header}' está duplicado ({$count} veces)";
            }
        }

        // Check row count
        $rowCount = count($rows);
        if ($rowCount > 10000) {
            $warnings[] = "El archivo tiene {$rowCount} filas. Puede ser lento de procesar.";
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }
}
