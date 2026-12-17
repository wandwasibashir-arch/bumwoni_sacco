<?php

declare(strict_types=1);

use App\Helpers\Database;
use App\Services\InterestAccrualService;

require dirname(__DIR__) . '/bootstrap/app.php';

try {
    $loanId = isset($argv[1]) ? (int) $argv[1] : 2;
    $asOfDate = $argv[2] ?? '2027-01-16';

    if ($loanId < 1) {
        throw new RuntimeException('Invalid loan ID.');
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $asOfDate);

    if (!$date || $date->format('Y-m-d') !== $asOfDate) {
        throw new RuntimeException(
            'Date must use YYYY-MM-DD format.'
        );
    }

    $db = Database::connection();

    $service = new InterestAccrualService($db);

    if (!method_exists($service, 'previewLoan')) {
        throw new RuntimeException(
            'previewLoan() is missing from InterestAccrualService. ' .
            'The read-only preview version must be installed first.'
        );
    }

    /*
     * Start a read-only MySQL transaction.
     * Even if the preview method accidentally attempts a database write,
     * MySQL should reject it.
     */
    $db->exec('SET TRANSACTION READ ONLY');
    $db->beginTransaction();

    try {
        $result = $service->previewLoan($loanId, $asOfDate);

        // Always roll back: this test must not save anything.
        $db->rollBack();

    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        throw $exception;
    }

    echo PHP_EOL;
    echo "BUMWONI SACCO - INTEREST PREVIEW";
    echo PHP_EOL;
    echo str_repeat('=', 45);
    echo PHP_EOL;
    echo "Loan ID: {$loanId}";
    echo PHP_EOL;
    echo "Preview date: {$asOfDate}";
    echo PHP_EOL;
    echo "Database transaction: ROLLED BACK (READ ONLY)";
    echo PHP_EOL;
    echo str_repeat('-', 45);
    echo PHP_EOL;

    echo json_encode(
        $result,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
    );

    echo PHP_EOL . PHP_EOL;

} catch (Throwable $exception) {
    fwrite(
        STDERR,
        PHP_EOL . 'PREVIEW FAILED: ' .
        $exception->getMessage() .
        PHP_EOL . PHP_EOL
    );

    exit(1);
}
