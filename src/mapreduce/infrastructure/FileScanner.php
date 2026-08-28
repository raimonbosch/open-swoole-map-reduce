<?php
namespace mapreduce\infrastructure;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class FileScanner {
    public function scan(string $dirPath, string $inputIncluded): array
    {
        $results = [];
        if (!is_dir($dirPath)) {
            return $results;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dirPath, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && !$inputIncluded) {
                $results[] = $file->getPathname();
            } else if ($file->isFile() && stripos($file->getFilename(), $inputIncluded) !== false) {
                $results[] = $file->getPathname();
            }
        }

        // Sort files by name
        usort($results, function ($a, $b) {
            return $a <=> $b;
        });

        return array_values($results);
    }
}