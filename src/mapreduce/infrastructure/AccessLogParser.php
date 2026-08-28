<?php

namespace mapreduce\infrastructure;

class AccessLogParser
{
    // Patterns equivalent to the Java regex
    private string $patternIpAddress = '/[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}/';
    private string $patternDate = '/\[[0-9]{2}\/[A-Za-z]{3}\/[0-9]{4}\:[0-9]{2}\:[0-9]{2}\:[0-9]{2} \+[0-9]{4}\]/';
    private string $patternUserAgent = '/[a-zA-Z0-9\-]+\/[0-9]{1}\.[0-9]{1,2}/';
    private string $patternHttpStatus = '/[0-9]{3}( [0-9]+)?/';
    private string $patternCountryCode = '/[A-Z]{2}/';

    // Static keys equivalent
    public const IP_ADDRESS = 'ipAddress';
    public const DATE = 'date';
    public const ACCESS_URL = 'accessUrl';
    public const HTTP_STATUS = 'httpStatus';
    public const COUNTRY_CODE = 'countryCode';
    public const AVG_RESPONSE = 'avgResponse';
    public const URL_REFERER = 'urlReferer';
    public const USER_AGENT = 'userAgent';
    public const TS = 'ts';
    public const IS_BOT = 'isBot';
    public const IS_GOOGLE_BOT = 'isGoogleBot';
    public const TRUE = '1';
    public const FALSE = '0';
    public const GOOGLE_QUERY = 'googleQuery';
    public const GOOGLE_RANK = 'googleRank';
    public const GOOGLE_RANKED_URL = 'googleRankedUrl';
    public const PAGE_VIEWS = 'pageViews';
    public const BOT_VISITS = 'botVisits';
    public const ORIGINAL = 'original';
    public const HOST_ADDRESS = 'hostAddress';

    /**
     * Parses a log line and populates the reference array value.
     */
    public function readLogLine(string $mapvalue, array &$value): void
    {
        // Equivalent split logic
        $values = preg_split('/[\s"\-]{2,3}|HIT|MISS/', $mapvalue);
        if ($values === false) {
            return;
        }

        foreach ($values as $v) {
            $v = trim($v);
            if ($v === '') {
                continue;
            }

            $v = str_replace('"', '', $v);
            $vText = $v;

            if (!isset($value[self::IP_ADDRESS]) && $this->isIP($v)) {
                $ips = explode(' ', $vText);
                $value[self::IP_ADDRESS] = $ips[0];
                if (count($ips) === 2) {
                    $value[self::HOST_ADDRESS] = $ips[1];
                }
            } elseif (!isset($value[self::DATE]) && !isset($value[self::TS]) && $this->isDate($v)) {
                $date = $this->parseDate($v);
                $value[self::DATE] = $date;
                $value[self::TS] = (string) $this->getTimestamp($date);
            } elseif (!isset($value[self::ACCESS_URL]) && $this->isAccessUrl($v)) {
                $v = str_replace([
                    'GET /nyc/',
                    'GET /london/',
                    'GET /barcelona/',
                    'GET /madrid/'
                ], 'GET /', $v);

                $value[self::ACCESS_URL] = $v;
            } elseif (!isset($value[self::URL_REFERER]) && $this->isUrlReferer($v)) {
                $value[self::URL_REFERER] = $vText;
                $this->getGoogleQueryFromReferer($v, $value);
            } elseif (!isset($value[self::USER_AGENT]) && $this->isUserAgent($v)) {
                $value[self::USER_AGENT] = $vText;
                if ($this->isBot($v)) {
                    $value[self::IS_BOT] = self::TRUE;
                }
                if ($this->isGoogleBot($v)) {
                    $value[self::IS_GOOGLE_BOT] = self::TRUE;
                }
            } elseif (!isset($value[self::HTTP_STATUS]) && $this->isHttpStatus($v)) {
                $status = explode(' ', $vText);
                $value[self::HTTP_STATUS] = $status[0];
                if (count($status) === 2) {
                    $value[self::AVG_RESPONSE] = $status[1];
                }
            } elseif (!isset($value[self::COUNTRY_CODE]) && $this->isCountryCode($v)) {
                $value[self::COUNTRY_CODE] = $vText;
            }
        }
    }

