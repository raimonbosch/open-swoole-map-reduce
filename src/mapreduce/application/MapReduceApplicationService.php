<?php
namespace mapreduce\application;

use mapreduce\infrastructure\FileScanner;
use mapreduce\infrastructure\MapFileProcessor;
use mapreduce\infrastructure\MapReduceFolderProcessor;
use mapreduce\infrastructure\ProcessStatsService;
use mapreduce\infrastructure\ReduceFileProcessor;
use mapreduce\infrastructure\SortFileProcessor;
use mapreduce\infrastructure\transformers\MapReducerFactory;

class MapReduceApplicationService {

    public function __construct(
        private readonly MapReducerFactory        $mapReduceFactory,
        private readonly ProcessStatsService      $processStatsService,
        private readonly FileScanner              $fileScanner,
        private readonly MapReduceFolderProcessor $mapOrchestrator,
        private readonly MapReduceFolderProcessor $reduceOrchestrator,
        private readonly MapReduceFolderProcessor $sortOrchestrator,
    ) {
    }

    public static function instance(): MapReduceApplicationService
    {
        return new MapReduceApplicationService(
            new MapReducerFactory(),
            new ProcessStatsService(),
            new FileScanner(),
            new MapReduceFolderProcessor(
                new MapFileProcessor(),
                new FileScanner(),
                new ProcessStatsService()
            ),
            new MapReduceFolderProcessor(
                new ReduceFileProcessor(),
                new FileScanner(),
                new ProcessStatsService()
            ),
            new MapReduceFolderProcessor(
                new SortFileProcessor(),
                new FileScanner(),
                new ProcessStatsService()
            ),
        );
    }

    public function execute(MapReduceDto $dto)
    {
        $mapReducer = $this->mapReduceFactory->build($dto->action());

        $availableCores = $this->processStatsService->getCpuCores();
        //$workerCores = max(1, (int) ($availableCores / 2));
        $workerCores = max(1, (int) (0.75*$availableCores)); //use 75% temporary

        if ($dto->isOnlyMap()) {
            $this->mapOrchestrator->start(
                $mapReducer,
                $dto->inputDir(),
                $dto->inputIncluded(),
                $dto->outputDir(),
                $dto->outputPrefix(),
                $workerCores
            );

            return;
        }

        $this->mapOrchestrator->start(
            $mapReducer,
            $dto->inputDir(),
            $dto->inputIncluded(),
            $dto->intermediateDir(),
            $dto->intermediatePrefix(),
            $workerCores
        );

        //TODO: Add here the logic to sort all intermediate, split in even files, and recompress
        if ($dto->sortAlgorithm() === 1 || $dto->sortAlgorithm() === 2) {
            echo "=== Sorting phase before reduce, sorting individual files ===\n";
            $this->sortOrchestrator->start(
                null,
                $dto->intermediateDir(),
                $dto->intermediatePrefix(),
                null,
                null,
                $workerCores
            );
        }

        if ($dto->sortAlgorithm() === 2) {
            $this->sortCombine($dto, $workerCores);
        }

        $this->reduceOrchestrator->start(
            $mapReducer,
            $dto->intermediateDir(),
            $dto->intermediatePrefix(),
            $dto->outputDir(),
            $dto->outputPrefix(),
            $workerCores
        );
    }

    private function sortCombine(MapReduceDto $dto, int $workerCores)
    {
        foreach ($this->fileScanner->scan($dto->intermediateDir(), $dto->intermediatePrefix()) as $gzFile) {
            $cmd = "gunzip $gzFile";
            echo $cmd .  PHP_EOL;
            shell_exec($cmd);
        }

        $isMac = (stripos(PHP_OS, 'Darwin') !== false);
        $splitCommand = ($isMac) ? 'gsplit' : 'split';

        // Merge already-sorted files, split into $workerCores parts, compress on the fly, and clean up source files
        $filesUnzipped = $this->fileScanner->scan($dto->intermediateDir(), $dto->intermediatePrefix());
        $fileList = implode(' ', $filesUnzipped);
        $intermediateDir = $dto->intermediateDir();
        $intermediatePrefix = $dto->intermediatePrefix();
        $cmd = "LC_ALL=C sort --parallel=$workerCores -S 2G -m $fileList | $splitCommand --numeric-suffixes=1 --number=l/$workerCores -d -a 4 --filter='gzip > \$FILE.gz' - '$intermediateDir/combined-$intermediatePrefix'";
        echo $cmd .  PHP_EOL;
        shell_exec($cmd);

        // Clean up the original individual files
        foreach ($filesUnzipped as $filePath) {
            @unlink($filePath);
        }
        echo "Sorted and combined output generated in " . $dto->intermediateDir() . "\n";
    }
}
