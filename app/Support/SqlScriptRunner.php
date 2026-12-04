<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Splits multi-statement SQL scripts into single statements while respecting
 * SQL quotes and comments, allowing execution when MYSQL_ATTR_MULTI_STATEMENTS is false.
 */
final class SqlScriptRunner
{
    public static function run(string $connection, string $sql): void
    {
        $conn = DB::connection($connection);
        foreach (self::splitStatements($sql) as $statement) {
            $conn->unprepared($statement);
        }
    }

    /**
     * @return string[]
     */
    public static function splitStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $len = strlen($sql);
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;
        $inLineComment = false;
        $inBlockComment = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = $i + 1 < $len ? $sql[$i + 1] : '';

            if ($inLineComment) {
                if ($ch === "\n") {
                    $inLineComment = false;
                }
                continue;
            }

            if ($inBlockComment) {
                if ($ch === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                }
                continue;
            }

            if (!$inSingle && !$inDouble && !$inBacktick) {
                if ($ch === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($sql[$i + 2]))) {
                    $inLineComment = true;
                    $i++;
                    continue;
                }
                if ($ch === '#') {
                    $inLineComment = true;
                    continue;
                }
                if ($ch === '/' && $next === '*') {
                    $inBlockComment = true;
                    $i++;
                    continue;
                }
            }

            if ($ch === "'" && !$inDouble && !$inBacktick) {
                if ($inSingle) {
                    if ($next === "'") {
                        $current .= "''";
                        $i++;
                        continue;
                    }
                    $bs = 0;
                    for ($j = $i - 1; $j >= 0 && $sql[$j] === '\\'; $j--) {
                        $bs++;
                    }
                    if ($bs % 2 === 0) {
                        $inSingle = false;
                    }
                } else {
                    $inSingle = true;
                }
            } elseif ($ch === '"' && !$inSingle && !$inBacktick) {
                $bs = 0;
                for ($j = $i - 1; $j >= 0 && $sql[$j] === '\\'; $j--) {
                    $bs++;
                }
                if ($bs % 2 === 0) {
                    $inDouble = !$inDouble;
                }
            } elseif ($ch === '`' && !$inSingle && !$inDouble) {
                $inBacktick = !$inBacktick;
            }

            if ($ch === ';' && !$inSingle && !$inDouble && !$inBacktick) {
                $trimmed = trim($current);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $current = '';
                continue;
            }

            $current .= $ch;
        }

        $trimmed = trim($current);
        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }

        return $statements;
    }
}

