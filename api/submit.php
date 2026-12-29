<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $body): never {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, ['success' => false, 'message' => 'Method not allowed.']);
}

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$originHost = $origin !== '' ? parse_url($origin, PHP_URL_HOST) : null;
$requestHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
if (!$originHost || strtolower((string)$originHost) !== $requestHost) {
    respond(403, ['success' => false, 'message' => 'Request origin could not be verified.']);
}

if (trim((string)($_POST['website'] ?? '')) !== '') {
    respond(200, ['success' => true]);
}
if (($_POST['consent'] ?? '') !== 'yes') {
    respond(422, ['success' => false, 'message' => 'Consent is required.']);
}

function field(string $key, int $max): string {
    $value = trim((string)($_POST[$key] ?? ''));
    if (strlen($value) > $max) {
        respond(422, ['success' => false, 'message' => 'One or more fields are too long.']);
    }
    return $value;
}

$name = field('fullName', 120);
$email = field('email', 254);
$phone = field('phone', 40);
$address = field('address', 255);
$description = field('description', 5000);
$timeline = field('timeline', 50);
$budget = field('budget', 50);

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{5}(?:-\d{4})?$/', $zip)) {
    respond(422, ['success' => false, 'message' => 'Please check your name, email, and ZIP code.']);
}

$allowedNeeds = ['Kitchen Cabinets', 'Kitchen Countertops', 'Complete Kitchen Redesign', 'Complete Bathroom Redesign'];
$rawNeeds = $_POST['needs'] ?? [];
if (!is_array($rawNeeds)) {
    respond(422, ['success' => false, 'message' => 'Please select a valid service.']);
}
$needs = array_values(array_unique(array_intersect($allowedNeeds, array_map('strval', $rawNeeds))));
if (!$needs) {
    respond(422, ['success' => false, 'message' => 'Please select at least one service.']);
}

$configPath = dirname(__DIR__, 2) . '/private/hostinger-db.php';
if (!is_file($configPath)) {
    respond(500, ['success' => false, 'message' => 'Form storage is not configured yet.']);
}
$config = require $configPath;
if (!is_array($config) || !isset($config['host'], $config['database'], $config['username'], $config['password'])) {
    respond(500, ['success' => false, 'message' => 'Form storage is not configured yet.']);
}

try {
    $dsn = 'mysql:host=' . $config['host'] . ';dbname=' . $config['database'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $statement = $pdo->prepare(
        'INSERT INTO website_inquiries
        (full_name, email, phone, address, preferred_contact, zip_code, city, property_type, services, description, timeline, budget, consent)
        VALUES
        (:full_name, :email, :phone, :address, 'Either', '', '', '', :services, :description, :timeline, '', 1)'
    );
    $statement->execute([
        ':full_name' => $name,
        ':email' => $email,
        ':phone' => $phone,
        ':address' => $address,
        ':services' => implode(', ', $needs),
        ':description' => $description,
        ':timeline' => $timeline,
        ':budget' => $budget,
    ]);
    respond(201, ['success' => true]);
} catch (Throwable $error) {
    error_log('Website enquiry could not be stored.');
    respond(500, ['success' => false, 'message' => 'We could not save your enquiry right now.']);
}
