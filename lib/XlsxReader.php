<?php
class XlsxReader
{
    public static function load($filePath)
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new Exception("Impossible d'ouvrir le fichier XLSX.");
        }

        $sharedStrings = [];
        if (($index = $zip->locateName('xl/sharedStrings.xml')) !== false) {
            $sharedStringsXml = $zip->getFromIndex($index);
            preg_match_all('/<t>(.*?)<\/t>/s', $sharedStringsXml, $matches);
            $sharedStrings = $matches[1];
        }

        $worksheetPath = 'xl/worksheets/sheet1.xml';
        if (($index = $zip->locateName($worksheetPath)) === false) {
            throw new Exception("Feuille introuvable dans le fichier XLSX.");
        }

        $worksheetXml = $zip->getFromIndex($index);
        $rows = [];
        preg_match_all('/<row(.*?)>/s', $worksheetXml, $rowMatches, PREG_SET_ORDER);
        foreach ($rowMatches as $rowMatch) {
            $rowXml = $rowMatch[0];
            $cells = [];
            preg_match_all('/<c(.*?)>/s', $rowXml, $cellMatches, PREG_SET_ORDER);
            foreach ($cellMatches as $cellMatch) {
                $cellXml = $cellMatch[0];
                preg_match('/t="([^"]+)"/', $cellXml, $typeMatches);
                $cellType = $typeMatches[1] ?? 's';
                $cellValue = '';
                if (preg_match('/<v>(.*?)<\/v>/s', $cellXml, $valueMatches)) {
                    $cellValue = $valueMatches[1];
                    if ($cellType === 's' && isset($sharedStrings[$cellValue])) {
                        $cellValue = $sharedStrings[$cellValue];
                    }
                }
                $cells[] = $cellValue;
            }
            $rows[] = $cells;
        }

        $zip->close();
        return $rows;
    }
}
