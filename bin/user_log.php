<?php

ini_set('memory_limit','512M');

require_once __DIR__ . '/../vendor/autoload.php';

use mapreduce\application\MapReduceApplicationService;
use mapreduce\application\MapReduceDto;

$demoInput = __DIR__ . '/../dataset/logs';

$mapReduce = MapReduceApplicationService::instance();
$mapReduce->execute(
    new MapReduceDto(
        'UserLog',
        $demoInput ?? '/var/log/caddy/',
        'access',
        null,
        null,
        '/var/log/caddy/userlog/',
        'userlog_',
        true
    )
);
