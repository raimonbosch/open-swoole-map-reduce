<?php
namespace mapreduce\infrastructure\transformers;

use mapreduce\domain\transformers\MapReducerInterface;

class BotLogMapReducer implements MapReducerInterface {
    const FORBIDEN_KEYOWRDS = [
        'Googlebot-Image',
        '.jpeg',
        '.jpg',
        '.png',
        '.gif',
        '.js',
        '.css',
        '.ico',
        '.txt',
        'compress',
        'images',
        'imatges',
        'imagenes',
        'photos',
        'static',
    ];
    const INCLUDED_KEYOWRDS = [
        'Googlebot'
    ];
    const MATCH_STRING = ' 200 ';

    public function map(string $line): string|bool {
        if (!str_contains($line, self::MATCH_STRING)) {
            return false;
        }

        foreach (self::FORBIDEN_KEYOWRDS as $keyword) {
            if (stripos($line, $keyword) !== false) {
                return false;
            }
        }

        foreach (self::INCLUDED_KEYOWRDS as $keyword) {
            if (stripos($line, $keyword) !== false) {
                return true;
            }
        }

        return false;
    }

    public function reduce(array $data): array {
        return [];
    }
}
