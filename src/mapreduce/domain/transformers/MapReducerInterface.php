<?php
namespace mapreduce\domain\transformers;

interface MapReducerInterface {
    public function map(string $data): string|bool;

    public function reduce(array $data): array;
}