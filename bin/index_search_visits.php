<?php

ini_set('memory_limit', '512M');

require_once __DIR__ . '/../vendor/autoload.php';

use mapreduce\application\MapReduceApplicationService;
use mapreduce\application\MapReduceDto;

$mapReduce = MapReduceApplicationService::instance();
$mapReduce->execute(
    new MapReduceDto(
        'SearchVisit',
        '/var/log/caddy/userlog/',
        'userlog',
        '/tmp/mapreduce/search_visits/',
        'search_visits_',
        '/opt/emr/search_visits/',
        'search_visits_',
        false,
        1
    )
);
