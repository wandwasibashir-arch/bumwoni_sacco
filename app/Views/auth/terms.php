<?php

declare(strict_types=1);

$appName = 'Bumwoni SACCO';

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Terms and Conditions | <?= $escape($appName) ?></title>

    <style>
        :root {
            --navy: #17324D;
            --blue: #245B8F;
            --teal: #168C8C;
            --light: #F4F6F9;
            --text: #263445;
            --muted: #718096;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 16px;
            background: var(--light);
            color: var(--text);
            font-family: Arial, sans-serif;
            line-height: 1.7;
        }

        .terms-container {
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
            padding: 40px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 12px 40px rgba(23, 50, 77, .08);
        }

        .terms-header {
            text-align: center;
            padding-bottom: 25px;
            margin-bottom: 30px;
            border-bottom: 1px solid #e5eaf0;
        }

        .terms-header img {
            width: 90px;
            height: 90px;
            object-fit: contain;
        }

        .terms-header h1 {
            color: var(--navy);
            font-size: 23px;
            margin: 10px 0 5px;
        }

        .terms-header h2 {
            color: var(--blue);
            font-size: 17px;
            margin: 8px 0;
        }

        .terms-header p {
            color: var(--muted);
            font-size: 13px;
            margin: 5px 0;
        }

        .terms-content h2 {
            color: var(--navy);
            font-size: 17px;
            margin-top: 27px;
            margin-bottom: 8px;
        }

        .terms-content p,
        .terms-content li {
            font-size: 14px;
        }

        .terms-content ul {
            padding-left: 23px;
        }

        .terms-actions {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 35px;
            padding-top: 22px;
            border-top: 1px solid #e5eaf0;
        }

        .terms-actions a {
            display: inline-block;
            padding: 11px 20px;
            border-radius: 7px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .back-button {
            color: var(--blue);
            background: #edf3f8;
        }

        .login-button {
            color: #fff;
            background: var(--navy);
        }

        .login-button:hover {
            background: var(--blue);
        }

        @media (max-width: 600px) {
            .terms-container {
                padding: 25px 20px;
            }

            .terms-header h1 {
                font-size: 19px;
            }
        }
    </style>
</head>

<body>

<div class="terms-container">

    <div class="terms-header">

        <img
            src="/assets/images/logo.png"
            alt="Bumwoni SACCO Logo"
            onerror="this.style.display='none';"
        >

        <h1>BUMWONI CO-OPERATIVE SAVING AND CREDIT SOCIETY LTD</h1>

        <h2>TERMS AND CONDITIONS OF USE</h2>

        <p>Bumwoni SACCO Management System</p>

        <p><strong>Effective Date:</strong> 1st, January 2027</p>

    </div>

    <div class="terms-content">

        <h2>1. Introduction</h2>

        <p>
            These Terms and Conditions govern access to and use of the
            Bumwoni SACCO Management System.
        </p>

        <p>
            The system is an internal management platform designed to
            support membership administration, savings management,
            loan processing, financial transactions, cash management,
            reporting and other authorized SACCO operations.
        </p>

        <p>
            By accessing or using the system, users agree to comply
            with these terms and applicable SACCO policies.
        </p>


        <h2>2. Authorized Access</h2>

        <ul>
            <li>Access is restricted to individuals officially authorized by Bumwoni SACCO.</li>
            <li>Each user must access the system using their individually assigned account.</li>
            <li>Users may only access functions and information permitted by their assigned roles and permissions.</li>
            <li>Users must not attempt to access restricted modules, records or information without authorization.</li>
            <li>The SACCO reserves the right to suspend or revoke access where necessary.</li>
        </ul>


        <h2>3. Account Security and Passwords</h2>

        <ul>
            <li>Users are responsible for maintaining the confidentiality of their login credentials.</li>
            <li>Passwords must not be shared with other individuals.</li>
            <li>Users must log out after completing their work, particularly when using shared computers.</li>
            <li>Users must report suspected unauthorized access, compromised passwords or suspicious activity to the system administrator.</li>
            <li>Users must not attempt to bypass system security controls.</li>
        </ul>


        <h2>4. Data Accuracy and Responsibility</h2>

        <ul>
            <li>Users must ensure that information entered into the system is accurate, complete and genuine.</li>
            <li>Users must verify member details, savings transactions, loan applications, repayments and other financial records before submission.</li>
            <li>Users must not knowingly enter false, misleading or unauthorized information.</li>
            <li>Users are responsible for activities performed using their accounts.</li>
            <li>Errors or suspicious records must be reported promptly through the appropriate SACCO procedures.</li>
        </ul>


        <h2>5. Financial Transactions</h2>

        <ul>
            <li>All deposits, withdrawals, loan disbursements and repayments must follow approved SACCO procedures.</li>
            <li>Users must only perform financial transactions within their assigned authority.</li>
            <li>Users must verify transaction details before confirming financial entries.</li>
            <li>Transaction records and receipts must not be deliberately altered, falsified or concealed.</li>
            <li>Reversals, corrections and adjustments must follow approved authorization procedures.</li>
            <li>Users must not use the system to conduct unauthorized financial activities.</li>
        </ul>


        <h2>6. Privacy and Confidentiality</h2>

        <ul>
            <li>Member personal information, savings balances, loan information, guarantor details and financial records are confidential.</li>
            <li>Users must only access information required for their official responsibilities.</li>
            <li>Users must not disclose, copy, distribute or misuse SACCO information without proper authorization.</li>
            <li>Member information must not be used for personal benefit or unauthorized purposes.</li>
            <li>Users must comply with applicable privacy and data protection requirements and SACCO policies.</li>
        </ul>


        <h2>7. Audit Trails and Monitoring</h2>

        <ul>
            <li>Activities performed within the system may be recorded for security, accountability and audit purposes.</li>
            <li>The SACCO may review system logs, transaction histories and user activities where legitimately required.</li>
            <li>Users must not attempt to delete, manipulate or interfere with audit records.</li>
            <li>Users must cooperate with authorized internal and external audits.</li>
        </ul>


        <h2>8. Prohibited Activities</h2>

        <p>Users must not:</p>

        <ul>
            <li>Share login credentials or use another person's account.</li>
            <li>Access records without authorization.</li>
            <li>Manipulate financial records or transaction histories.</li>
            <li>Create unauthorized users or change permissions without approval.</li>
            <li>Disclose confidential member information.</li>
            <li>Attempt to damage, disrupt or compromise the system.</li>
            <li>Use the system for personal, fraudulent or unlawful activities.</li>
        </ul>


        <h2>9. System Availability and Maintenance</h2>

        <ul>
            <li>The SACCO will make reasonable efforts to maintain the availability and security of the system.</li>
            <li>Access may occasionally be interrupted for maintenance, upgrades, security measures or technical problems.</li>
            <li>Users must report system errors and suspected data inconsistencies promptly.</li>
            <li>Users must follow approved backup and operational procedures where applicable.</li>
        </ul>


        <h2>10. Intellectual Property and Ownership</h2>

        <p>
            The system, its design, configuration, software components
            and associated documentation are subject to applicable
            ownership and licensing arrangements.
        </p>

        <p>
            Users must not copy, distribute, reverse engineer or
            commercially exploit system components without proper
            authorization.
        </p>


        <h2>11. Suspension and Termination of Access</h2>

        <p>
            The SACCO may suspend or terminate a user's access where:
        </p>

        <ul>
            <li>Employment or authorization ends.</li>
            <li>A user violates these terms.</li>
            <li>Unauthorized access or suspicious activity is detected.</li>
            <li>Security or operational requirements necessitate suspension.</li>
        </ul>


        <h2>12. Changes to These Terms</h2>

        <p>
            Bumwoni SACCO may revise these Terms and Conditions when
            operational, security or legal requirements change.
            Users may be notified of significant changes and required
            to acknowledge the updated terms.
        </p>


        <h2>13. Acceptance</h2>

        <p>
            By signing in and using the Bumwoni SACCO Management System,
            users acknowledge that they have read, understood and
            agreed to comply with these Terms and Conditions.
        </p>

        <p>
            These terms govern the use of the management system.
            They do not replace separate SACCO policies, member
            agreements, savings rules or loan agreements.
        </p>

        <p>
            <strong>
                BUMWONI CO-OPERATIVE SAVING AND CREDIT SOCIETY LTD
            </strong><br>
            P.O. BOX 335, Mbale, Uganda.
        </p>

    </div>

    <div class="terms-actions">

        <a href="/login" class="back-button">
            Back to Login
        </a>

        <a href="/login" class="login-button">
            Proceed to Login
        </a>

    </div>

</div>

</body>
</html>
