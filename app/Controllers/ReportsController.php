<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\ReportsService;
use Throwable;

final class ReportsController
{
    private ReportsService $reportsService;

    public function __construct()
    {
        $this->reportsService = new ReportsService();
    }

    /**
     * Reports dashboard and report viewer.
     */
    public function index(): void
    {
        $reports = $this->reportsService->getAvailableReports();

        $selectedType = trim((string) ($_GET['type'] ?? 'overview'));

        if (!isset($reports[$selectedType])) {
            $selectedType = 'overview';
        }

        $fromDate = trim((string) (
            $_GET['from_date'] ?? date('Y-m-01')
        ));

        $toDate = trim((string) (
            $_GET['to_date'] ?? date('Y-m-d')
        ));

        $overview = [];
        $report = null;
        $error = null;

        try {
            $overview = $this->reportsService->getOverview();

            if ($selectedType !== 'overview') {
                $report = $this->reportsService->getReport(
                    $selectedType,
                    $fromDate,
                    $toDate
                );
            }
        } catch (Throwable $e) {
            error_log('Reports module error: ' . $e->getMessage());

            $error = $e instanceof \InvalidArgumentException
                ? $e->getMessage()
                : 'Unable to generate this report. Please check the selected dates and try again.';
        }

        $pageTitle = 'Reports';
        $activePage = 'reports';

        $contentView = BASE_PATH . '/app/Views/reports/index-content.php';

        if (!is_file($contentView)) {
            throw new \RuntimeException(
                'Reports view not found: ' . $contentView
            );
        }

        require BASE_PATH . '/app/Views/layouts/app.php';
    }
}
