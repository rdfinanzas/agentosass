<?php

// Convert .po file to Laravel lang files (fixed version)
$poFile = __DIR__ . '/locale/es/LC_MESSAGES/messages.po';
$lines = file($poFile);

$translations = [];
$currentMsgid = null;
$currentMsgstr = null;

foreach ($lines as $line) {
    $line = trim($line);

    if (strpos($line, 'msgid ') === 0) {
        // Save previous translation
        if ($currentMsgid !== null && $currentMsgstr !== null && $currentMsgid !== '' && $currentMsgstr !== '') {
            // Clean key - remove trailing quotes
            $cleanKey = rtrim(rtrim($currentMsgid, '"'), '"');
            $translations[$cleanKey] = $currentMsgstr;
        }

        // Start new msgid
        $currentMsgid = substr($line, 7);
        $currentMsgstr = '';

        // Remove quotes
        if (strpos($currentMsgid, '"') === 0) {
            $currentMsgid = substr($currentMsgid, 1);
        }
        if (strrpos($currentMsgid, '"') === strlen($currentMsgid) - 1) {
            $currentMsgid = substr($currentMsgid, 0, -1);
        }
    } elseif (strpos($line, 'msgstr ') === 0) {
        $currentMsgstr = substr($line, 8);

        // Remove quotes
        if (strpos($currentMsgstr, '"') === 0) {
            $currentMsgstr = substr($currentMsgstr, 1);
        }
        if (strrpos($currentMsgstr, '"') === strlen($currentMsgstr) - 1) {
            $currentMsgstr = substr($currentMsgstr, 0, -1);
        }
    }
}

// Save last translation
if ($currentMsgid !== null && $currentMsgstr !== null && $currentMsgid !== '' && $currentMsgstr !== '') {
    $cleanKey = rtrim(rtrim($currentMsgid, '"'), '"');
    $translations[$cleanKey] = $currentMsgstr;
}

// Create lang directory if not exists
$langDir = __DIR__ . '/lang/es';
if (!is_dir($langDir)) {
    mkdir($langDir, 0755, true);
}

// Sort by key
ksort($translations);

// Create messages.php file
$content = "<?php\n\nreturn " . var_export($translations, true) . ";\n";
file_put_contents($langDir . '/messages.php', $content);

echo "Created: lang/es/messages.php with " . count($translations) . " translations\n";

// Test a few translations
echo "\nTest translations:\n";
$testKeys = ['Dashboard', 'Settings', 'Contacts', 'Campaigns', 'Logout'];
foreach ($testKeys as $key) {
    $found = isset($translations[$key]) ? $translations[$key] : 'NOT FOUND';
    echo "  [$key] => $found\n";
}
