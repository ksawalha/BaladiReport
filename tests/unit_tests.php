<?php
/**
 * Basic PHP unit tests and static red-flag checks for BaladiReport.
 * Run with: php tests/unit_tests.php
 */

$rootDir = dirname(__DIR__);
$passed = 0;
$failed = 0;

function runTest(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "[PASS] $name\n";
    } catch (Throwable $e) {
        $failed++;
        echo "[FAIL] $name: " . $e->getMessage() . "\n";
    }
}

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function assertSameValue(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        $prefix = $message !== '' ? "$message: " : '';
        throw new RuntimeException(
            $prefix . 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
        );
    }
}

// Mirror of signup validation logic in signup.php (lines 15-27).
function validateSignupInput(
    string $firstName,
    string $lastName,
    string $email,
    string $password,
    string $confirmPassword
): string {
    if ($firstName === '' || $lastName === '' || $email === '' || $password === '' || $confirmPassword === '') {
        return 'Please fill in all fields.';
    }
    if (strlen($password) < 8) {
        return 'Your password must be at least 8 characters long.';
    }
    if ($password !== $confirmPassword) {
        return 'Passwords do not match.';
    }
    return '';
}

// Mirror of status CSS & timeline logic in myreports.php, admin.php, and admin-report.php.
function computeReportStatusView(string $status): array
{
    $statusCSS = $status === 'In Progress' ? 'progress' : strtolower($status);
    $reviewCSS = '';
    $reviewText = 'Awaiting admin';
    $resolvedCSS = '';
    $resolvedText = 'Not yet';

    if ($status === 'In Progress') {
        $reviewCSS = 'is-complete';
        $reviewText = 'Work in progress';
    }
    if ($status === 'Resolved') {
        $reviewCSS = 'is-complete';
        $reviewText = 'Reviewed';
        $resolvedCSS = 'is-complete';
        $resolvedText = 'Resolved';
    }

    return [
        'statusCSS' => $statusCSS,
        'reviewCSS' => $reviewCSS,
        'reviewText' => $reviewText,
        'resolvedCSS' => $resolvedCSS,
        'resolvedText' => $resolvedText,
    ];
}

echo "=== 1. PHP Syntax Lint Tests ===\n";
$phpFiles = glob($rootDir . DIRECTORY_SEPARATOR . '*.php') ?: [];
sort($phpFiles);
foreach ($phpFiles as $file) {
    $base = basename($file);
    runTest("Syntax check: $base", function () use ($file): void {
        $output = [];
        $code = 0;
        exec('php -l ' . escapeshellarg($file) . ' 2>&1', $output, $code);
        assertSameValue(0, $code, implode(' | ', $output));
    });
}

echo "\n=== 2. Auth Validation, Password Hashing & Status Logic Unit Tests ===\n";
runTest('Signup validation rejects empty fields', function (): void {
    assertSameValue('Please fill in all fields.', validateSignupInput('', 'Doe', 'a@b.com', '12345678', '12345678'));
    assertSameValue('Please fill in all fields.', validateSignupInput('Jane', 'Doe', '', '12345678', '12345678'));
});

runTest('Signup validation rejects passwords shorter than 8 characters', function (): void {
    assertSameValue(
        'Your password must be at least 8 characters long.',
        validateSignupInput('Jane', 'Doe', 'a@b.com', '1234567', '1234567')
    );
});

runTest('Signup validation rejects mismatched passwords', function (): void {
    assertSameValue(
        'Passwords do not match.',
        validateSignupInput('Jane', 'Doe', 'a@b.com', 'password1', 'password2')
    );
});

runTest('Signup validation accepts valid input', function (): void {
    assertSameValue('', validateSignupInput('Jane', 'Doe', 'a@b.com', 'password1', 'password1'));
});

runTest('Password hashing and verification matches signin.php/signup.php', function (): void {
    $hash = password_hash('SecretPass123', PASSWORD_DEFAULT);
    assertTrue(password_verify('SecretPass123', $hash), 'Valid password should verify');
    assertTrue(!password_verify('WrongPass123', $hash), 'Invalid password should fail verification');
});

runTest('Report status CSS and timeline mapping for Pending / In Progress / Resolved', function (): void {
    $pending = computeReportStatusView('Pending');
    assertSameValue('pending', $pending['statusCSS']);
    assertSameValue('', $pending['reviewCSS']);
    assertSameValue('', $pending['resolvedCSS']);

    $inProgress = computeReportStatusView('In Progress');
    assertSameValue('progress', $inProgress['statusCSS']);
    assertSameValue('is-complete', $inProgress['reviewCSS']);
    assertSameValue('', $inProgress['resolvedCSS']);

    $resolved = computeReportStatusView('Resolved');
    assertSameValue('resolved', $resolved['statusCSS']);
    assertSameValue('is-complete', $resolved['reviewCSS']);
    assertSameValue('is-complete', $resolved['resolvedCSS']);
});

