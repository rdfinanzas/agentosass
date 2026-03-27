<?php

// Convert .po file to Laravel lang files
$poFile = __DIR__ . '/locale/es/LC_MESSAGES/messages.po';
$lines = file($poFile);

$translations = [];
$currentMsgid = null;
$currentMsgstr = null;
$inMsgid = false;
$inMsgstr = false;

foreach ($lines as $line) {
    $line = trim($line);

    if (strpos($line, 'msgid ') === 0) {
        // Save previous translation
        if ($currentMsgid !== null && $currentMsgstr !== null) {
            $translations[$currentMsgid] = $currentMsgstr;
        }

        // Start new msgid
        $currentMsgid = substr($line, 7);
        $currentMsgstr = '';
        $inMsgid = true;
        $inMsgstr = false;

        // Handle multiline msgid
        while ($currentMsgid === '""') {
            $nextLine = next($lines);
            if ($nextLine === false) break;
            $nextLine = trim($nextLine);
            if (strpos($nextLine, '"') === 0) {
                $currentMsgid = substr($nextLine, 1, -1);
            } else {
                break;
            }
        }
    } elseif (strpos($line, 'msgstr ') === 0) {
        $currentMsgstr = substr($line, 8);
        $inMsgid = false;
        $inMsgstr = true;

        // Handle multiline msgstr
        while ($currentMsgstr === '""') {
            $nextLine = next($lines);
            if ($nextLine === false) break;
            $nextLine = trim($nextLine);
            if (strpos($nextLine, '"') === 0) {
                $currentMsgstr = substr($nextLine, 1, -1);
            } else {
                break;
            }
        }
    } elseif ($inMsgid && strpos($line, '"') === 0) {
        // Multiline msgid continuation
        $currentMsgid .= substr($line, 1, -1);
    } elseif ($inMsgstr && strpos($line, '"') === 0) {
        // Multiline msgstr continuation
        $currentMsgstr .= substr($line, 1, -1);
    }
}

// Save last translation
if ($currentMsgid !== null && $currentMsgstr !== null) {
    $translations[$currentMsgid] = $currentMsgstr;
}

// Create lang directory if not exists
$langDir = __DIR__ . '/lang/es';
if (!is_dir($langDir)) {
    mkdir($langDir, 0755, true);
}

// Group translations by first word to organize in files
$grouped = [];
foreach ($translations as $key => $value) {
    if (empty($key) || empty($value)) continue;

    // Skip meta strings
    if (strpos($key, '.po') !== false) continue;

    // Get the first part as category
    $parts = explode('.', $key);
    if (count($parts) > 1) {
        $category = $parts[0];
        $newKey = implode('.', array_slice($parts, 1));
        $grouped[$category][$newKey] = $value;
    } else {
        $grouped['messages'][$key] = $value;
    }
}

// Write PHP files
foreach ($grouped as $file => $items) {
    $content = "<?php\n\nreturn " . var_export($items, true) . ";\n";
    file_put_contents($langDir . '/' . $file . '.php', $content);
    echo "Created: lang/es/{$file}.php with " . count($items) . " translations\n";
}

echo "\nTotal translations: " . count($translations) . "\n";
echo "Total files created: " . count($grouped) . "\n";
