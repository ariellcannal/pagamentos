<?php

declare(strict_types=1);

namespace App\Controllers;

require_once __DIR__ . '/BaseController.php';

use App\Support\Storage;

class DashboardController extends BaseController
{
    public function index()
    {
        $cobrancas = Storage::ultimasCobrancas(20);
        $ultimaExecucao = $_SESSION['sandbox_last_exec'] ?? null;
        $lastFormData = $_SESSION['sandbox_last_form'] ?? null;
        unset($_SESSION['sandbox_last_exec']);
        unset($_SESSION['sandbox_last_form']);

        if (!is_array($lastFormData) && isset($cobrancas[0]['payload_request'])) {
            $decoded = json_decode((string) $cobrancas[0]['payload_request'], true);
            if (is_array($decoded)) {
                $lastFormData = $decoded;
            }
        }

        if (!is_array($lastFormData)) {
            $lastFormData = [];
        }

        return \App\Controllers\view('dashboard', [
            'cobrancas' => $cobrancas,
            'cobrancasWebhook' => Storage::cobrancasParaWebhook(),
            'webhooks' => Storage::ultimosWebhooks(20),
            'ultimaExecucao' => $ultimaExecucao,
            'lastFormData' => $lastFormData,
        ]);
    }
}
