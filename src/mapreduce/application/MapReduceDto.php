<?php
namespace mapreduce\application;

class MapReduceDto {
    public function __construct(
        private readonly string $action,
        private readonly string $inputDir,
        private readonly ?string $inputIncluded,
        private readonly ?string $intermediateDir,
        private readonly ?string $intermediatePrefix,
        private readonly string $outputDir,
        private readonly string $outputPrefix,
        private readonly bool $isOnlyMap = false,
        private readonly int $sortAlgorithm = 0,
    ){
    }

    public function action(): string {
        return $this->action;
    }

    public function isOnlyMap(): string {
        return $this->isOnlyMap;
    }

    public function sortAlgorithm(): int {
        return $this->sortAlgorithm;
    }

    public function inputDir(): string {
        return $this->inputDir;
    }

    public function inputIncluded(): string {
        return $this->inputIncluded;
    }

    public function intermediateDir(): string {
        return $this->intermediateDir;
    }

    public function intermediatePrefix(): string {
        return $this->intermediatePrefix;
    }

    public function outputDir(): string {
        return $this->outputDir;
    }

    public function outputPrefix(): string {
        return $this->outputPrefix;
    }
}
