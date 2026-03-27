# Google Sheets Integration - Documentation

This document explains how to integrate Google Sheets as a data source for AI Agent tools in WhatsJet SaaS.

## Overview

Google Sheets acts as an **alternative data source** that AI tools can use to fetch information. It's particularly useful for vendors who don't have their own API or database system but have their data organized in Google Sheets.

### When to Use Google Sheets

- You don't have a custom API
- You're managing data manually in spreadsheets
- You need a quick setup without complex integrations
- Your data changes frequently but is maintained in Google Sheets

## Architecture

```
AI Agent Tool → IndustryToolService → GoogleSheetsService → Google Sheets API
```

1. AI Agent receives a user message
2. Determines which tool to use
3. IndustryToolService executes the tool
4. GoogleSheetsService queries the spreadsheet
5. Results are returned to the AI Agent

---

## Step 1: Create a Service Account in Google Cloud Console

### 1.1. Create a Project

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Click "Select a project" → "New Project"
3. Name your project (e.g., "WhatsJet Google Sheets Integration")
4. Click "Create"

### 1.2. Enable Google Sheets API

1. In your new project, go to **APIs & Services** → **Library**
2. Search for "Google Sheets API"
3. Click on it and select **Enable**

### 1.3. Create a Service Account

1. Go to **APIs & Services** → **Credentials**
2. Click **Create Credentials** → **Service Account**
3. Fill in the details:
   - **Service account name**: `WhatsJet Integration`
   - **Service account description**: `Service account for WhatsJet Google Sheets integration`
   - **Service account ID**: Auto-generated
4. Click **Create and Continue** (you can skip permissions for now)
5. Click **Done**

### 1.4. Download Credentials JSON

1. In the Credentials page, click the service account you just created
2. Go to the **Keys** tab
3. Click **Add Key** → **Create new key**
4. Select **JSON** key type
5. Click **Create**
6. The JSON file will download automatically. Keep this file secure!

**⚠️ Important: Never commit this JSON file to version control.**

---

## Step 2: Share Your Google Sheet

### 2.1. Get the Service Account Email

Open your downloaded JSON file and find the `client_email` field:
```json
{
  "type": "service_account",
  "project_id": "your-project-id",
  "private_key_id": "...",
  "private_key": "...",
  "client_email": "whatsjet-integration@your-project.iam.gserviceaccount.com",  ← THIS EMAIL
  "client_id": "...",
  ...
}
```

### 2.2. Share the Sheet

1. Open your Google Sheet
2. Click **Share** (top right)
3. Paste the service account email: `whatsjet-integration@your-project.iam.gserviceaccount.com`
4. Give permission: **Editor** (recommended) or **Viewer**
5. Click **Send**

### 2.3. Get the Spreadsheet ID

Your spreadsheet URL looks like:
```
https://docs.google.com/spreadsheets/d/1BxiMVs0XRA5nFMdKvBdB_1234567890abcdef/edit
                                                        └──────────────────────────────┘
                                                        This is your Spreadsheet ID
```

Copy the ID: `1BxiMVs0XRA5nFMdKvBdB_1234567890abcdef`

---

## Step 3: Prepare Your Sheet Data

### Example Structure for a Pharmacy

| A              | B           | C      | D           | E          |
|----------------|-------------|--------|-------------|------------|
| **Nombre**     | **Presentación** | **Precio** | **Stock**  | **Laboratorio** |
| Ibuprofeno     | 600mg 30    | 3500   | 50          | Bayer      |
| Paracetamol    | 500mg 20    | 1200   | 100         | Genérico   |
| Amoxicilina    | 500mg 21    | 4500   | 25          | Roemmers   |

**Requirements:**
- First row should contain headers
- Each column should have consistent data types
- No empty rows in the middle of data

---

## Step 4: Configure the Tool in WhatsJet

### 4.1. Create a Tool

