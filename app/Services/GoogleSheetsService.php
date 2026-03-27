<?php

namespace App\Services;

use Google\Client;
use Google\Service\Sheets;
use Google\Service\Drive;
use Illuminate\Support\Facades\Log;

class GoogleSheetsService
{
    protected $client;
    protected $service;

    public function __construct(array $credentials, bool $readOnly = true)
    {
        $this->client = new Client();
        $this->client->setAuthConfig($credentials);

        if ($readOnly) {
            $scope = Sheets::SPREADSHEETS_READONLY;
        } else {
            $scope = Sheets::SPREADSHEETS;
        }

        $this->client->addScope($scope);
        $this->client->setScopes([$scope]);

        $this->service = new Sheets($this->client);
    }

    public function search(
        string $spreadsheetId,
        string $sheetName,
        string $searchQuery,
        string $searchColumn = 'A'
    ): array {
        try {
            $range = "{$sheetName}!A:Z";
            $response = $this->service->spreadsheets_values->get($spreadsheetId, $range);
            $values = $response->getValues();

            if (empty($values)) {
                return [];
            }

            $headers = $values[0];
            $searchColIndex = $this->getColumnIndex($searchColumn);

            if ($searchColIndex === false) {
                throw new \Exception("Columna de búsqueda '{$searchColumn}' no encontrada");
            }

            $results = [];
            for ($i = 1; $i < count($values); $i++) {
                $row = $values[$i];

                if (isset($row[$searchColIndex])) {
                    $cellValue = strtolower($row[$searchColIndex]);
                    $searchTerm = strtolower($searchQuery);

                    if (strpos($cellValue, $searchTerm) !== false) {
                        $results[] = $this->combineRowWithHeaders($row, $headers);
                    }
                }
            }

            return $results;

        } catch (\Exception $e) {
            Log::error('Error searching in Google Sheets', [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function getRow(
        string $spreadsheetId,
        string $sheetName,
        int $rowNumber
    ): ?array {
        try {
            $range = "{$sheetName}!A{$rowNumber}:Z{$rowNumber}";
            $response = $this->service->spreadsheets_values->get($spreadsheetId, $range);
            $values = $response->getValues();

            if (empty($values) || empty($values[0])) {
                return null;
            }

            return $values[0];

        } catch (\Exception $e) {
            Log::error('Error getting row from Google Sheets', [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'row_number' => $rowNumber,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function testConnection(string $spreadsheetId): array
    {
        try {
            $spreadsheet = $this->service->spreadsheets->get($spreadsheetId);

            $sheets = [];
            foreach ($spreadsheet->getSheets() as $sheet) {
                $sheets[] = [
                    'name' => $sheet->getProperties()->title,
                    'row_count' => $sheet->getProperties()->gridProperties->rowCount,
                    'column_count' => $sheet->getProperties()->gridProperties->columnCount
                ];
            }

            return [
                'success' => true,
                'spreadsheet_name' => $spreadsheet->getProperties()->title,
                'sheets' => $sheets
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    public function getHeaders(
        string $spreadsheetId,
        string $sheetName
    ): array {
        try {
            $range = "{$sheetName}!1:1";
            $response = $this->service->spreadsheets_values->get($spreadsheetId, $range);
            $values = $response->getValues();

            return $values[0] ?? [];

        } catch (\Exception $e) {
            Log::error('Error getting headers from Google Sheets', [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    protected function combineRowWithHeaders(array $row, array $headers): array
    {
        $combined = [];
        foreach ($headers as $index => $header) {
            $combined[$header] = $row[$index] ?? null;
        }
        return $combined;
    }

    /**
     * Get all sheets in a spreadsheet
     */
    public function getSpreadsheetSheets(string $spreadsheetId): array
    {
        try {
            $response = $this->service->spreadsheets->get($spreadsheetId);
            $sheets = $response->getSheets();

            $result = [];
            foreach ($sheets as $sheet) {
                $properties = $sheet->getProperties();
                $result[] = [
                    'title' => $properties->getTitle(),
                    'index' => $properties->getIndex(),
                    'sheet_id' => $properties->getSheetId(),
                    'row_count' => $properties->getGridProperties()->getRowCount(),
                    'column_count' => $properties->getGridProperties()->getColumnCount(),
                ];
            }

            return $result;

        } catch (\Exception $e) {
            Log::error('Error getting sheets from spreadsheet', [
                'spreadsheet_id' => $spreadsheetId,
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Get column letters from column count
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

    protected function getColumnIndex(string $column): int
    {
        $column = strtoupper(trim($column));
        $index = 0;

        for ($i = 0; $i < strlen($column); $i++) {
            $index = $index * 26 + (ord($column[$i]) - ord('A'));
        }

        return $index;
    }

    /**
     * Test access to Google APIs with detailed diagnostics
     * This helps identify configuration issues like:
     * - Invalid credentials
     * - Google Drive API not activated
     * - Spreadsheet not shared
     */
    public function testAccess(?string $spreadsheetId = null): array
    {
        $results = [
            'checks' => [],
            'success' => true,
            'service_email' => null,
        ];

        // Check 1: Validate credentials format
        try {
            $credentials = $this->client->getAuthConfig();
            if (empty($credentials)) {
                $results['checks'][] = [
                    'name' => 'credentials_format',
                    'status' => 'error',
                    'message' => 'Las credenciales están vacías o no son válidas.',
                ];
                $results['success'] = false;
                return $results;
            }

            // Check for required fields
            if (!isset($credentials['client_email'])) {
                $results['checks'][] = [
                    'name' => 'client_email',
                    'status' => 'error',
                    'message' => 'El JSON de credenciales no contiene el campo "client_email".',
                ];
                $results['success'] = false;
            } else {
                $results['service_email'] = $credentials['client_email'];
                $results['checks'][] = [
                    'name' => 'credentials_format',
                    'status' => 'success',
                    'message' => '✅ JSON de credenciales válido.',
                    'details' => 'Email del Service Account: ' . $credentials['client_email'],
                ];
            }

            if (!isset($credentials['private_key'])) {
                $results['checks'][] = [
                    'name' => 'private_key',
                    'status' => 'error',
                    'message' => 'El JSON de credenciales no contiene el campo "private_key".',
                ];
                $results['success'] = false;
            }
        } catch (\Exception $e) {
            $results['checks'][] = [
                'name' => 'credentials_format',
                'status' => 'error',
                'message' => 'Error al leer las credenciales: ' . $e->getMessage(),
            ];
            $results['success'] = false;
            return $results;
        }

        // Check 2: Test Google Sheets API access
        try {
            // Try to access the Sheets API
            $about = $this->service->spreadsheets->get('1'); // Invalid ID, but tests if API works
        } catch (\Google\Service\Exception $e) {
            $error = json_decode($e->getMessage(), true);
            if (isset($error['error']['status']) && $error['error']['status'] === 'PERMISSION_DENIED') {
                // If we get "Requested entity not found" or similar, the API is working
                if (strpos($e->getMessage(), 'notFound') !== false || strpos($e->getMessage(), 'accessNotConfigured') === false) {
                    $results['checks'][] = [
                        'name' => 'sheets_api',
                        'status' => 'success',
                        'message' => '✅ Google Sheets API está activada y accesible.',
                    ];
                }
            } elseif (isset($error['error']['message']) && strpos($error['error']['message'], 'accessNotConfigured') !== false) {
                $results['checks'][] = [
                    'name' => 'sheets_api',
                    'status' => 'error',
                    'message' => '❌ Google Sheets API no está activada.',
                    'details' => 'Actívala en: https://console.cloud.google.com/apis/library/sheets.googleapis.com',
                ];
                $results['success'] = false;
            }
        } catch (\Exception $e) {
            // If it's a 404, the API is working (just the sheet doesn't exist)
            $results['checks'][] = [
                'name' => 'sheets_api',
                'status' => 'success',
                'message' => '✅ Google Sheets API está activada y accesible.',
            ];
        }

        // Check 3: Test Google Drive API access
        try {
            // Create Drive service
            $driveService = new Drive($this->client);

            // Try to list files (this will fail if Drive API is not enabled)
            try {
                $driveService->files->listFiles([
                    'pageSize' => 1,
                    'q' => 'name="test_nonexistent_file_12345"' // Query that won't return results
                ]);
                $results['checks'][] = [
                    'name' => 'drive_api',
                    'status' => 'success',
                    'message' => '✅ Google Drive API está activada.',
                ];
            } catch (\Google\Service\Exception $e) {
                $error = json_decode($e->getMessage(), true);
                if (isset($error['error']['message']) && strpos($error['error']['message'], 'accessNotConfigured') !== false) {
                    $results['checks'][] = [
                        'name' => 'drive_api',
                        'status' => 'error',
                        'message' => '❌ Google Drive API no está activada.',
                        'details' => 'IMPORTANTE: Debes activar Google Drive API en: https://console.cloud.google.com/apis/library/drive.googleapis.com',
                        'help_url' => 'https://console.cloud.google.com/apis/library/drive.googleapis.com',
                    ];
                    $results['success'] = false;
                } else {
                    // API is working, just got a different error
                    $results['checks'][] = [
                        'name' => 'drive_api',
                        'status' => 'success',
                        'message' => '✅ Google Drive API está activada.',
                    ];
                }
            }
        } catch (\Exception $e) {
            // If we get here, check if it's an activation issue
            if (strpos($e->getMessage(), 'accessNotConfigured') !== false || strpos($e->getMessage(), 'API not enabled') !== false) {
                $results['checks'][] = [
                    'name' => 'drive_api',
                    'status' => 'error',
                    'message' => '❌ Google Drive API no está activada.',
                    'details' => 'Actívala en: https://console.cloud.google.com/apis/library/drive.googleapis.com',
                    'help_url' => 'https://console.cloud.google.com/apis/library/drive.googleapis.com',
                ];
                $results['success'] = false;
            } else {
                $results['checks'][] = [
                    'name' => 'drive_api',
                    'status' => 'warning',
                    'message' => '⚠️ No se pudo verificar Google Drive API: ' . $e->getMessage(),
                ];
            }
        }

        // Check 4: If spreadsheet ID provided, test access to the specific spreadsheet
        if ($spreadsheetId) {
            try {
                $spreadsheet = $this->service->spreadsheets->get($spreadsheetId);
                $results['checks'][] = [
                    'name' => 'spreadsheet_access',
                    'status' => 'success',
                    'message' => '✅ Acceso al Google Sheet confirmado.',
                    'details' => 'Nombre: "' . $spreadsheet->getProperties()->title . '"',
                ];
                $results['spreadsheet_accessible'] = true;
            } catch (\Google\Service\Exception $e) {
                $error = json_decode($e->getMessage(), true);
                $errorMessage = $error['error']['message'] ?? $e->getMessage();

                if (strpos($errorMessage, 'notFound') !== false) {
                    $results['checks'][] = [
                        'name' => 'spreadsheet_access',
                        'status' => 'error',
                        'message' => '❌ Google Sheet no encontrado o no compartido.',
                        'details' => 'El Sheet debe estar compartido con: ' . $results['service_email'],
                    ];
                    $results['spreadsheet_accessible'] = false;
                    $results['success'] = false;
                } elseif (strpos($errorMessage, 'permission') !== false || strpos($errorMessage, 'PERMISSION_DENIED') !== false) {
                    $results['checks'][] = [
                        'name' => 'spreadsheet_access',
                        'status' => 'error',
                        'message' => '❌ Sin permiso para acceder al Google Sheet.',
                        'details' => 'Asegúrate de haber compartido el Sheet con: ' . $results['service_email'],
                    ];
                    $results['spreadsheet_accessible'] = false;
                    $results['success'] = false;
                } else {
                    $results['checks'][] = [
                        'name' => 'spreadsheet_access',
                        'status' => 'error',
                        'message' => '❌ Error al acceder al Google Sheet: ' . $errorMessage,
                    ];
                    $results['spreadsheet_accessible'] = false;
                    $results['success'] = false;
                }
            } catch (\Exception $e) {
                $results['checks'][] = [
                    'name' => 'spreadsheet_access',
                    'status' => 'error',
                    'message' => '❌ Error al acceder al Google Sheet: ' . $e->getMessage(),
                ];
                $results['spreadsheet_accessible'] = false;
                $results['success'] = false;
            }
        }

        return $results;
    }

    /**
     * Append a new row to the sheet
     *
     * @param string $spreadsheetId Spreadsheet ID
     * @param string $sheetName Sheet name
     * @param array $rowData Data to append (indexed array or associative array)
     * @return array With 'success' and 'updatedRange' or 'error'
     */
    public function appendRow(
        string $spreadsheetId,
        string $sheetName,
        array $rowData
    ): array {
        try {
            // Convert associative array to indexed if needed
            if (array_keys($rowData) !== range(0, count($rowData) - 1)) {
                // Get headers to map the values
                $headers = $this->getHeaders($spreadsheetId, $sheetName);
                $indexedRow = [];
                foreach ($headers as $header) {
                    $indexedRow[] = $rowData[$header] ?? '';
                }
                $rowData = $indexedRow;
            }

            $range = "{$sheetName}!A:Z";
            $valueRange = new \Google\Service\Sheets\ValueRange();
            $valueRange->setValues([[$rowData]]);

            $params = [
                'valueInputOption' => 'RAW',
                'insertDataOption' => 'INSERT_ROWS',
            ];

            $result = $this->service->spreadsheets_values->append(
                $spreadsheetId,
                $range,
                $valueRange,
                $params
            );

            $updates = $result->getUpdates();

            Log::info('Row appended to Google Sheets', [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'updated_rows' => $updates->getUpdatedRows() ?? 0,
            ]);

            return [
                'success' => true,
                'updated_range' => $result->getUpdates()->getUpdatedRange(),
                'updated_rows' => $updates->getUpdatedRows() ?? 0,
            ];

        } catch (\Exception $e) {
            Log::error('Error appending row to Google Sheets', [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Update an existing row by row number
     *
     * @param string $spreadsheetId Spreadsheet ID
     * @param string $sheetName Sheet name
     * @param int $rowNumber Row number (1-indexed, 1 = headers)
     * @param array $rowData Data to update
     * @return array With 'success' and 'updatedRange' or 'error'
     */
    public function updateRow(
        string $spreadsheetId,
        string $sheetName,
        int $rowNumber,
        array $rowData
    ): array {
        try {
            // Convert associative array to indexed if needed
            if (array_keys($rowData) !== range(0, count($rowData) - 1)) {
                // Get headers to map the values
                $headers = $this->getHeaders($spreadsheetId, $sheetName);
                $indexedRow = [];
                foreach ($headers as $header) {
                    $indexedRow[] = $rowData[$header] ?? '';
                }
                $rowData = $indexedRow;
            }

            $range = "{$sheetName}!A{$rowNumber}:{$this->numberToColumnLetter(count($rowData) - 1)}{$rowNumber}";

            $valueRange = new \Google\Service\Sheets\ValueRange();
            $valueRange->setValues([[$rowData]]);

            $params = [
                'valueInputOption' => 'RAW',
            ];

            $result = $this->service->spreadsheets_values->update(
                $spreadsheetId,
                $range,
                $valueRange,
                $params
            );

            Log::info('Row updated in Google Sheets', [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'row_number' => $rowNumber,
                'updated_range' => $result->getUpdatedRange(),
            ]);

            return [
                'success' => true,
                'updated_range' => $result->getUpdatedRange(),
                'updated_rows' => $result->getUpdatedRows() ?? 0,
            ];

        } catch (\Exception $e) {
            Log::error('Error updating row in Google Sheets', [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'row_number' => $rowNumber,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Update a specific cell
     *
     * @param string $spreadsheetId Spreadsheet ID
     * @param string $sheetName Sheet name
     * @param string $cellAddress Cell address (e.g., "A1", "C5")
     * @param mixed $value Value to set
     * @return array With 'success' and 'updatedRange' or 'error'
     */
    public function updateCell(
        string $spreadsheetId,
        string $sheetName,
        string $cellAddress,
        $value
    ): array {
        try {
            $range = "{$sheetName}!{$cellAddress}";

            $valueRange = new \Google\Service\Sheets\ValueRange();
            $valueRange->setValues([[$value]]);

            $params = [
                'valueInputOption' => 'RAW',
            ];

            $result = $this->service->spreadsheets_values->update(
                $spreadsheetId,
                $range,
                $valueRange,
                $params
            );

            return [
                'success' => true,
                'updated_range' => $result->getUpdatedRange(),
            ];

        } catch (\Exception $e) {
            Log::error('Error updating cell in Google Sheets', [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'cell_address' => $cellAddress,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Batch update multiple rows
     *
     * @param string $spreadsheetId Spreadsheet ID
     * @param string $sheetName Sheet name
     * @param array $rowsData Array of rows to update
     * @param int $startRow Starting row number (1-indexed)
     * @return array With 'success' and 'totalUpdatedRows' or 'error'
     */
    public function batchUpdateRows(
        string $spreadsheetId,
        string $sheetName,
        array $rowsData,
        int $startRow = 2
    ): array {
        try {
            $headers = $this->getHeaders($spreadsheetId, $sheetName);
            $colCount = count($headers);
            $endCol = $this->numberToColumnLetter($colCount - 1);
            $endRow = $startRow + count($rowsData) - 1;

            $range = "{$sheetName}!A{$startRow}:{$endCol}{$endRow}";

            $values = [];
            foreach ($rowsData as $rowData) {
                // Convert associative array to indexed if needed
                if (array_keys($rowData) !== range(0, count($rowData) - 1)) {
                    $indexedRow = [];
                    foreach ($headers as $header) {
                        $indexedRow[] = $rowData[$header] ?? '';
                    }
                    $values[] = $indexedRow;
                } else {
                    $values[] = $rowData;
                }
            }

            $valueRange = new \Google\Service\Sheets\ValueRange();
            $valueRange->setValues($values);

            $params = [
                'valueInputOption' => 'RAW',
            ];

            $result = $this->service->spreadsheets_values->update(
                $spreadsheetId,
                $range,
                $valueRange,
                $params
            );

            Log::info('Batch updated rows in Google Sheets', [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'rows_count' => count($rowsData),
                'updated_range' => $result->getUpdatedRange(),
            ]);

            return [
                'success' => true,
                'updated_range' => $result->getUpdatedRange(),
                'updated_rows' => $result->getUpdatedRows() ?? 0,
            ];

        } catch (\Exception $e) {
            Log::error('Error batch updating rows in Google Sheets', [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Find and update rows matching search criteria
     *
     * @param string $spreadsheetId Spreadsheet ID
     * @param string $sheetName Sheet name
     * @param string $searchColumn Column to search in
     * @param string $searchValue Value to search for
     * @param array $updateData Data to update in matching rows
     * @return array With 'success', 'matchedCount', and 'updatedRows' or 'error'
     */
    public function findAndUpdateRows(
        string $spreadsheetId,
        string $sheetName,
        string $searchColumn,
        string $searchValue,
        array $updateData
    ): array {
        try {
            // First find matching rows
            $results = $this->search($spreadsheetId, $sheetName, $searchValue, $searchColumn);

            if (empty($results)) {
                return [
                    'success' => true,
                    'matched_count' => 0,
                    'updated_rows' => 0,
                    'message' => 'No matching rows found',
                ];
            }

            // Get all data to find row numbers
            $range = "{$sheetName}!A:Z";
            $response = $this->service->spreadsheets_values->get($spreadsheetId, $range);
            $allValues = $response->getValues();

            $headers = $allValues[0];
            $searchColIndex = $this->getColumnIndex($searchColumn);
            $updatedCount = 0;

            // Prepare indexed update data
            $indexedUpdateData = [];
            foreach ($headers as $header) {
                $indexedUpdateData[$header] = $updateData[$header] ?? null;
            }

            // Update each matching row
            foreach ($allValues as $index => $row) {
                if ($index === 0) continue; // Skip headers

                $cellValue = strtolower($row[$searchColIndex] ?? '');
                $searchTerm = strtolower($searchValue);

                if (strpos($cellValue, $searchTerm) !== false) {
                    $rowNumber = $index + 1;
                    $mergedRow = [];
                    for ($i = 0; $i < count($headers); $i++) {
                        $header = $headers[$i];
                        $mergedRow[$i] = $indexedUpdateData[$header] ?? ($row[$i] ?? '');
                    }

                    $result = $this->updateRow($spreadsheetId, $sheetName, $rowNumber, $mergedRow);
                    if ($result['success']) {
                        $updatedCount++;
                    }
                }
            }

            Log::info('Find and updated rows in Google Sheets', [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'matched_count' => count($results),
                'updated_count' => $updatedCount,
            ]);

            return [
                'success' => true,
                'matched_count' => count($results),
                'updated_rows' => $updatedCount,
            ];

        } catch (\Exception $e) {
            Log::error('Error in findAndUpdateRows', [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get the total row count in a sheet
     *
     * @param string $spreadsheetId Spreadsheet ID
     * @param string $sheetName Sheet name
     * @return int Row count
     */
    public function getRowCount(string $spreadsheetId, string $sheetName): int
    {
        try {
            $spreadsheet = $this->service->spreadsheets->get($spreadsheetId);
            $sheets = $spreadsheet->getSheets();

            foreach ($sheets as $sheet) {
                if ($sheet->getProperties()->getTitle() === $sheetName) {
                    return $sheet->getProperties()->getGridProperties()->getRowCount();
                }
            }

            return 0;

        } catch (\Exception $e) {
            Log::error('Error getting row count', [
                'spreadsheet_id' => $spreadsheetId,
                'sheet_name' => $sheetName,
                'error' => $e->getMessage(),
            ]);
            return 0;
        }
    }
}
