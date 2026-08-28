<?php
namespace mapreduce\infrastructure;

class ProcessStatsService {
    public function getCpuCores(): int
    {
        if (PHP_OS_FAMILY === 'Darwin') {
            $cores = (int) shell_exec('sysctl -n hw.ncpu 2>/dev/null');
            return $cores > 0 ? $cores : 4;
        }
        if (PHP_OS_FAMILY === 'Linux') {
            $cores = (int) shell_exec('nproc 2>/dev/null');
            return $cores > 0 ? $cores : 4;
        }
        return 4;
    }

    public function getTotalSystemRamMB(array $pids): float
    {
        $allPids = array_merge([getmypid()], $pids);
        $pidList = implode(',', array_filter($allPids));

        if (empty($pidList)) {
            return 0.0;
        }

        // RSS output is in Kilobytes
        $command = sprintf('ps -o rss= -p %s 2>/dev/null', $pidList);
        $output = shell_exec($command);

        if (!$output) {
            return 0.0;
        }

        $lines = explode("\n", trim($output));
        $totalKB = 0;
        foreach ($lines as $line) {
            $totalKB += (int) trim($line);
        }

        return $totalKB / 1024.0;
    }
}