Go to the AI Agent configuration and add a new tool with:
- **Tool Type**: `google_sheets`
- **Name**: `buscar_producto_farmacia` (or any descriptive name)
- **Display Name**: Buscar Producto
- **Description**: Busca productos por nombre, marca o principio activo

### 4.2. Configure Google Sheets

In the tool configuration, set:

```php
[
    'spreadsheet_id' => '1BxiMVs0XRA5nFMdKvBdB_1234567890abcdef',
    'sheet_name' => 'Hoja 1',
    'search_column' => 'A',
    'credentials' => '{
        "type": "service_account",
        "project_id": "your-project-id",
        "private_key_id": "...",
        "private_key": "-----BEGIN PRIVATE KEY-----\n...",
        "client_email": "whatsjet-integration@your-project.iam.gserviceaccount.com",
        "client_id": "...",
        "auth_uri": "https://accounts.google.com/o/oauth2/auth",
        "token_uri": "https://oauth2.googleapis.com/token",
        "auth_provider_x509_cert_url": "https://www.googleapis.com/oauth2/v1/certs",
        "client_x509_cert_url": "https://www.googleapis.com/robot/v1/metadata/x509/..."
    }',
    'data_mapping' => [
        'name' => 'Nombre',
        'presentation' => 'Presentación',
        'price' => 'Precio',
        'stock' => 'Stock',
        'laboratory' => 'Laboratorio'
    ]
]
```

### 4.3. Parameters Schema

Define the expected parameters:

```php
[
    'type' => 'object',
    'properties' => [
        'query' => [
            'type' => 'string',
            'description' => 'Nombre del producto a buscar',
        ],
    ],
    'required' => ['query'],
]
```

---

## Usage Example

### User asks:
```
"¿Tenés ibuprofeno?"
```

### AI Agent calls the tool:
```php
IndustryToolService::executeTool(
    'buscar_producto_farmacia',
    ['query' => 'ibuprofeno'],
    $vendorId
);
```

### GoogleSheetsService queries the sheet:
```
SELECT * WHERE "Nombre" LIKE '%ibuprofeno%'
```

### Result returned:
```json
{
    "success": true,
    "data": [
        {
            "name": "Ibuprofeno",
            "presentation": "600mg 30",
            "price": 3500,
            "stock": 50,
            "laboratory": "Bayer"
        }
    ],
    "count": 1,
    "source": "google_sheets"
}
```

### AI Agent responds:
```
"Sí, tenemos Ibuprofeno 600mg de 30 comprimidos de Bayer. 
Precio: $3.500. Stock disponible: 50 unidades. 
¿Necesitás algo más?"
```

---

## GoogleSheetsService API Reference

### Constructor

```php
$sheetsService = new GoogleSheetsService(array $credentials);
```

**Parameters:**
- `$credentials`: Array containing the service account credentials (from JSON file)

### search()

```php
$results = $sheetsService->search(
    string $spreadsheetId,
    string $sheetName,
    string $searchQuery,
    string $searchColumn = 'A'
): array;
```

**Parameters:**
- `$spreadsheetId`: The spreadsheet ID from the URL
- `$sheetName`: Name of the sheet/tab
- `$searchQuery`: Text to search for (partial match, case-insensitive)
- `$searchColumn`: Column letter to search in (default: 'A')

**Returns:** Array of rows, where each row is an associative array with column names as keys

### getRow()

```php
$row = $sheetsService->getRow(
    string $spreadsheetId,
    string $sheetName,
    int $rowNumber
): ?array;
```

**Parameters:**
- `$spreadsheetId`: The spreadsheet ID
- `$sheetName`: Name of the sheet/tab
- `$rowNumber`: Row number to retrieve

**Returns:** Array of cell values or null if not found

### testConnection()

```php
$result = $sheetsService->testConnection(string $spreadsheetId): array;
```

**Parameters:**
- `$spreadsheetId`: The spreadsheet ID

**Returns:** Array with success status and spreadsheet metadata

### getHeaders()

```php
$headers = $sheetsService->getHeaders(
    string $spreadsheetId,
    string $sheetName
): array;
```

