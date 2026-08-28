<?php
namespace mapreduce\infrastructure\transformers;

use mapreduce\domain\transformers\MapReducerInterface;
use mapreduce\infrastructure\AccessLogParser;

class SearchVisitMapReducer implements MapReducerInterface {
    private array $visits;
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
            'key' => ($data[AccessLogParser::IP_ADDRESS] ?? '') . ' ' . ($data[AccessLogParser::USER_AGENT] ?? ''),
            'value' => $data,
        ];

        return json_encode($dataOut);
    }

    public function reduce(array $data): array
    {
        $i = 0;
        $j = 0;
        $this->visits = [];

        foreach ($data as $v) {
            $ts = $v[AccessLogParser::TS] ?? null;
            if ($ts === null) {
                throw new \Exception("ERROR: v.get(LogParser.TS) is null!");
            }

            $this->visits[(string)$ts] = $v;

            if ($j++ > 10000) {
                echo "WARN: Too much visits for one IP segment! - " . print_r($v, true) . "\n";
                $this->visits = [];
                break;
            }
        }

        $googleVisits = [];
        foreach ($this->visits as $v) {
            if (isset($v[AccessLogParser::GOOGLE_QUERY])) { // Visit from google
                $v[AccessLogParser::PAGE_VIEWS] = '1';
                $googleVisits[$i] = $v;
                $i++;
            } elseif ($i >= 1) { // Regular visit (after a visit from google)
                $googleVisit = $googleVisits[$i - 1];
                $pageViews = (int) ($googleVisit[AccessLogParser::PAGE_VIEWS] ?? 0);
                $pageViews++;
                $googleVisit[AccessLogParser::PAGE_VIEWS] = (string) $pageViews;
                $googleVisits[$i - 1] = $googleVisit;
            }
        }

        return $googleVisits;
    }
}
