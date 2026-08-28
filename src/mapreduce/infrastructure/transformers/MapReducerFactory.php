<?php
namespace mapreduce\infrastructure\transformers;

use Exception;
use mapreduce\infrastructure\AccessLogParser;

class MapReducerFactory {
    public function build(string $name) {
        switch($name) {
            case 'UserLog':
                return new UserLogMapReducer();
            case 'SearchVisit':
                return new SearchVisitMapReducer(
                    new AccessLogParser()
                );
            case 'BotLog':
                return new BotLogMapReducer();
            case 'BotVisit':
                return new BotVisitMapReducer(
                    new AccessLogParser()
                );
        }

        throw new Exception('No mapreducer available for ' . $name);
    }
}
