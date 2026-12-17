<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Helpers\Csrf;
use App\Helpers\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Services\LoanSecurityService;
use RuntimeException;
use Throwable;

final class LoanSecurityController
{
    private LoanSecurityService $service;

    private const UPLOAD_DIRECTORY = 'storage/private/loan-securities';

    private const MAX_FILE_SIZE = 5 * 1024 * 1024;

    private const ALLOWED_MIME_TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
    ];

    public function __construct()
    {
        $this->service = new LoanSecurityService();
    }

    /**
     * Get authenticated user ID.
     */
    private function userId(): int
    {
        $user = Session::get('user');

        return (int) (
            (is_array($user) ? ($user['user_id'] ?? 0) : 0)
            ?: Session::get('user_id')
            ?: ($_SESSION['user_id'] ?? 0)
        );
    }

    /**
     * Render application page.
     */
    private function render(
        string $view,
        string $title,
        array $data = []
    ): void {
        extract($data, EXTR_SKIP);

        $pageTitle = $title;
        $activePage = 'loan-securities';

        $contentView = BASE_PATH
            . '/app/Views/'
            . $view
            . '-content.php';

        require BASE_PATH . '/app/Views/layouts/app.php';
    }

    /**
     * Validate POST request and CSRF token.
     */
    private function validatePost(string $redirect): bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            Response::redirect($redirect);
            return false;
        }

        if (!Csrf::verify($_POST['_token'] ?? '')) {
            Session::flash(
                'error',
                'Your session expired. Please try again.'
            );

            Response::redirect($redirect);
            return false;
        }

        return true;
    }

    /**
     * List loan securities.
     */
    public function index(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loan_securities.view');

        $search = trim((string) ($_GET['search'] ?? ''));
        $status = strtoupper(trim((string) ($_GET['status'] ?? '')));
        $loanId = max(0, (int) ($_GET['loan_id'] ?? 0));

        $securities = $this->service->getAll(
            $search,
            $status,
            $loanId
        );

        $this->render(
            'loan-securities/index',
            'Loan Security Management',
            [
                'securities' => $securities,
                'search' => $search,
                'status' => $status,
                'loanId' => $loanId,
            ]
        );
    }

    /**
     * Show registration form.
     */
    public function create(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loan_securities.create');

        $this->render(
            'loan-securities/create',
            'Register Loan Security',
            [
                'loans' => $this->service->getLoans(),
            ]
        );
    }

    /**
     * Register new loan security.
     */
    public function store(): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loan_securities.create');

        if (!$this->validatePost('/loan-securities/create')) {
            return;
        }

        try {
            $userId = $this->userId();

            if ($userId < 1) {
                throw new RuntimeException(
                    'Your login session could not be verified.'
                );
            }

            // LoanSecurityService::create() accepts ONE argument.
            $id = $this->service->create($_POST);

            Session::flash(
                'success',
                'Loan security registered successfully.'
            );

            Response::redirect('/loan-securities/' . $id);
        } catch (Throwable $e) {
            error_log(
                'Loan security creation failed: ' . $e->getMessage()
            );

            Session::flash('error', $e->getMessage());

            Response::redirect('/loan-securities/create');
        }
    }

    /**
     * Display one security record.
     */
    public function show(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loan_securities.view');

        $security = $this->service->getById($id);

        if (!$security) {
            Session::flash(
                'error',
                'Loan security record not found.'
            );

            Response::redirect('/loan-securities');
            return;
        }

        $this->render(
            'loan-securities/show',
            'Loan Security Details',
            [
                'security' => $security,
            ]
        );
    }

    /**
     * Update security information.
     */
    public function update(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loan_securities.update');

        if (!$this->validatePost('/loan-securities/' . $id)) {
            return;
        }

        try {
            $security = $this->service->getById($id);

            if (!$security) {
                throw new RuntimeException(
                    'Loan security record not found.'
                );
            }

            /*
             * The current details form may not submit security_type.
             * Preserve the existing valid enum value if omitted.
             */
            $data = $_POST;

            if (
                !isset($data['security_type'])
                || trim((string) $data['security_type']) === ''
            ) {
                $data['security_type'] = $security['security_type'];
            }

            $this->service->update($id, $data);

            Session::flash(
                'success',
                'Loan security information updated successfully.'
            );
        } catch (Throwable $e) {
            error_log(
                'Loan security update failed: ' . $e->getMessage()
            );

            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/loan-securities/' . $id);
    }

    /**
     * Verify security ownership.
     *
     * Service signature:
     * verify(int $id, int $verifiedBy, string $decision, string $notes)
     */
    public function verify(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loan_securities.verify');

        if (!$this->validatePost('/loan-securities/' . $id)) {
            return;
        }

        try {
            $userId = $this->userId();

            if ($userId < 1) {
                throw new RuntimeException(
                    'Your login session could not be verified.'
                );
            }

            $security = $this->service->getById($id);

            if (!$security) {
                throw new RuntimeException(
                    'Loan security record not found.'
                );
            }

            /*
             * Accept both the corrected form field "decision"
             * and the older form field "ownership_verified".
             */
            $rawDecision = strtoupper(trim((string) (
                $_POST['decision']
                ?? $_POST['ownership_verified']
                ?? $_POST['verification_decision']
                ?? ''
            )));

            $decisionMap = [
                '1'         => 'VERIFIED',
                'TRUE'      => 'VERIFIED',
                'YES'       => 'VERIFIED',
                'VERIFY'    => 'VERIFIED',
                'VERIFIED'  => 'VERIFIED',
                'APPROVE'   => 'VERIFIED',
                'APPROVED'  => 'VERIFIED',

                '0'         => 'REJECTED',
                'FALSE'     => 'REJECTED',
                'NO'        => 'REJECTED',
                'REJECT'    => 'REJECTED',
                'REJECTED'  => 'REJECTED',
            ];

            if (!isset($decisionMap[$rawDecision])) {
                throw new RuntimeException(
                    'Please select a valid verification decision.'
                );
            }

            $decision = $decisionMap[$rawDecision];

            $notes = trim((string) (
                $_POST['verification_notes']
                ?? $_POST['notes']
                ?? ''
            ));

            // Pass a STRING decision, not a Boolean.
            $this->service->verify(
                $id,
                $userId,
                $decision,
                $notes
            );

            Session::flash(
                'success',
                $decision === 'VERIFIED'
                    ? 'Loan security ownership verified successfully.'
                    : 'Loan security ownership rejected successfully.'
            );
        } catch (Throwable $e) {
            error_log(
                'Loan security verification failed: ' . $e->getMessage()
            );

            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/loan-securities/' . $id);
    }

    /**
     * Release security after the secured loan is eligible.
     */
    public function release(int $id): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loan_securities.release');

        if (!$this->validatePost('/loan-securities/' . $id)) {
            return;
        }

        try {
            $userId = $this->userId();

            if ($userId < 1) {
                throw new RuntimeException(
                    'Your login session could not be verified.'
                );
            }

            $this->service->release($id, $userId);

            Session::flash(
                'success',
                'Loan security released successfully.'
            );
        } catch (Throwable $e) {
            error_log(
                'Loan security release failed: ' . $e->getMessage()
            );

            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/loan-securities/' . $id);
    }

    /**
     * Upload supporting security document.
     */
    public function uploadDocument(int $id): void
    {
        AuthMiddleware::handle();

        PermissionMiddleware::handle(
            'loan_securities.documents.manage'
        );

        if (!$this->validatePost('/loan-securities/' . $id)) {
            return;
        }

        $absolutePath = null;

        try {
            $userId = $this->userId();

            if ($userId < 1) {
                throw new RuntimeException(
                    'Your login session could not be verified.'
                );
            }

            $security = $this->service->getById($id);

            if (!$security) {
                throw new RuntimeException(
                    'Loan security record not found.'
                );
            }

            $documentType = trim((string) (
                $_POST['document_type'] ?? ''
            ));

            if ($documentType === '') {
                throw new RuntimeException(
                    'Please enter the document type.'
                );
            }

            if (mb_strlen($documentType) > 80) {
                throw new RuntimeException(
                    'Document type must not exceed 80 characters.'
                );
            }

            if (
                !isset($_FILES['document'])
                || !is_array($_FILES['document'])
            ) {
                throw new RuntimeException(
                    'Please select a document to upload.'
                );
            }

            $file = $_FILES['document'];

            $uploadError = (int) (
                $file['error'] ?? UPLOAD_ERR_NO_FILE
            );

            if ($uploadError !== UPLOAD_ERR_OK) {
                throw new RuntimeException(
                    $this->uploadErrorMessage($uploadError)
                );
            }

            $temporaryPath = (string) ($file['tmp_name'] ?? '');

            if (
                $temporaryPath === ''
                || !is_uploaded_file($temporaryPath)
            ) {
                throw new RuntimeException(
                    'The uploaded file could not be verified.'
                );
            }

            $fileSize = (int) ($file['size'] ?? 0);

            if ($fileSize < 1) {
                throw new RuntimeException(
                    'The selected document is empty.'
                );
            }

            if ($fileSize > self::MAX_FILE_SIZE) {
                throw new RuntimeException(
                    'The document must not exceed 5 MB.'
                );
            }

            $originalFileName = basename(
                (string) ($file['name'] ?? 'document')
            );

            if ($originalFileName === '') {
                $originalFileName = 'document';
            }

            // Detect actual MIME type from file contents.
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($temporaryPath);

            if (
                !is_string($mimeType)
                || !isset(self::ALLOWED_MIME_TYPES[$mimeType])
            ) {
                throw new RuntimeException(
                    'Only PDF, JPEG and PNG documents are allowed.'
                );
            }

            $extension = self::ALLOWED_MIME_TYPES[$mimeType];

            $storedFileName = bin2hex(random_bytes(24))
                . '.'
                . $extension;

            $absoluteDirectory = BASE_PATH
                . DIRECTORY_SEPARATOR
                . str_replace(
                    '/',
                    DIRECTORY_SEPARATOR,
                    self::UPLOAD_DIRECTORY
                );

            if (
                !is_dir($absoluteDirectory)
                && !mkdir($absoluteDirectory, 0750, true)
                && !is_dir($absoluteDirectory)
            ) {
                throw new RuntimeException(
                    'The secure document directory could not be created. Check folder permissions.'
                );
            }

            if (!is_writable($absoluteDirectory)) {
                throw new RuntimeException(
                    'The secure document directory is not writable. Check folder permissions.'
                );
            }

            $absolutePath = $absoluteDirectory
                . DIRECTORY_SEPARATOR
                . $storedFileName;

            if (!move_uploaded_file($temporaryPath, $absolutePath)) {
                throw new RuntimeException(
                    'The uploaded document could not be saved on the server.'
                );
            }

            $storedPath = self::UPLOAD_DIRECTORY
                . '/'
                . $storedFileName;

            /*
             * IMPORTANT:
             * LoanSecurityService::addDocument() expects FIVE arguments.
             * Its file array uses these exact four keys.
             */
            $this->service->addDocument(
                $id,
                [
                    'original_name' => $originalFileName,
                    'stored_name'   => $storedFileName,
                    'mime_type'     => $mimeType,
                    'file_size'     => $fileSize,
                ],
                $documentType,
                $storedPath,
                $userId
            );

            // Database insertion succeeded. Keep the physical file.
            $absolutePath = null;

            Session::flash(
                'success',
                'Security document uploaded successfully.'
            );
        } catch (Throwable $e) {
            // Remove physical file if database insertion failed.
            if ($absolutePath !== null && is_file($absolutePath)) {
                @unlink($absolutePath);
            }

            error_log(
                'Security document upload failed: ' . $e->getMessage()
            );

            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/loan-securities/' . $id);
    }

    /**
     * Translate PHP upload errors.
     */
    private function uploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE,
            UPLOAD_ERR_FORM_SIZE =>
                'The uploaded document exceeds the allowed file size.',

            UPLOAD_ERR_PARTIAL =>
                'The document was only partially uploaded.',

            UPLOAD_ERR_NO_FILE =>
                'Please select a document to upload.',

            UPLOAD_ERR_NO_TMP_DIR =>
                'The server temporary upload directory is missing.',

            UPLOAD_ERR_CANT_WRITE =>
                'The server could not write the uploaded document.',

            UPLOAD_ERR_EXTENSION =>
                'The upload was stopped by a server extension.',

            default =>
                'An unknown document upload error occurred.',
        };
    }

    /**
     * Download a private security document.
     */
    public function downloadDocument(int $documentId): void
    {
        AuthMiddleware::handle();
        PermissionMiddleware::handle('loan_securities.view');

        try {
            $document = $this->service->getDocument($documentId);

            if (!$document) {
                http_response_code(404);
                exit('Document not found.');
            }

            $baseDirectory = realpath(
                BASE_PATH
                . DIRECTORY_SEPARATOR
                . str_replace(
                    '/',
                    DIRECTORY_SEPARATOR,
                    self::UPLOAD_DIRECTORY
                )
            );

            $relativePath = ltrim(
                (string) ($document['storage_path'] ?? ''),
                '/\\'
            );

            $filePath = realpath(
                BASE_PATH
                . DIRECTORY_SEPARATOR
                . str_replace(
                    '/',
                    DIRECTORY_SEPARATOR,
                    $relativePath
                )
            );

            if (
                !$baseDirectory
                || !$filePath
                || !str_starts_with(
                    $filePath,
                    $baseDirectory . DIRECTORY_SEPARATOR
                )
                || !is_file($filePath)
            ) {
                http_response_code(404);
                exit('Document file not found.');
            }

            $mimeType = (string) ($document['mime_type'] ?? '');

            if (
                !in_array(
                    $mimeType,
                    array_keys(self::ALLOWED_MIME_TYPES),
                    true
                )
            ) {
                http_response_code(415);
                exit('Unsupported document type.');
            }

            $downloadName = preg_replace(
                '/[^A-Za-z0-9._-]/',
                '_',
                (string) (
                    $document['original_file_name'] ?? 'document'
                )
            );

            if (
                !is_string($downloadName)
                || $downloadName === ''
            ) {
                $downloadName = 'document';
            }

            header('Content-Type: ' . $mimeType);
            header('Content-Length: ' . (string) filesize($filePath));

            header(
                'Content-Disposition: attachment; filename="'
                . $downloadName
                . '"'
            );

            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: private, no-store, max-age=0');

            readfile($filePath);
            exit;
        } catch (Throwable $e) {
            error_log(
                'Security document download failed: ' . $e->getMessage()
            );

            http_response_code(500);
            exit('The document could not be downloaded.');
        }
    }
}