echo "\n=== 3. Session / Redirect Behavior Tests (Isolated CLI) ===\n";
runTest('signout.php runs cleanly and exits without fatal errors', function () use ($rootDir): void {
    $script = 'chdir(' . var_export($rootDir, true) . '); ob_start(); require \'signout.php\'; ob_end_clean();';
    $cmd = 'php -r ' . escapeshellarg($script) . ' 2>&1';
    $output = [];
    $code = 0;
    exec($cmd, $output, $code);
    assertSameValue(0, $code, implode(' | ', $output));
});

runTest('signin.php exits early when $_SESSION["user_id"] is already set', function () use ($rootDir): void {
    $script = 'chdir(' . var_export($rootDir, true) . '); '
        . 'session_start(); $_SESSION[\'user_id\'] = 1; '
        . 'ob_start(); include \'signin.php\'; $out = ob_get_clean(); '
        . 'if ($out !== \'\') { fwrite(STDERR, \'Unexpected HTML output\'); exit(2); }';
    $cmd = 'php -r ' . escapeshellarg($script) . ' 2>&1';
    $output = [];
    $code = 0;
    exec($cmd, $output, $code);
    assertSameValue(0, $code, implode(' | ', $output));
});

echo "\n=== 4. Red-Flag Checks (Things That Will Break at Runtime) ===\n";
runTest('Required PHP extensions/functions used by code are loaded (mysqli, curl, fileinfo)', function (): void {
    $missing = [];
    foreach (['mysqli_connect', 'curl_init', 'mime_content_type'] as $fn) {
        if (!function_exists($fn)) {
            $missing[] = $fn;
        }
    }
    assertTrue($missing === [], 'Missing functions (disabled extensions in php.ini): ' . implode(', ', $missing));
});

runTest('All local href and header("Location: ...") targets exist on disk', function () use ($phpFiles, $rootDir): void {
    $broken = [];
    foreach ($phpFiles as $file) {
        $base = basename($file);
        $content = file_get_contents($file);
        if ($content === false) {
            continue;
        }
        if (preg_match_all('/(?:Location:\s*|href=["\'])([^"\'\s\?>#]+?\.(?:php|html))/i', $content, $matches)) {
            foreach ($matches[1] as $target) {
                if (str_starts_with($target, 'http://') || str_starts_with($target, 'https://')) {
                    continue;
                }
                if (!file_exists($rootDir . DIRECTORY_SEPARATOR . $target)) {
                    $broken[] = "$base -> $target";
                }
            }
        }
    }
    assertTrue($broken === [], 'Broken local targets: ' . implode(', ', array_unique($broken)));
});

runTest('Users table column name is consistent across queries (full_name vs name)', function () use ($rootDir): void {
    $signin = file_get_contents($rootDir . '/signin.php') ?: '';
    $admin = file_get_contents($rootDir . '/admin.php') ?: '';
    $usesFullName = str_contains($signin, 'full_name');
    $usesUsersDotName = str_contains($admin, 'users.name');
    assertTrue(
        !($usesFullName && $usesUsersDotName),
        'signin.php/signup.php use users.full_name while admin.php/admin-report.php use users.name'
    );
});

runTest('Report table column names are consistent across queries (image_url/photo, admin_note/note, created_at/date)', function () use ($rootDir): void {
    $submit = file_get_contents($rootDir . '/submitreport.php') ?: '';
    $index = file_get_contents($rootDir . '/index.php') ?: '';
    $adminReport = file_get_contents($rootDir . '/admin-report.php') ?: '';
    $myReports = file_get_contents($rootDir . '/myreports.php') ?: '';

    $mismatches = [];
    if (str_contains($submit, 'image_url') && (str_contains($index, "['photo']") || str_contains($adminReport, "['photo']"))) {
        $mismatches[] = 'submitreport.php inserts image_url, while index.php/admin-report.php read $row["photo"]';
    }
    if (str_contains($submit, 'admin_note') && (str_contains($adminReport, "note = ") || str_contains($adminReport, "['note']"))) {
        $mismatches[] = 'submitreport.php inserts admin_note, while admin-report.php uses note';
    }
    if (str_contains($myReports, "['created_at']") && str_contains($myReports, "['date']")) {
        $mismatches[] = 'myreports.php selects created_at on line 211 but reads $row["date"] on line 50';
    }
    assertTrue($mismatches === [], implode('; ', $mismatches));
});

echo "\nSummary: $passed passed, $failed failed.\n";
exit($failed > 0 ? 1 : 0);
