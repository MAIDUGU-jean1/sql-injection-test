<?php
declare(strict_types=1);

namespace App\Security;

/**
 * Heuristic suspicious input detector for Application Forensics telemetry.
 * Observes patterns without modifying or breaking normal user requests.
 */
final class InputDetector
{
    /** @var array<string, array<int, string>> */
    private const PATTERNS = [
        'sqli_pattern' => [
            '/(\bunion\b\s+\bselect\b)/i',
            '/(\'\s*(or|and)\s+[\'0-9a-z]+\s*=\s*[\'0-9a-z]+)/i',
            '/(--\s*$|#\s*$)/m',
            '/(\bsleep\s*\(|\bbenchmark\s*\()/i',
        ],
        'xss_pattern' => [
            '/<\s*script\b/i',
            '/\bon(error|load|click|mouseover|focus)\s*=/i',
            '/javascript\s*:/i',
        ],
        'traversal_pattern' => [
            '/(\.\.\/|\.\.\\\\)/',
            '/%2e%2e(%2f|%5c)/i',
        ],
    ];

    /**
     * @param array<string, mixed> $inputs
     * @return array<int, array{category: string, key: string, sample: string}>
     */
    public function inspect(array $inputs): array
    {
        $findings = [];
        foreach ($inputs as $key => $value) {
            if ($key === '_csrf_token' || $key === 'password' || $key === 'password_confirm') {
                continue;
            }
            if (is_array($value)) {
                $value = json_encode($value) ?: '';
            }
            $str = (string) $value;
            if ($str === '') {
                continue;
            }
            foreach (self::PATTERNS as $category => $regexList) {
                foreach ($regexList as $regex) {
                    if (preg_match($regex, $str) === 1) {
                        $findings[] = [
                            'category' => $category,
                            'key' => (string) $key,
                            'sample' => substr($str, 0, 180),
                        ];
                        break;
                    }
                }
            }
        }
        return $findings;
    }
}

