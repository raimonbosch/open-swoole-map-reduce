<?php
namespace mapreduce\infrastructure;

use mapreduce\domain\MapReduceFileProcessor;
use mapreduce\domain\transformers\MapReducerInterface;

class MapFileProcessor implements MapReduceFileProcessor
{
    const BATCH_LINE_TARGET = 1000;

    public function processFileTask(?MapReducerInterface $mapReducer, array $task): array
    {
        $index = $task['index'];
        $filePath = $task['filePath'];

        $outGzPath = sprintf('%s/' . $task['outputPreffix'] . '%04d.gz', $task['outputDir'], $index);
        $fileSize = is_file($filePath) ? filesize($filePath) : 0;

        if (!is_file($filePath)) {
            return ['index' => $index, 'filePath' => $filePath, 'outPath' => null, 'fileSize' => 0, 'writtenLines' => 0, 'error' => 'File not found'];
        }

        $isGz = str_ends_with(strtolower($filePath), '.gz');
        $inFp = $isGz ? @gzopen($filePath, 'rb') : @fopen($filePath, 'rb');

        if ($inFp === false) {
            return ['index' => $index, 'filePath' => $filePath, 'outPath' => null, 'fileSize' => $fileSize, 'writtenLines' => 0, 'error' => 'Failed to open input file'];
        }

        // Fast gzip level 1 compression
        $outGz = @gzopen($outGzPath, 'wb1');
        if ($outGz === false) {
            $isGz ? gzclose($inFp) : fclose($inFp);
            return ['index' => $index, 'filePath' => $filePath, 'outPath' => null, 'fileSize' => $fileSize, 'writtenLines' => 0, 'error' => 'Failed to create output gzip file'];
        }

        $writtenLines = 0;
        $batchBuffer = '';
        $batchCount = 0;

        while (!($isGz ? gzeof($inFp) : feof($inFp))) {
            $line = $isGz ? gzgets($inFp, 65536) : fgets($inFp, 65536);
            if ($line === false) {
                break;
            }

            $result = $mapReducer->map($line);

            if ($result === true || (!is_bool($result) && $result !== '')) {
                $batchBuffer .= $result === true ? $line : $result . PHP_EOL;
                $batchCount++;
                $writtenLines++;

                if ($batchCount >= self::BATCH_LINE_TARGET) {
                    gzwrite($outGz, $batchBuffer);
                    $batchBuffer = '';
                    $batchCount = 0;
                }
            }
        }

        if ($batchBuffer !== '') {
            gzwrite($outGz, $batchBuffer);
        }

        $isGz ? gzclose($inFp) : fclose($inFp);
        gzclose($outGz);

        if ($writtenLines === 0) {
            if (is_file($outGzPath)) {
                @unlink($outGzPath);
            }
            return ['index' => $index, 'filePath' => $filePath, 'outPath' => null, 'fileSize' => $fileSize, 'writtenLines' => 0, 'error' => null];
        }

        return [
            'index' => $index,
            'filePath' => $filePath,
            'outPath' => $outGzPath,
            'fileSize' => $fileSize,
            'writtenLines' => $writtenLines,
            'error' => null,
        ];
    }
}