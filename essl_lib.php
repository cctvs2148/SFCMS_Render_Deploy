<?php
require_once __DIR__.'/common.php';

/**
 * eSSL source connector.
 * SQL Server mode reads the base DeviceLogs table (if present) and monthly
 * tables named DeviceLogs_MM_YYYY, e.g. DeviceLogs_12_2026.
 * It performs SELECT statements only; it never writes to the eSSL database.
 */

function essl_configured(): bool {
    return defined('ESSL_ENABLED') && ESSL_ENABLED === true;
}

function essl_pdo(): PDO {
    if (!essl_configured()) {
        throw new RuntimeException('eSSL connection is not enabled. Configure essl.local.php first.');
    }
    if (!defined('ESSL_DRIVER')) {
        throw new RuntimeException('ESSL_DRIVER is missing.');
    }

    if (ESSL_DRIVER === 'sqlsrv') {
        $host = ESSL_HOST;
        $port = defined('ESSL_PORT') ? ESSL_PORT : '';
        $server = $host . ($port !== '' ? ',' . $port : '');
        $dsn = 'sqlsrv:Server=' . $server . ';Database=' . ESSL_DATABASE . ';TrustServerCertificate=1';
        return new PDO($dsn, ESSL_USERNAME, ESSL_PASSWORD, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    if (ESSL_DRIVER === 'oracle') {
        $dsn = 'oci:dbname=//' . ESSL_HOST . ':' . ESSL_PORT . '/' . ESSL_ORACLE_SERVICE . ';charset=AL32UTF8';
        return new PDO($dsn, ESSL_USERNAME, ESSL_PASSWORD, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    throw new RuntimeException('Unsupported eSSL database driver. Use sqlsrv or oracle.');
}

function essl_identifier($name): string {
    if (!is_string($name) || !preg_match('/^[A-Za-z][A-Za-z0-9_$#]*$/', $name)) {
        throw new RuntimeException('Invalid SQL identifier in eSSL configuration.');
    }
    return $name;
}

/** Return SQL Server tables available for the requested month range. */
function essl_sqlsrv_log_tables(PDO $pdo, string $from, string $to): array {
    $schema = defined('ESSL_SCHEMA') ? essl_identifier(ESSL_SCHEMA) : 'dbo';
    $base = defined('ESSL_TABLE') ? essl_identifier(ESSL_TABLE) : 'DeviceLogs';

    $start = new DateTimeImmutable($from);
    $end = new DateTimeImmutable($to);
    if ($start > $end) {
        throw new RuntimeException('The start date must not be after the end date.');
    }

    // Build only exact, validated monthly names for months in the selected range.
    $wanted = [$base];
    $month = $start->modify('first day of this month');
    $lastMonth = $end->modify('first day of this month');
    while ($month <= $lastMonth) {
        $wanted[] = $base . '_' . $month->format('m_Y');
        $month = $month->modify('+1 month');
    }

    $sql = "SELECT t.name
            FROM sys.tables AS t
            INNER JOIN sys.schemas AS s ON s.schema_id = t.schema_id
            WHERE s.name = ?";
    $st = $pdo->prepare($sql);
    $st->execute([$schema]);
    $available = array_flip($st->fetchAll(PDO::FETCH_COLUMN));

    return array_values(array_filter(array_unique($wanted), function ($table) use ($available) {
        return isset($available[$table]);
    }));
}

/**
 * Fetch punch logs. source_id is prefixed with its table name so monthly
 * tables whose identity counters restart cannot collide in SFCMS deduplication.
 */
function essl_fetch_logs(string $from, string $to, int $limit = 5000): array {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        throw new RuntimeException('Dates must use YYYY-MM-DD format.');
    }
    if ($from > $to) {
        throw new RuntimeException('The start date must not be after the end date.');
    }
    $limit = max(1, min(50000, $limit));

    $pdo = essl_pdo();
    $schema = essl_identifier(ESSL_SCHEMA);
    $base = essl_identifier(ESSL_TABLE);
    $id = essl_identifier(ESSL_ID_COLUMN);
    $dev = essl_identifier(ESSL_DEVICE_COLUMN);
    $uid = essl_identifier(ESSL_USER_COLUMN);
    $dt = essl_identifier(ESSL_DATETIME_COLUMN);

    if (ESSL_DRIVER === 'sqlsrv') {
        $tables = essl_sqlsrv_log_tables($pdo, $from, $to);
        if (!$tables) {
            throw new RuntimeException(
                'No eSSL log table found for schema ' . $schema .
                '. Expected ' . $base . ' or monthly tables such as ' . $base . '_12_2026.'
            );
        }

        $all = [];
        foreach ($tables as $table) {
            $table = essl_identifier($table);
            $sql = "SELECT TOP (" . (int)$limit . ")
                        CAST([$id] AS varchar(100)) AS source_id,
                        CAST([$dev] AS varchar(100)) AS device_id,
                        CAST([$uid] AS varchar(100)) AS student_id,
                        [$dt] AS punch_at
                    FROM [$schema].[$table]
                    WHERE [$dt] >= ? AND [$dt] < DATEADD(day, 1, ?)
                    ORDER BY [$dt] ASC, [$id] ASC";
            $st = $pdo->prepare($sql);
            $st->execute([$from, $to]);

            foreach ($st->fetchAll() as $row) {
                $row['source_id'] = $table . ':' . (string)$row['source_id'];
                $all[] = $row;
            }
        }

        usort($all, function ($a, $b) {
            $ta = is_object($a['punch_at']) && $a['punch_at'] instanceof DateTimeInterface
                ? $a['punch_at']->getTimestamp() : strtotime((string)$a['punch_at']);
            $tb = is_object($b['punch_at']) && $b['punch_at'] instanceof DateTimeInterface
                ? $b['punch_at']->getTimestamp() : strtotime((string)$b['punch_at']);
            return ($ta <=> $tb) ?: strcmp((string)$a['source_id'], (string)$b['source_id']);
        });

        return array_slice($all, 0, $limit);
    }

    // Retain the existing Oracle single-table behaviour.
    if (ESSL_DRIVER === 'oracle') {
        $sql = "SELECT $id AS source_id, $dev AS device_id, $uid AS student_id, $dt AS punch_at
                FROM $schema.$base
                WHERE $dt >= TO_DATE(:d1,'YYYY-MM-DD')
                  AND $dt < TO_DATE(:d2,'YYYY-MM-DD') + 1
                ORDER BY $id FETCH FIRST " . (int)$limit . " ROWS ONLY";
        $st = $pdo->prepare($sql);
        $st->execute([':d1' => $from, ':d2' => $to]);
        return $st->fetchAll();
    }

    throw new RuntimeException('Unsupported eSSL database driver.');
}
