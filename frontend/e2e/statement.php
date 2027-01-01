<?php

/**
 * Draws a made-up SBI statement of today. It runs inside the API image, which has Laravel but not the tests:
 * docker run --rm --entrypoint php -v ./backend/tests/Support:/support:ro -v ./frontend/e2e:/e2e:ro <api image> /e2e/statement.php
 */
require '/app/vendor/autoload.php';
require '/support/StatementPdf.php';

$today = date('d/m/Y');

echo Tests\Support\StatementPdf::sbi([
    [$today, $today, 'SALARY SAMPLE COMPANY', null, '50,000.00', '60,000.00'],
    [$today, $today, 'UPI/DR/1234/SAMPLE CAFE', '250.00', null, '59,750.00'],
    [$today, $today, 'UPI/DR/1235/SAMPLE FUEL', '500.00', null, '59,250.00'],
]);