**Parameters:**
- `$spreadsheetId`: The spreadsheet ID
- `$sheetName`: Name of the sheet/tab

**Returns:** Array of header values (first row)

---

## Troubleshooting

### Error: "The caller does not have permission"

**Cause:** The service account email doesn't have access to the spreadsheet.

**Solution:**
1. Open the spreadsheet
2. Click **Share**
3. Add the service account email
4. Give at least **Viewer** permission

### Error: "File not found"

**Cause:** Invalid spreadsheet ID.

**Solution:**
1. Verify the ID is copied correctly from the URL
2. Ensure the spreadsheet still exists
3. Check that you're using the correct Google account

### Error: "Requested entity not found"

**Cause:** The sheet name doesn't exist.

**Solution:**
1. Open the spreadsheet
2. Check the exact name of the tab at the bottom
3. Use the exact name (case-sensitive)

### Error: "invalid_grant" or "Invalid Credentials"

**Cause:** The credentials JSON is malformed or expired.

**Solution:**
1. Re-download the credentials from Google Cloud Console
2. Ensure you're using the correct JSON file
3. Check that the `private_key` is not truncated

### Empty Results

**Cause:** No matches found or search column is incorrect.

**Solution:**
1. Verify the search column letter (A, B, C, etc.)
2. Check that data exists in that column
3. Try a broader search term

---

## Security Best Practices

1. **Never commit credentials to version control**
   - Add `*.json` to `.gitignore` if storing credentials locally
   - Use environment variables or encrypted storage for production

2. **Limit service account permissions**
   - Only grant access to specific spreadsheets
   - Use **Viewer** permission if you only need to read data

3. **Monitor API usage**
   - Google Sheets API has quotas (100 requests per 100 seconds)
   - Implement caching if hitting rate limits

4. **Rotate credentials regularly**
   - Generate new keys periodically
   - Revoke old keys from Google Cloud Console

---

## Rate Limiting & Quotas

Google Sheets API has the following default quotas:
- **Read requests**: 100 per 100 seconds per project
- **Write requests**: 100 per 100 seconds per project
- **Daily quota**: Varies by project

If you exceed quotas:
- Implement caching with `cache_ttl`
- Use pagination for large datasets
- Consider upgrading to a paid Google Cloud plan

---

## Example Code

### Basic Search

```php
use App\Services\GoogleSheetsService;

$credentials = json_decode(file_get_contents('credentials.json'), true);
$sheets = new GoogleSheetsService($credentials);

$results = $sheets->search(
    '1BxiMVs0XRA5nFMdKvBdB_1234567890abcdef',
    'Productos',
    'ibuprofeno',
    'A'
);

foreach ($results as $row) {
    echo $row['Nombre'] . ' - $' . $row['Precio'] . "\n";
}
```

### Testing Connection

```php
$testResult = $sheets->testConnection('1BxiMVs0XRA5nFMdKvBdB_1234567890abcdef');

if ($testResult['success']) {
    echo "Connected to: " . $testResult['spreadsheet_name'];
    print_r($testResult['sheets']);
} else {
    echo "Error: " . $testResult['error'];
}
```

### Getting Headers

```php
$headers = $sheets->getHeaders(
    '1BxiMVs0XRA5nFMdKvBdB_1234567890abcdef',
    'Productos'
);

print_r($headers);
// Output: ['Nombre', 'Presentación', 'Precio', 'Stock', 'Laboratorio']
```

---

## Related Files

- `app/Services/GoogleSheetsService.php` - Main service class
- `app/Services/IndustryToolService.php` - Tool execution handler
- `app/Models/AiAgentTool.php` - Tool model with google_sheets type
- `plan-google-sheets-integracion.md` - Technical design document

---

## Support

For issues or questions:
1. Check the troubleshooting section above
2. Review the [Google Sheets API Documentation](https://developers.google.com/sheets/api)
3. Check the Laravel logs: `storage/logs/laravel.log`
