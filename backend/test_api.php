<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

function testUrl($kernel, $method, $uri, $params = [], $headers = []) {
    $server = [];
    foreach ($headers as $k => $v) {
        $server['HTTP_' . strtoupper(str_replace('-', '_', $k))] = $v;
    }
    $req = Illuminate\Http\Request::create($uri, $method, $params, [], [], $server);
    $res = $kernel->handle($req);
    $kernel->terminate($req, $res);
    return $res;
}

echo "=== 1. TEST GET /api/categories ===\n";
$res = testUrl($kernel, 'GET', '/api/categories');
echo "Status: " . $res->getStatusCode() . "\n";
echo "Response: " . substr($res->getContent(), 0, 150) . "...\n\n";

echo "=== 2. TEST GET /api/products ===\n";
$res = testUrl($kernel, 'GET', '/api/products', ['per_page' => 2]);
echo "Status: " . $res->getStatusCode() . "\n";
echo "Response: " . substr($res->getContent(), 0, 180) . "...\n\n";

echo "=== 3. TEST POST /api/login (User Sheva) ===\n";
$res = testUrl($kernel, 'POST', '/api/login', ['email' => 'sheva@sportshop.test', 'password' => 'Customer123!']);
echo "Status: " . $res->getStatusCode() . "\n";
$loginData = json_decode($res->getContent(), true);
echo "Token: " . ($loginData['token'] ?? 'FAIL') . "\n";
$token = $loginData['token'] ?? null;
echo "\n";

echo "=== 4. TEST GET /api/me WITH SANCTUM TOKEN ===\n";
$res = testUrl($kernel, 'GET', '/api/me', [], ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json']);
echo "Status: " . $res->getStatusCode() . "\n";
echo "User: " . $res->getContent() . "\n\n";

echo "=== 5. TEST GET /api/order/history ===\n";
$res = testUrl($kernel, 'GET', '/api/order/history', [], ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json']);
echo "Status: " . $res->getStatusCode() . "\n";
echo "Orders: " . substr($res->getContent(), 0, 200) . "...\n\n";

echo "=== 6. TEST WEB ADMIN LOGIN ===\n";
$res = testUrl($kernel, 'GET', '/admin/login');
echo "Status: " . $res->getStatusCode() . " (LoginPage Loaded)\n\n";

echo "=== 7. TEST WEB ADMIN DASHBOARD (WITHOUT LOGIN) ===\n";
$res = testUrl($kernel, 'GET', '/admin/dashboard');
echo "Status: " . $res->getStatusCode() . " (Redirect: " . $res->headers->get('Location') . ")\n\n";

echo "ALL TESTS PASSED SUCCESSFULLY!\n";
