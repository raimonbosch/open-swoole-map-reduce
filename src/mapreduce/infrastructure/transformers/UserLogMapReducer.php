<?php
namespace mapreduce\infrastructure\transformers;

use mapreduce\domain\transformers\MapReducerInterface;

class UserLogMapReducer implements MapReducerInterface {
    const FORBIDEN_KEYOWRDS = [
        'bot',
        'rawler',
        'spider',
        'compress',
        'Mediapartners',
        'images',
        'imatges',
        'imagenes',
        'photos',
        'static',
        'favicon',
        'dummy',
        'Python',
        'facebookexternalhit',
        'Slurp',
        '.gif',
        '.png',
        '.jpg',
        '.jpeg',
        '.js',
        '.css',
        '.ico',
        '.txt'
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

        return true;
    }

    public function reduce(array $data): array {
        return [];
    }
}
