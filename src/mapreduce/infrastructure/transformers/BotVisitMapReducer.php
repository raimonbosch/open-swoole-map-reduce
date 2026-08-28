<?php
namespace mapreduce\infrastructure\transformers;

use mapreduce\domain\transformers\MapReducerInterface;
use mapreduce\infrastructure\AccessLogParser;

class BotVisitMapReducer implements MapReducerInterface {
    public function __construct(
        private readonly AccessLogParser $logParser
    ) {
    }

    public function map(string $line): string|bool
    {
        $data = [];
        $this->logParser->readLogLine($line, $data);
        if (empty($data)) {
            return false;
        }

        $dataOut = [
            'key' => $data[AccessLogParser::ACCESS_URL],
            'value' => $data,
        ];

        return json_encode($dataOut);
    }

    public function reduce(array $data): array
    {
        $dataOut = [];
        foreach ($data as $k => $v) {
            if (empty($dataOut)) {
                $dataOut = $data[$k];
                $dataOut[AccessLogParser::BOT_VISITS] = 0;
            }

            $dataOut[AccessLogParser::BOT_VISITS]++;
        }

        if (isset($dataOut[AccessLogParser::BOT_VISITS])) {
            $dataOut[AccessLogParser::BOT_VISITS] = strval($dataOut[AccessLogParser::BOT_VISITS]);
        }

        return [$dataOut];
    }
}
