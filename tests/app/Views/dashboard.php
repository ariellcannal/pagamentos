<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sandbox CANNAL Gateways</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/dashboard_2.css">
</head>
<body>
    <div class="app-container">
        <aside class="app-sidebar" aria-label="Navegação principal">
            <a class="sidebar-brand" href="/" aria-label="CANNAL Gateways - início">
                <span class="sidebar-brand-mark" aria-hidden="true">C</span>
                <span class="sidebar-brand-copy">
                    <strong>CANNAL</strong>
                    <small>GATEWAYS</small>
                </span>
            </a>
            <div class="sidebar-divider"></div>
            <p class="sidebar-caption">GATEWAYS</p>
            <nav class="bank-tabs" aria-label="Selecione o gateway">
                <button class="bank-tab active" type="button" data-bank="stone">
                    <span>Stone</span>
                </button>
                <button class="bank-tab" type="button" data-bank="asaas">
                    <span>Asaas</span>
                </button>
                <button class="bank-tab" type="button" data-bank="c6">
                    <span>C6 Bank</span>
                </button>
                <button class="bank-tab" type="button" data-bank="inter">
                    <span>Inter</span>
                </button>
            </nav>
            <div class="sidebar-footer">
                <span class="sidebar-status" aria-hidden="true"></span>
                <span>Ambiente isolado</span>
            </div>
        </aside>

        <div class="app-main">
            <header class="app-header">
                <div class="header-content">
                    <p class="header-eyebrow">ÁREA DE DESENVOLVIMENTO</p>
                    <h1>Sandbox CANNAL Gateways</h1>
                    <p class="subtitle">Teste suas integrações de pagamento com payloads reais e mockados</p>
                </div>
                <span class="environment-badge"><span aria-hidden="true"></span> DEVELOPMENT</span>
            </header>

            <!-- Bank Panels Container (populated by JavaScript) -->
            <main class="bank-panels" id="bank-panels"></main>

            <!-- Toast Notification -->
            <div id="toast-notification" class="toast hidden"></div>

        <!-- Modal de Detalhes da Cobrança -->
        <div id="modal-cobranca" class="modal hidden" role="dialog" aria-labelledby="modal-title" aria-hidden="true">
            <div class="modal-overlay" id="modal-overlay"></div>
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="modal-title">Detalhes da Cobrança</h2>
                    <button class="modal-close" id="modal-close" type="button" aria-label="Fechar modal">✕</button>
                </div>

                <div class="modal-tabs">
                    <button class="modal-tab-btn active" data-tab="payload-request">📤 Requisição</button>
                    <button class="modal-tab-btn" data-tab="payload-response">📥 Resposta</button>
                    <button class="modal-tab-btn" data-tab="payload-lib">📚 Resposta Lib</button>
                </div>

                <div class="modal-body">
                    <div class="modal-tab-content active" data-tab="payload-request">
                        <div class="json-viewer">
                            <button class="btn-copy-json" type="button" title="Copiar JSON">📋 Copiar</button>
                            <pre id="modal-request-content">-</pre>
                        </div>
                    </div>

                    <div class="modal-tab-content" data-tab="payload-response">
                        <div class="json-viewer">
                            <button class="btn-copy-json" type="button" title="Copiar JSON">📋 Copiar</button>
                            <pre id="modal-response-content">-</pre>
                        </div>
                    </div>

                    <div class="modal-tab-content" data-tab="payload-lib">
                        <div class="json-viewer">
                            <button class="btn-copy-json" type="button" title="Copiar JSON">📋 Copiar</button>
                            <pre id="modal-lib-content">-</pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Detalhes do Webhook -->
        <div id="modal-webhook" class="modal hidden" role="dialog" aria-labelledby="modal-webhook-title" aria-hidden="true">
            <div class="modal-overlay" id="modal-webhook-overlay"></div>
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="modal-webhook-title">Detalhes do Webhook</h2>
                    <button class="modal-close" id="modal-webhook-close" type="button" aria-label="Fechar modal">✕</button>
                </div>

                <div class="modal-tabs">
                    <button class="modal-tab-btn active" data-tab="wh-payload">📨 Payload Recebido</button>
                    <button class="modal-tab-btn" data-tab="wh-resultado">📋 Resultado</button>
                </div>

                <div class="modal-body">
                    <div class="modal-tab-content active" data-tab="wh-payload">
                        <div class="json-viewer">
                            <button class="btn-copy-json" type="button" title="Copiar JSON">📋 Copiar</button>
                            <pre id="modal-wh-payload-content">-</pre>
                        </div>
                    </div>

                    <div class="modal-tab-content" data-tab="wh-resultado">
                        <div class="json-viewer">
                            <button class="btn-copy-json" type="button" title="Copiar JSON">📋 Copiar</button>
                            <pre id="modal-wh-resultado-content">-</pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal: Visualizar Cobrança (API) -->
        <div id="modal-api-view" class="modal hidden" role="dialog" aria-hidden="true">
            <div class="modal-overlay"></div>
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="modal-api-view-title">Cobrança</h2>
                    <button class="modal-close modal-api-view-close" type="button">✕</button>
                </div>
                <div class="modal-body">
                    <div class="json-viewer">
                        <button class="btn-copy-json" type="button">📋 Copiar</button>
                        <pre id="modal-api-view-content">-</pre>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal: Estornar Cobrança -->
        <div id="modal-estorno" class="modal hidden" role="dialog" aria-hidden="true">
            <div class="modal-overlay"></div>
            <div class="modal-content modal-content--sm">
                <div class="modal-header">
                    <h2>Estornar Cobrança</h2>
                    <button class="modal-close modal-estorno-close" type="button">✕</button>
                </div>
                <div class="modal-body">
                    <div class="form-group" style="margin-bottom:1rem">
                        <label>Tipo de estorno</label>
                        <select id="estorno-tipo" class="form-control">
                            <option value="total">Total</option>
                            <option value="parcial">Parcial</option>
                        </select>
                    </div>
                    <div id="estorno-valor-group" class="form-group hidden" style="margin-bottom:1rem">
                        <label>Valor a estornar (R$)</label>
                        <input type="number" id="estorno-valor" step="0.01" min="0.01" placeholder="0.00" class="form-control">
                    </div>
                    <div class="form-actions">
                        <button id="btn-confirmar-estorno" class="btn btn-primary">↩️ Confirmar Estorno</button>
                        <button class="btn btn-secondary modal-estorno-close">Cancelar</button>
                    </div>
                    <div id="estorno-result" class="hidden" style="margin-top:1rem"></div>
                </div>
            </div>
        </div>

        <!-- Modal: Alterar Cobrança -->
        <div id="modal-alterar" class="modal hidden" role="dialog" aria-hidden="true">
            <div class="modal-overlay"></div>
            <div class="modal-content modal-content--sm">
                <div class="modal-header">
                    <h2 id="modal-alterar-title">Alterar Cobrança</h2>
                    <button class="modal-close modal-alterar-close" type="button">✕</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="alterar-banco">
                    <input type="hidden" id="alterar-id">
                    <div class="form-group" style="margin-bottom:1rem">
                        <label>Novo vencimento (YYYY-MM-DD)</label>
                        <input type="date" id="alterar-vencimento" class="form-control">
                    </div>
                    <div class="form-group" style="margin-bottom:1rem">
                        <label>Novo valor (R$)</label>
                        <input type="number" id="alterar-valor" step="0.01" min="0.01" placeholder="0.00" class="form-control">
                    </div>
                    <div class="form-group" style="margin-bottom:1rem">
                        <label>Descrição</label>
                        <input type="text" id="alterar-descricao" class="form-control" placeholder="Opcional">
                    </div>
                    <div class="form-actions">
                        <button id="btn-confirmar-alterar" class="btn btn-primary">✏️ Salvar Alteração</button>
                        <button class="btn btn-secondary modal-alterar-close">Cancelar</button>
                    </div>
                    <div id="alterar-result" class="hidden" style="margin-top:1rem"></div>
                </div>
            </div>
        </div>
        </div>
    </div>

    <!-- Pass historical data to JavaScript -->
    <script>
        window.historicosData = {
            cobrancas: <?= json_encode($cobrancas ?? [], JSON_UNESCAPED_UNICODE) ?>,
            cobrancasWebhook: <?= json_encode($cobrancasWebhook ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
            webhooks: <?= json_encode($webhooks ?? [], JSON_UNESCAPED_UNICODE) ?>
        };
    </script>

    <script src="/assets/dashboard_2.js"></script>
</body>
</html>
