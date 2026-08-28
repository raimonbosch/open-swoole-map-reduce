<?php
namespace mapreduce\infrastructure;

use mapreduce\domain\MapReduceFileProcessor;
use mapreduce\domain\transformers\MapReducerInterface;
use OpenSwoole\Atomic;
use OpenSwoole\Process;

class MapReduceFolderProcessor {
    public function __construct(
        private readonly MapReduceFileProcessor $mapReduceFileProcessor,
        private readonly FileScanner $fileScanner,
        private readonly ProcessStatsService $processStatsService,
    ) {
    }

    public function start(
        ?MapReducerInterface $mapReducer,
        string              $inputDir,
        string              $inputIncluded,
        ?string             $outputDir,
        ?string             $outputPreffix,
        int                 $workerCores,
     ) {
        $totalStartTime = microtime(true);
        $filesToProcess = $this->fileScanner->scan($inputDir, $inputIncluded);
        if (empty($filesToProcess)) {
            throw new \Exception('Input dir ' . $inputDir . ' is empty');
        }
        $totalFiles = count($filesToProcess);

        $totalBytes = 0;
        foreach ($filesToProcess as $fp) {
            if (is_file($fp)) {
                $totalBytes += filesize($fp);
            }
        }
        $totalMB = $totalBytes / (1024.0 * 1024.0);

        if ($outputDir) {
            if (!is_dir($outputDir)) {
                @mkdir($outputDir, 0755, true);
            }

            foreach (glob($outputDir . '/' . $outputPreffix . '*') ?: [] as $f) {
                if (is_file($f)) {
                    @unlink($f);
                }
            }
        }


        $numWorkers = min($workerCores, max(1, $totalFiles));

        echo "=== OpenSwoole Multi-Process Map-reduce Processor ===\n";
        echo sprintf("Starting parallel processing of %d log files (%.1f MB total)...\n", $totalFiles, $totalMB);
        echo sprintf("Using %d worker processes.\n", $numWorkers);

        // Create non-blocking System V IPC Message Queue
        $msgQueueKey = ftok(__FILE__, 'a');
        $msgQueue = msg_get_queue($msgQueueKey);

        /** @var Process[] $workers */
        $workers = [];
        $workerPids = [];

        // 1. Create a shared atomic counter starting at index 0
        $atomicIndex = new Atomic(0);
        $mapReduceFileProcessor = $this->mapReduceFileProcessor;

        for ($i = 0; $i < $numWorkers; $i++) {
            $p = new Process(static function () use (
                $mapReducer,
                $filesToProcess,
                $totalFiles,
                $outputDir,
                $outputPreffix,
                $atomicIndex,
                $mapReduceFileProcessor,
                $msgQueue
            ) {
                // 2. Each worker continuously grabs the next available index dynamically
                while (true) {
                    // Atomically increment and get the next index pointer
                    $idx = $atomicIndex->add(1) - 1;

                    if ($idx >= $totalFiles) {
                        break; // No more files left to process
                    }

                    $fp = $filesToProcess[$idx];
                    $task = [
                        'index' => $idx + 1,
                        'filePath' => $fp,
                        'outputDir' => $outputDir,
                        'outputPreffix' => $outputPreffix,
                    ];

                    $res = $mapReduceFileProcessor->processFileTask($mapReducer, $task);
                    msg_send($msgQueue, 1, json_encode($res), false);
                }
            }, false, 0);

            $pid = $p->start();
            $workers[] = $p;
            $workerPids[] = $pid;
        }

        // Monitor completion progress in main process loop
        $completedFiles = 0;
        $completedBytes = 0;
        $totalMatchedLines = 0;
        $generatedCount = 0;
        $peakTotalRamMB = 0.0;
        $startTime = microtime(true);

        while ($completedFiles < $totalFiles) {
            $msgType = -1;
            $msgData = null;

            if (msg_receive($msgQueue, 1, $msgType, 2048, $msgData, false, MSG_IPC_NOWAIT)) {
                $res = json_decode($msgData, true);
                if (is_array($res)) {
                    if (!empty($res['error'])) {
                        echo sprintf("Warning: Failed to process file index %d: %s\n", $res['index'], $res['error']);
                    }

                    if (!empty($res['outPath'])) {
                        $generatedCount++;
                        $totalMatchedLines += (int) $res['writtenLines'];
                    }

                    $completedFiles++;
                    $completedBytes += (int) $res['fileSize'];

                    // Accurate OS-level sum of all worker process memory + main process
                    $currentTotalRamMB = $this->processStatsService->getTotalSystemRamMB($workerPids);
                    $peakTotalRamMB = max($peakTotalRamMB, $currentTotalRamMB);

                    $elapsed = microtime(true) - $startTime;
                    $rate = $elapsed > 0 ? $completedBytes / $elapsed : 0;
                    $remBytes = max(0, $totalBytes - $completedBytes);
                    $etaSec = $rate > 0 ? $remBytes / $rate : 0;

                    $percent = $totalBytes > 0
                        ? ($completedBytes / $totalBytes) * 100.0
                        : ($completedFiles / $totalFiles) * 100.0;

                    $completedMB = $completedBytes / (1024.0 * 1024.0);
                    $speedMB = $rate / (1024.0 * 1024.0);

                    echo sprintf(
                        "[%d/%d files] %.1f/%.1f MB (%.1f%%) | Elapsed: %s | Speed: %.1f MB/s | Total RAM: %.1f MB (Peak: %.1f MB) | ETA: %s\n",
                        $completedFiles,
                        $totalFiles,
                        $completedMB,
                        $totalMB,
                        $percent,
                        $this->formatTime($elapsed),
                        $speedMB,
                        $currentTotalRamMB,
                        $peakTotalRamMB,
                        $this->formatTime($etaSec)
                    );
                }
            } else {
                usleep(10000); // 10ms polling interval
            }
        }

        // Clean up worker processes and IPC queue
        foreach ($workers as $w) {
            Process::wait();
        }
        msg_remove_queue($msgQueue);

        $totalElapsed = microtime(true) - $totalStartTime;
        echo sprintf(
            "\nSuccessfully generated %d parallel compressed log files in %s (Total extracted lines: %s)\n",
            $generatedCount,
            $outputDir,
            number_format($totalMatchedLines)
        );
        echo sprintf("--> Execution completed successfully! Total time: %s (%.2fs)\n", $this->formatTime($totalElapsed), $totalElapsed);
    }

    private function formatTime(float $seconds): string
    {
        $sec = (int) round($seconds);
        if ($sec < 60) {
            return sprintf('%ds', $sec);
        }
        return sprintf('%dm %02ds', (int) ($sec / 60), $sec % 60);
    }
}
