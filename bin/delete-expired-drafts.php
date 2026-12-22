<?php

declare(strict_types=1);

/**
 * Deletes all drafts older than 2 years. Meant to be run daily by a scheduled task.
 *
 * Usage: php bin/delete-expired-drafts.php [--dry-run]
 */

// the web server can reach this file too, so make sure it only does something on the command line
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$arguments = array_slice($argv, 1);
$dryRun = in_array('--dry-run', $arguments, true);

// don't start deleting things because of a typo in --dry-run
if (array_diff($arguments, ['--dry-run']) !== []) {
    fwrite(STDERR, "Usage: php bin/delete-expired-drafts.php [--dry-run]\n");
    exit(1);
}

chdir(__DIR__ . '/..');
require_once 'bootstrap/boot.php';

$result = dispatch(new App\Draft\Commands\DeleteExpiredDrafts(
    app()->repository,
    new DateTimeImmutable(),
    $dryRun,
));

foreach ($result['expired'] as $id) {
    echo ($dryRun ? 'Would delete ' : 'Deleted ') . $id . PHP_EOL;
}
foreach ($result['undatable'] as $id) {
    echo 'Skipped ' . $id . ' (unknown creation date)' . PHP_EOL;
}

echo sprintf(
    '%d draft(s) %s, %d skipped',
    count($result['expired']),
    $dryRun ? 'would be deleted' : 'deleted',
    count($result['undatable']),
) . PHP_EOL;
