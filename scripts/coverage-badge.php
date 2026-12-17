<?php

// Use the project-level Clover count, without counting class or package rows twice.
$report = simplexml_load_file($argv[1] ?? 'coverage/clover.xml', options: LIBXML_NONET);
$metrics = $report ? $report->project->metrics : null;
$total = (int) ($metrics['statements'] ?? 0);
$covered = (int) ($metrics['coveredstatements'] ?? -1);
if ($total < 1 || $covered < 0 || $covered > $total) {
    fwrite(STDERR, "Expected Clover project statement counts.\n");
    exit(1);
}

$percent = number_format(100 * $covered / $total, 1, '.', '').'%';
$badge = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="136" height="20" role="img" aria-label="PHP line coverage: {$percent}">
  <title>PHP line coverage: {$percent}</title>
  <rect width="136" height="20" rx="3" fill="#555"/>
  <path fill="#116b64" d="M85 0h48q3 0 3 3v14q0 3-3 3H85Z"/>
  <g font-family="Verdana,Arial,sans-serif" fill="#fff" font-size="11" text-anchor="middle">
    <text x="42.5" y="14">line coverage</text><text x="110" y="14">{$percent}</text>
  </g>
</svg>
SVG;
if (file_put_contents(__DIR__.'/../docs/images/coverage.svg', $badge."\n") === false) {
    exit(1);
}
