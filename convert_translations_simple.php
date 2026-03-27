<?php

// Convert .po file to Laravel lang files (simple version)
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
            $translations[$currentMsgid] = $currentMsgstr;
        }

        // Start new msgid
        $currentMsgid = substr($line, 7);
        $currentMsgstr = '';
        $inMsgid = true;
        $inMsgstr = false;

        // Remove quotes if empty
        if ($currentMsgid === '""') {
            $currentMsgid = '';
        } elseif (strpos($currentMsgid, '"') === 0) {
            $currentMsgid = substr($currentMsgid, 1, -1);
        }
    } elseif (strpos($line, 'msgstr ') === 0) {
        $currentMsgstr = substr($line, 8);

        if (strpos($currentMsgstr, '"') === 0) {
            $currentMsgstr = substr($currentMsgstr, 1, -1);
        }
    }
}

// Save last translation
if ($currentMsgid !== null && $currentMsgstr !== null && $currentMsgid !== '' && $currentMsgstr !== '') {
    $translations[$currentMsgid] = $currentMsgstr;
}

// Create lang directory if not exists
$langDir = __DIR__ . '/lang/es';
if (!is_dir($langDir)) {
    mkdir($langDir, 0755, true);
}

// Create a single messages.php file
ksort($translations);
$content = "<?php\n\nreturn " . var_export($translations, true) . ";\n";
file_put_contents($langDir . '/messages.php', $content);

echo "Created: lang/es/messages.php with " . count($translations) . " translations\n";
echo "\nFirst 10 translations:\n";
$i = 0;
foreach ($translations as $key => $value) {
    if ($i++ >= 10) break;
    echo "  $key => $value\n";
}
