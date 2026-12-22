<?php

declare(strict_types=1);

use App\Controllers\DashboardController;
use App\Controllers\CobrancasController;
use App\Controllers\WebhookController;
use App\Support\Bootstrap;
use App\Support\Storage;

$testsRoot = dirname(__DIR__);
$projectRoot = dirname($testsRoot);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once $projectRoot . '/vendor/autoload.php';
require_once $testsRoot . '/app/Support/Bootstrap.php';
require_once $testsRoot . '/app/Support/Storage.php';
require_once $testsRoot . '/app/Controllers/BaseController.php';
require_once $testsRoot . '/app/Controllers/DashboardController.php';
// CORREÇÃO: Case Sensitivity aplicado no CobrancasController
require_once $testsRoot . '/app/Controllers/CobrancasController.php'; 
require_once $testsRoot . '/app/Controllers/WebhookController.php';

Bootstrap::loadEnv($testsRoot);
Bootstrap::assertDevelopmentOnly();
Storage::init($testsRoot);

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if (str_starts_with($path, '/index.php')) {
    $path = substr($path, strlen('/index.php'));
    $path = $path === '' ? '/' : $path;
}

try {
    if ($method === 'GET' && $path === '/') {
        $controller = new DashboardController();
        echo $controller->index();
        exit;
    }

    if ($method === 'POST' && $path === '/cobrancas/criar') {
        $controller = new CobrancasController();
        echo $controller->criar();
        exit;
    }

    if ($method === 'POST' && $path === '/cobrancas/reprocessar') {
        $controller = new CobrancasController();
        echo $controller->reprocessar();
        exit;
    }

    if ($method === 'GET' && preg_match('#^/cobrancas/ultimaRequisicao/(\d+)$#', $path, $m)) {
        header('Content-Type: application/json; charset=utf-8');
        $controller = new CobrancasController();
        echo $controller->ultimaRequisicao((int) $m[1]);
        exit;
    }

    if ($method === 'GET' && preg_match('#^/cobrancas/ultimaResposta/(\d+)$#', $path, $m)) {
        header('Content-Type: application/json; charset=utf-8');
        $controller = new CobrancasController();
        echo $controller->ultimaResposta((int) $m[1]);
        exit;
    }

    if ($method === 'GET' && preg_match('#^/cobrancas/ultimaRespostaLib/(\d+)$#', $path, $m)) {
        header('Content-Type: application/json; charset=utf-8');
        $controller = new CobrancasController();
        echo $controller->ultimaRespostaLib((int) $m[1]);
        exit;
    }

    if ($method === 'GET' && preg_match('#^/cobrancas/listar/([a-z0-9]+)$#i', $path, $m)) {
        header('Content-Type: application/json; charset=utf-8');
        $controller = new CobrancasController();
        echo $controller->listar($m[1]);
        exit;
    }

    if ($method === 'GET' && preg_match('#^/cobrancas/consultar/([a-z0-9]+)/(.+)$#i', $path, $m)) {
        header('Content-Type: application/json; charset=utf-8');
        $controller = new CobrancasController();
        echo $controller->consultar($m[1], $m[2]);
        exit;
    }

    if ($method === 'POST' && preg_match('#^/cobrancas/cancelar/([a-z0-9]+)/(.+)$#i', $path, $m)) {
        header('Content-Type: application/json; charset=utf-8');
        $controller = new CobrancasController();
        echo $controller->cancelar($m[1], $m[2]);
        exit;
    }

    if ($method === 'POST' && preg_match('#^/cobrancas/estornar/([a-z0-9]+)/(.+)$#i', $path, $m)) {
        header('Content-Type: application/json; charset=utf-8');
        $controller = new CobrancasController();
        echo $controller->estornar($m[1], $m[2]);
        exit;
    }

    if ($method === 'POST' && preg_match('#^/cobrancas/alterar/([a-z0-9]+)/(.+)$#i', $path, $m)) {
        header('Content-Type: application/json; charset=utf-8');
        $controller = new CobrancasController();
        echo $controller->alterar($m[1], $m[2]);
        exit;
    }

    if ($method === 'POST' && $path === '/webhook/receber') {
        header('Content-Type: application/json; charset=utf-8');
        $controller = new WebhookController();
        echo $controller->receber();
        exit;
    }

    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'erro' => 'Rota não encontrada. Verifique se o Routes.php está ativo ou use a rota padrão.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => false,
        'erro' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}