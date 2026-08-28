<?php
namespace mapreduce\domain;

use mapreduce\domain\transformers\MapReducerInterface;

interface MapReduceFileProcessor {
    public function processFileTask(?MapReducerInterface $mapReducer, array $task): array;
}
