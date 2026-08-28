<?php

ini_set('memory_limit', '512M');

require_once __DIR__ . '/../vendor/autoload.php';

require_once __DIR__ . '/../vendor/autoload.php';

use mapreduce\application\MapReduceApplicationService;
use mapreduce\application\MapReduceDto;

$demoInput = __DIR__ . '/../dataset/logs';

$mapReduce = MapReduceApplicationService::instance();
$mapReduce->execute(
    new MapReduceDto(
        'BotLog',
        $demoInput ?? '/var/log/caddy/',
        'access',
        null,
        null,
        '/var/log/caddy/botlog/',
        'botlog_',
        true
    )
);