    public function getGoogleQueryFromReferer(string $s, array &$m): void
    {
        if (!str_contains($s, 'www.google')) {
            return;
        }

        $m[self::GOOGLE_QUERY] = 'NULL';

        $urlParams = explode('?', $s);
        if (count($urlParams) < 2) {
            return;
        }

        $aParams = explode('&', $urlParams[1]);

        foreach ($aParams as $param) {
            $kV = explode('=', $param);
            if (count($kV) < 2) {
                continue;
            }

            if ($kV[0] === 'q') {
                // Assuming CoreUtils::eraseStrangeCharacters is available globally or as a helper method
                $m[self::GOOGLE_QUERY] = urldecode($kV[1]);
            }
            if ($kV[0] === 'cd') {
                $m[self::GOOGLE_RANK] = urldecode($kV[1]);
            }
            if ($kV[0] === 'url') {
                $m[self::GOOGLE_RANKED_URL] = urldecode($kV[1]);
            }
        }
    }

    public function isIP(string $s): bool
    {
        return preg_match($this->patternIpAddress, $s) === 1;
    }

    public function isDate(string $s): bool
    {
        return preg_match($this->patternDate, $s) === 1;
    }

    public function isUserAgent(string $s): bool
    {
        if (preg_match($this->patternUserAgent, $s) === 1) {
            return true;
        }

        // Fallback for simple user agents (e.g. "undici") that lack a version slash pattern
        return strlen($s) > 3 &&
            !$this->isIP($s) &&
            !$this->isDate($s) &&
            !$this->isAccessUrl($s) &&
            !$this->isUrlReferer($s) &&
            !$this->isHttpStatus($s) &&
            !$this->isCountryCode($s);
    }

    public function isAccessUrl(string $s): bool
    {
        return str_starts_with($s, 'GET');
    }

    public function isBot(string $s): bool
    {
        $s = strtolower($s);
        return str_contains($s, 'bot') ||
            str_contains($s, 'crawler') ||
            str_contains($s, 'slurp') ||
            str_contains($s, 'searchtech') ||
            str_contains($s, 'spider');
    }

    public function isGoogleBot(string $s): bool
    {
        return str_contains(strtolower($s), 'googlebot');
    }

    public function isHttpStatus(string $s): bool
    {
        return preg_match($this->patternHttpStatus, $s) === 1;
    }

    public function isCountryCode(string $s): bool
    {
        return preg_match($this->patternCountryCode, $s) === 1;
    }

    public function isUrlReferer(string $s): bool
    {
        return str_starts_with($s, 'http://') || str_starts_with($s, 'https://');
    }

    public function parseDate(string $date): string
    {
        $date = trim($date);
        // Clean up Apache log date format: [10/Oct/2000:13:55:36 -0700] -> 10 Oct 2000 13:55:36 -0700
        $cleanedDate = str_replace(['[', ']'], '', $date);

        $dateTime = \DateTime::createFromFormat('d/M/Y:H:i:s O', $cleanedDate);
        if ($dateTime === false) {
            return '';
        }

        return $dateTime->format('Y-m-d H:i:s');
    }

    public function getTimestamp(string $date): int
    {
        try {
            $dateTime = new \DateTime($date);
            return $dateTime->getTimestamp();
        } catch (\Exception $e) {
            echo "<LogParser/parseTimestamp_YYYYMMdd_HHmmss()> Cannot get timestamp from date={$date}\n";
            echo $e->getMessage();
        }

        return 0;
    }

    public function parseTimestampYYYYMMddHHmmss(string $ts): ?string
    {
        try {
            $dateTime = new \DateTime("@{$ts}");
            return $dateTime->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            echo "<LogParser/parseTimestamp_YYYYMMdd_HHmmss()> Cannot parse ts={$ts}\n";
            echo $e->getMessage();
        }

        return null;
    }

    public function parseTimestampYYYYMMdd(string $ts): ?string
    {
        try {
            $dateTime = new \DateTime("@{$ts}");
            return $dateTime->format('Y-m-d');
        } catch (\Exception $e) {
            echo "<LogParser/parseTimestamp_YYYYMMdd()> Cannot parse ts={$ts}\n";
            echo $e->getMessage();
        }

        return null;
    }
}