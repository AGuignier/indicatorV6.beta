<?php
$phpSpreadsheetAutoloadPrefixes = [
    'PhpOffice\\PhpSpreadsheet\\' => __DIR__ . '/src/PhpSpreadsheet/',
    'Composer\\Pcre\\' => __DIR__ . '/src/Composer/Pcre/',
    'Psr\\SimpleCache\\' => __DIR__ . '/src/Psr/SimpleCache/',
    'Matrix\\' => __DIR__ . '/src/Matrix/',
    'Complex\\' => __DIR__ . '/src/Complex/',
    'ZipStream\\' => __DIR__ . '/src/ZipStream/',
];

spl_autoload_register(static function (string $class) use ($phpSpreadsheetAutoloadPrefixes): void {
    foreach ($phpSpreadsheetAutoloadPrefixes as $prefix => $baseDir) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }
        $relativeClass = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
        return;
    }
}, true, true);

unset($phpSpreadsheetAutoloadPrefixes);
