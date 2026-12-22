<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LanguageDirection extends Model
{
    protected $fillable = [
        'name',
    ];

    /**
     * Return all official Master Data language direction labels ordered alphabetically.
     *
     * @return array<int, string>
     */
    public static function masterList(): array
    {
        try {
            return static::orderBy('name', 'asc')->pluck('name')->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Normalize a language direction label for forgiving comparison against legacy free-text values.
     */
    public static function canonicalKey(string $label): string
    {
        $s = mb_strtolower(trim($label));
        $s = str_replace(['–', '—'], '-', $s);
        $s = str_replace('perancis', 'prancis', $s);
        $s = preg_replace('/\s*-\s*/', '-', $s) ?? $s;
        $s = preg_replace('/\s+/', ' ', $s) ?? $s;
        return trim($s);
    }

    /**
     * Match a legacy or standard language_services string against the official Master Data labels.
     * Handles comma-separated, space-separated ("INDONESIA - INGGRIS INGGRIS - INDONESIA"), "dan", "&",
     * uppercase, missing spaces around dashes, and "Perancis"/"Prancis".
     *
     * @return array<int, string> Exact Master Data names found in the string
     */
    public static function matchFromString(?string $raw, ?array $masterNames = null): array
    {
        $text = trim((string) $raw);
        if ($text === '') {
            return [];
        }

        $masters = $masterNames ?? static::masterList();
        if (empty($masters)) {
            return [];
        }

        $normalizedText = static::canonicalKey($text);
        $matched = [];

        // 1. Direct token split match (comma, semicolon, newline, '&', ' dan ')
        $parts = preg_split('/[,;\r\n&]+|\s+dan\s+/i', $text) ?: [];
        $masterMap = [];
        foreach ($masters as $m) {
            $masterMap[static::canonicalKey($m)] = $m;
        }

        foreach ($parts as $part) {
            $key = static::canonicalKey($part);
            if ($key !== '' && isset($masterMap[$key])) {
                $matched[$masterMap[$key]] = true;
            }
        }

        // 2. Substring match on normalized string (catches space-separated legacy entries like "INDONESIA - INGGRIS INGGRIS - INDONESIA")
        foreach ($masters as $m) {
            $mKey = static::canonicalKey($m);
            if ($mKey !== '' && str_contains($normalizedText, $mKey)) {
                $matched[$m] = true;
            }
        }

        return array_keys($matched);
    }

    /**
     * Sanitize an incoming array (or fallback string) of language_services strictly against Master Data.
     *
     * @param mixed $input
     * @return array<int, string>
     */
    public static function filterValidMasterSelection($input): array
    {
        $masters = static::masterList();
        if (empty($masters)) {
            return [];
        }

        if (is_string($input)) {
            return static::matchFromString($input, $masters);
        }

        if (!is_array($input)) {
            return [];
        }

        $masterMap = [];
        foreach ($masters as $m) {
            $masterMap[static::canonicalKey($m)] = $m;
        }

        $selected = [];
        foreach ($input as $item) {
            if (!is_string($item)) {
                continue;
            }
            $key = static::canonicalKey($item);
            if (isset($masterMap[$key])) {
                $selected[$masterMap[$key]] = true;
            }
        }

        return array_keys($selected);
    }
}
