# OpenSwoole PHP Map-Reduce Log Processor

A high-performance PHP Map-Reduce framework built on **OpenSwoole** for parallel parsing, sorting, and indexing of server access logs (e.g., Caddy access logs). It leverages multi-processing and System V IPC Message Queues to process large volumes of gzipped log files efficiently.

---

## Architecture Overview

The system implements a classic Map-Reduce model utilizing OpenSwoole worker processes:
1. **Map Phase**: A dynamic pool of OpenSwoole worker processes log files concurrently. They parse lines, transform them into key-value pairs using a `MapReducerInterface` implementation, and write intermediate outputs.
2. **Sort Phase (Optional)**: Intermediate files are sorted using highly optimized system commands (e.g., `sort` and `gsplit` / `split`) to prepare the data for the reduce phase.
3. **Reduce Phase**: Aggregates the sorted/grouped key-value pairs to produce the final dataset indexes.

---

## Installation

### Prerequisites

Ensure you have the following installed on your system:
- **PHP 8.1+**
- **OpenSwoole Extension**: Install via PECL:
  ```bash
  pecl install openswoole
  ```
- **Required PHP Extensions**:
    - `ext-sysvmsg` (for System V IPC Message Queues)
    - `ext-json`
    - `ext-mbstring`
    - `ext-zlib`
- **System Utilities** (for sorting phase):
    - standard `sort` and `gzip`/`gunzip`.
    - For macOS users, `gsplit` (GNU split) from `coreutils` is recommended:
      ```bash
      brew install coreutils
      ```

### Install Dependencies

Install the Composer dependencies. If you have Composer installed globally:
```bash
composer install
```

Alternatively, you can use the locally packaged `composer.phar`:
```bash
php composer.phar install
```

---

## Execution

The project provides four runnable scripts under the `bin/` directory.

### 1. Filter User Access Logs
Extracts and filters user-initiated requests from your web logs.
```bash
php bin/user_log.php
```
* **Input Directory**: `dataset/logs/` (or falls back to `/var/log/caddy/`)
* **Output Directory**: `/var/log/caddy/userlog/`

### 2. Filter Bot Access Logs
Extracts and filters crawler/bot requests (e.g., Googlebot, Baiduspider).
```bash
php bin/bot_log.php
```
* **Input Directory**: `dataset/logs/` (or falls back to `/var/log/caddy/`)
* **Output Directory**: `/var/log/caddy/botlog/`

### 3. Index Bot Visits
Aggregates bot logs to count/analyze bot access patterns.
```bash
php bin/index_bot_visits.php
```
* **Input Directory**: `/var/log/caddy/botlog/`
* **Intermediate Directory**: `/tmp/mapreduce/bot_visits/`
* **Output Directory**: `/opt/emr/bot_visits/`

### 4. Index Search Engine Visits
Identifies search engine visits (e.g. from Google search referrals), tracking queries and page views.
```bash
php bin/index_search_visits.php
```
* **Input Directory**: `/var/log/caddy/userlog/`
* **Intermediate Directory**: `/tmp/mapreduce/search_visits/`
* **Output Directory**: `/opt/emr/search_visits/`

---

## Key Components

- **[`MapReduceApplicationService`](src/mapreduce/application/MapReduceApplicationService.php)**: The main entry point orchestrating map, sort, and reduce phases.
- **[`MapReduceFolderProcessor`](src/mapreduce/infrastructure/MapReduceFolderProcessor.php)**: Orchestrates the parallel execution using an `Atomic` counter to distribute log files to worker processes dynamically, and monitors system resource usage (RAM/CPU).
- **[`AccessLogParser`](src/mapreduce/infrastructure/AccessLogParser.php)**: Contains regex and pattern-matching logic to parse common log formats.
- **[`MapReducerInterface`](src/mapreduce/domain/transformers/MapReducerInterface.php)**: Interface that defines the `map` and `reduce` functions for log processing.
