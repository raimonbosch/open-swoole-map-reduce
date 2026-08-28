<?php

ini_set('memory_limit', '512M');

require_once __DIR__ . '/../vendor/autoload.php';

use mapreduce\application\MapReduceApplicationService;
use mapreduce\application\MapReduceDto;

$mapReduce = MapReduceApplicationService::instance();
$mapReduce->execute(
    new MapReduceDto(
        'BotVisit',
        '/var/log/caddy/botlog/',
        'botlog',
        '/tmp/mapreduce/bot_visits/',
        'bot_visits_',
        '/opt/emr/bot_visits/',
        'bot_visits_',
        false,
        2
    )
);