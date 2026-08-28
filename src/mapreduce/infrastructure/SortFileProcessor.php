<?php
namespace mapreduce\infrastructure;

use mapreduce\domain\MapReduceFileProcessor;
use mapreduce\domain\transformers\MapReducerInterface;

class SortFileProcessor implements MapReduceFileProcessor {
    public function processFileTask(?MapReducerInterface $mapReducer, array $task): array
    {
        $index = $task['index'];
        $filePath = $task['filePath'];

        shell_exec("gunzip -c $filePath 2>/dev/null | LC_ALL=C sort -S 1G | gzip > $filePath.tmp && mv $filePath.tmp $filePath");

        return [
            'index' => $index,
            'filePath' => $filePath,
            'outPath' => $filePath,
            'fileSize' => is_file($filePath) ? filesize($filePath) : 0,
            'writtenLines' => 0,
            'error' => null,
        ];
    }
}