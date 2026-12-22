/* ==========================================
   Dashboard 2.0 - Modern JavaScript Module
   ES6+ with async/await, vanilla JS
   ========================================== */

/**
 * Mock Webhook Payloads Dictionary
 * Contains realistic payload examples for each bank and event
 */
const MOCK_PAYLOADS = {
    stone: {
        'charge.created': {
            id: 'evt_123456789',
            type: 'charge.created',
            created_at: new Date().toISOString(),
            data: {
                object: 'charge',
                id: 'ch_stone_123456',
                amount: 1000,
                currency: 'BRL',
                status: 'pending',
                payment_method: 'boleto',
                created_at: new Date().toISOString()
            }
        },
        'charge.confirmed': {
            id: 'evt_234567890',
            type: 'charge.confirmed',
            created_at: new Date().toISOString(),
            data: {
                object: 'charge',
                id: 'ch_stone_234567',
                amount: 1000,
                currency: 'BRL',
                status: 'paid',
                payment_method: 'pix',
                paid_at: new Date().toISOString(),
                created_at: new Date().toISOString()
            }
        },
        'charge.failed': {
            id: 'evt_345678901',
            type: 'charge.failed',
            created_at: new Date().toISOString(),
            data: {
                object: 'charge',
                id: 'ch_stone_345678',
                amount: 1000,
                currency: 'BRL',
                status: 'failed',
                payment_method: 'credit_card',
                failure_reason: 'insufficient_funds',
                created_at: new Date().toISOString()
            }
        },
        'charge.refunded': {
            id: 'evt_456789012',
            type: 'charge.refunded',
            created_at: new Date().toISOString(),
            data: {
                object: 'charge',
                id: 'ch_stone_456789',
                amount: 1000,
                currency: 'BRL',
                status: 'refunded',
                refunded_amount: 1000,
                refunded_at: new Date().toISOString(),
                created_at: new Date().toISOString()
            }
        }
    },

    asaas: {
        'PAYMENT_CREATED': {
            event: 'PAYMENT_CREATED',
            id: 'evt_asaas_001',
            createdAt: new Date().toISOString(),
            data: {
                object: 'payment',
                id: 'pay_asaas_123456',
                customer: 'cust_asaas_001',
                value: 100.00,
                status: 'PENDING',
                dueDate: new Date(Date.now() + 86400000).toISOString().split('T')[0],
                billingType: 'BOLETO',
                dateCreated: new Date().toISOString()
            }
        },
        'PAYMENT_CONFIRMED': {
            event: 'PAYMENT_CONFIRMED',
            id: 'evt_asaas_002',
            createdAt: new Date().toISOString(),
            data: {
                object: 'payment',
                id: 'pay_asaas_234567',
                customer: 'cust_asaas_001',
                value: 100.00,
                status: 'CONFIRMED',
                confirmedDate: new Date().toISOString(),
                billingType: 'BOLETO',
                dateCreated: new Date().toISOString()
            }
        },
        'PAYMENT_RECEIVED': {
            event: 'PAYMENT_RECEIVED',
            id: 'evt_asaas_003',
            createdAt: new Date().toISOString(),
            data: {
                object: 'payment',
                id: 'pay_asaas_345678',
                customer: 'cust_asaas_001',
                value: 100.00,
                status: 'RECEIVED',
                clientPaymentDate: new Date().toISOString(),
                billingType: 'BOLETO',
                dateCreated: new Date().toISOString()
            }
        },
        'PAYMENT_OVERDUE': {
            event: 'PAYMENT_OVERDUE',
            id: 'evt_asaas_004',
            createdAt: new Date().toISOString(),
            data: {
                object: 'payment',
                id: 'pay_asaas_456789',
                customer: 'cust_asaas_001',
                value: 100.00,
                status: 'OVERDUE',
                dueDate: new Date(Date.now() - 86400000).toISOString().split('T')[0],
                billingType: 'BOLETO',
                dateCreated: new Date().toISOString()
            }
        },
        'PAYMENT_DELETED': {
            event: 'PAYMENT_DELETED',
            id: 'evt_asaas_005',
            createdAt: new Date().toISOString(),
            data: {
                object: 'payment',
                id: 'pay_asaas_567890',
                customer: 'cust_asaas_001',
                value: 100.00,
                status: 'DELETED',
                billingType: 'BOLETO',
                dateCreated: new Date().toISOString()
            }
        }
    },

    c6: {
        'charge.created': {
            id: 'c6_evt_123456',
            type: 'charge.created',
            timestamp: new Date().toISOString(),
            external_reference_id: 'c6_ch_123456',
            status: 'CREATED',
            information: {
                amount: 250000,
                due_date: new Date(Date.now() + 86400000).toISOString().split('T')[0],
                digitable_line: '00190.00009 01234.567890 12345.678901 1 98760000025000',
                payment_type: 'BOLEPIX'
            }
        },
        'charge.approved': {
            id: 'c6_evt_234567',
            type: 'charge.approved',
            timestamp: new Date().toISOString(),
            external_reference_id: 'c6_ch_234567',
            status: 'APPROVED',
            information: {
                amount: 250000,
                paid_at: new Date().toISOString(),
                digitable_line: '00190.00009 01234.567890 12345.678901 1 98760000025000',
                payment_type: 'BOLEPIX'
            }
        },
        'charge.declined': {
            id: 'c6_evt_345678',
            type: 'charge.declined',
            timestamp: new Date().toISOString(),
            external_reference_id: 'c6_ch_345678',
            status: 'DENIED',
            information: {
                amount: 250000,
                payment_type: 'CREDIT'
            }
        }
    },

    inter: {
        'cobranca.criada': {
            id: 'evt_inter_001',
            evento: 'cobranca.criada',
            timestamp: new Date().toISOString(),
            cobranca: {
                codigoSolicitacao: 'inter_cob_123456',
                nossoNumero: '12345678901234567890',
                valorNominal: 500.00,
                situacao: 'ABERTA',
                tipo: 'BOLEPIX',
                dataVencimento: new Date(Date.now() + 86400000).toISOString().split('T')[0],
                linhaDigitavel: '00190.00009 01234.567890 12345.678901 1 98760000025000',
                dataCriacao: new Date().toISOString()
            }
        },
        'cobranca.recebida': {
            id: 'evt_inter_002',
            evento: 'cobranca.recebida',
            timestamp: new Date().toISOString(),
            cobranca: {
                codigoSolicitacao: 'inter_cob_234567',
                nossoNumero: '12345678901234567890',
                valorNominal: 500.00,
                valorTotalRecebido: 500.00,
                situacao: 'RECEBIDO',
                tipo: 'BOLEPIX',
                dataHoraPagamento: new Date().toISOString(),
                linhaDigitavel: '00190.00009 01234.567890 12345.678901 1 98760000025000',
                dataCriacao: new Date().toISOString()
            }
        },
        'cobranca.nao_recebida': {
            id: 'evt_inter_003',
            evento: 'cobranca.nao_recebida',
            timestamp: new Date().toISOString(),
            cobranca: {
                codigoSolicitacao: 'inter_cob_345678',
                nossoNumero: '12345678901234567890',
                valorNominal: 500.00,
                situacao: 'VENCIDO',
                tipo: 'BOLEPIX',
                dataVencimento: new Date(Date.now() - 86400000).toISOString().split('T')[0],
                linhaDigitavel: '00190.00009 01234.567890 12345.678901 1 98760000025000',
                dataCriacao: new Date().toISOString()
            }
        },
        'cobranca.liquidado': {
            id: 'evt_inter_004',
            evento: 'cobranca.liquidado',
            timestamp: new Date().toISOString(),
            cobranca: {
                codigoSolicitacao: 'inter_cob_456789',
                nossoNumero: '12345678901234567890',
                valorNominal: 500.00,
                valorTotalRecebido: 500.00,
                situacao: 'LIQUIDADO',
                tipo: 'BOLEPIX',
                dataHoraPagamento: new Date().toISOString(),
                linhaDigitavel: '00190.00009 01234.567890 12345.678901 1 98760000025000',
                dataCriacao: new Date().toISOString()
            }
        }
    }
};

/**
 * Utility function to escape HTML
 */
function htmlspecialchars(str) {
    if (!str) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(str).replace(/[&<>"']/g, m => map[m]);
}

/**
 * DashboardApp - Main Application Controller
 */
class DashboardApp {
    constructor() {
        this.currentBank = 'stone';
        this.init();
    }

    init() {
        this.cacheDOM();
        this.attachEventListeners();
        this.generateBankPanels();
        this.restoreState();
    }

    cacheDOM() {
        this.bankTabs = document.querySelectorAll('.bank-tab');
        this.bankPanels = document.querySelectorAll('.bank-panel');
        this.subTabs = document.querySelectorAll('.sub-tab');
        this.subSections = document.querySelectorAll('.sub-section');
        this.toastEl = document.getElementById('toast-notification');
        this.bankPanelsContainer = document.getElementById('bank-panels');
        this.webhookSendBtns = document.querySelectorAll('.webhook-send-btn');
        this.reprocessBtns = document.querySelectorAll('.btn-reprocess');
        this.modalEl = document.getElementById('modal-cobranca');
        this.modalOverlay = document.getElementById('modal-overlay');
        this.modalClose = document.getElementById('modal-close');
        this.webhookModalEl = document.getElementById('modal-webhook');
        this.webhookModalClose = document.getElementById('modal-webhook-close');
        document.getElementById('modal-webhook-overlay').addEventListener('click', () => this.closeWebhookModal());
        this.webhookModalClose.addEventListener('click', () => this.closeWebhookModal());
    }

    attachEventListeners() {
        // Save form data to localStorage before submit for state restoration
        document.addEventListener('submit', e => {
            const form = e.target.closest('.form-charge');
            if (!form) return;
            const bank = form.querySelector('[name="banco"]')?.value;
            if (!bank) return;
            const data = {};
            new FormData(form).forEach((v, k) => { data[k] = v; });
            this.lsSet(`form_${bank}`, data);
        });

        // Bank tab switching
        this.bankTabs.forEach(tab => {
            tab.addEventListener('click', (e) => this.switchBankTab(e));
        });

        // Sub-tab switching (delegated after DOM generation)
        document.addEventListener('click', (e) => {
            if (e.target.closest('.sub-tab')) {
                this.switchSubTab(e);
            }
        });

        // Payment type select change
        document.addEventListener('change', (e) => {
            if (e.target.classList.contains('payment-type-select')) {
                this.handlePaymentTypeChange(e);
            }
        });

        // Webhook event select
        document.addEventListener('change', (e) => {
            if (e.target.classList.contains('webhook-event-select')) {
                this.handleWebhookEventSelect(e);
            }
            if (e.target.classList.contains('webhook-record-select')) {
                this.handleWebhookRecordSelect(e);
            }
        });

        // Webhook send button
        document.addEventListener('click', (e) => {
            if (e.target.closest('.webhook-send-btn')) {
                this.sendWebhook(e);
            }
        });

        // Reprocess webhook button
        document.addEventListener('click', (e) => {
            if (e.target.closest('.btn-reprocess')) {
                this.reprocessWebhook(e);
            }
        });

        // Refresh cobrancas-api list
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.btn-reload-cobrancas');
            if (btn) this.loadCobrancasApi(btn.dataset.bank);
        });

        // Estorno modal: show/hide valor field
        document.getElementById('estorno-tipo').addEventListener('change', (e) => {
            document.getElementById('estorno-valor-group').classList.toggle('hidden', e.target.value !== 'parcial');
        });

        // Estorno modal: confirm
        document.getElementById('btn-confirmar-estorno').addEventListener('click', async () => {
            const modal = document.getElementById('modal-estorno');
            const bank  = modal.dataset.bank;
            const id    = modal.dataset.id;
            const tipo  = document.getElementById('estorno-tipo').value;
            const valor = tipo === 'parcial' ? parseFloat(document.getElementById('estorno-valor').value || '0') : 0;
            const resultEl = document.getElementById('estorno-result');
            resultEl.classList.add('hidden');
            try {
                const res  = await fetch(`/index.php/cobrancas/estornar/${bank}/${encodeURIComponent(id)}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ valor })
                });
                const data = await res.json();
                resultEl.innerHTML = data.ok
                    ? `<div class="badge badge-success">✅ Estorno realizado</div>`
                    : `<div class="api-alert" style="margin:0"><strong>Erro:</strong> ${htmlspecialchars(data.erro||'Falha')}<button class="api-alert-copy" onclick="navigator.clipboard?.writeText(this.previousElementSibling.textContent).catch(()=>{});this.textContent='✅'">📋 Copiar</button></div>`;
                resultEl.classList.remove('hidden');
                if (data.ok) this.loadCobrancasApi(bank);
            } catch (ex) {
                resultEl.innerHTML = `<div class="api-alert" style="margin:0"><strong>Erro:</strong> ${htmlspecialchars(ex.message)}</div>`;
                resultEl.classList.remove('hidden');
            }
        });

        // Close api-view modal
        document.addEventListener('click', (e) => {
            if (e.target.closest('.modal-api-view-close') || (e.target.closest('#modal-api-view') && e.target.closest('.modal-overlay'))) {
                const m = document.getElementById('modal-api-view');
                m.classList.add('hidden'); m.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            }
        });

        // Close estorno modal
        document.addEventListener('click', (e) => {
            if (e.target.closest('.modal-estorno-close') || (e.target.closest('#modal-estorno') && e.target.closest('.modal-overlay'))) {
                const m = document.getElementById('modal-estorno');
                m.classList.add('hidden'); m.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            }
        });

        // Alterar modal: confirm
        document.getElementById('btn-confirmar-alterar').addEventListener('click', async () => {
            const bank       = document.getElementById('alterar-banco').value;
            const id         = document.getElementById('alterar-id').value;
            const resultEl   = document.getElementById('alterar-result');
            const body       = { vencimento: document.getElementById('alterar-vencimento').value, valor: document.getElementById('alterar-valor').value, descricao: document.getElementById('alterar-descricao').value };
            resultEl.classList.add('hidden');
            try {
                const res  = await fetch(`/index.php/cobrancas/alterar/${bank}/${encodeURIComponent(id)}`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
                const data = await res.json();
                resultEl.innerHTML = data.ok
                    ? `<div class="badge badge-success">✅ Cobrança alterada</div>`
                    : `<div class="api-alert" style="margin:0"><strong>Erro:</strong> ${htmlspecialchars(data.erro||'Falha')}</div>`;
                resultEl.classList.remove('hidden');
                if (data.ok) this.loadCobrancasApi(bank);
            } catch (ex) {
                resultEl.innerHTML = `<div class="api-alert" style="margin:0"><strong>Erro:</strong> ${htmlspecialchars(ex.message)}</div>`;
                resultEl.classList.remove('hidden');
            }
        });

        // Close alterar modal
        document.addEventListener('click', (e) => {
            if (e.target.closest('.modal-alterar-close') || (e.target.closest('#modal-alterar') && e.target.closest('.modal-overlay'))) {
                const m = document.getElementById('modal-alterar');
                m.classList.add('hidden'); m.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            }
        });

        // Webhook row click (open webhook modal)
        document.addEventListener('click', (e) => {
            const row = e.target.closest('.webhook-row');
            if (row && !e.target.closest('.btn-reprocess')) {
                this.openWebhookModal(row);
            }
        });

        // Charge row click (open modal)
        document.addEventListener('click', (e) => {
            const row = e.target.closest('.cobranca-row');
            if (row) {
                this.openChargeModal(row);
            }
        });

        // Modal close button
        this.modalClose.addEventListener('click', () => this.closeModal());

        // Modal overlay click (close modal)
        this.modalOverlay.addEventListener('click', () => this.closeModal());

        // Modal tab switching
        document.addEventListener('click', (e) => {
            if (e.target.closest('.modal-tab-btn')) {
                this.switchModalTab(e);
            }
        });

        // Copy JSON button
        document.addEventListener('click', (e) => {
            if (e.target.closest('.btn-copy-json')) {
                this.copyJsonToClipboard(e);
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                if (!this.modalEl.classList.contains('hidden')) this.closeModal();
                if (!this.webhookModalEl.classList.contains('hidden')) this.closeWebhookModal();
            }
        });
    }

    lsGet(key, fallback = null) {
        try { const v = localStorage.getItem(key); return v !== null ? JSON.parse(v) : fallback; }
        catch { return fallback; }
    }

    lsSet(key, value) {
        try { localStorage.setItem(key, JSON.stringify(value)); } catch {}
    }

    restoreState() {
        const savedBank = this.lsGet('active_bank');
        if (savedBank) {
            this.bankTabs.forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.bank-panel').forEach(p => p.classList.remove('active'));
            document.querySelector(`.bank-tab[data-bank="${savedBank}"]`)?.classList.add('active');
            document.querySelector(`.bank-panel[data-bank="${savedBank}"]`)?.classList.add('active');
            this.currentBank = savedBank;
        }

        ['stone', 'asaas', 'c6', 'inter'].forEach(bank => {
            const panel = document.querySelector(`.bank-panel[data-bank="${bank}"]`);
            if (!panel) return;

            // Restore active sub-tab
            const savedSubTab = this.lsGet(`active_subtab_${bank}`);
            if (savedSubTab) {
                panel.querySelectorAll('.sub-tab').forEach(t => t.classList.remove('active'));
                panel.querySelectorAll('.sub-section').forEach(s => s.classList.remove('active'));
                panel.querySelector(`.sub-tab[data-section="${savedSubTab}"]`)?.classList.add('active');
                panel.querySelector(`.sub-section[data-section="${savedSubTab}"]`)?.classList.add('active');
            }

            // Restore form values
            const savedForm = this.lsGet(`form_${bank}`);
            if (!savedForm) return;

            Object.entries(savedForm).forEach(([name, value]) => {
                if (name === 'banco') return;
                const field = panel.querySelector(`[name="${name}"]`);
                if (field) field.value = value;
            });

            // Trigger to show/hide card fields based on restored type
            panel.querySelector('.payment-type-select')
                ?.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    /**
     * Generate bank panels dynamically
     */
    generateBankPanels() {
        const banks = [
            { key: 'stone', label: 'Stone' },
            { key: 'asaas', label: 'Asaas' },
            { key: 'c6', label: 'C6 Bank' },
            { key: 'inter', label: 'Inter' }
        ];

        const panels = banks.map((bank, idx) => {
            const isActive = idx === 0 ? 'active' : '';
            return `
                <div class="bank-panel ${isActive}" data-bank="${bank.key}">
                    <div class="sub-tabs">
                        <button class="sub-tab active" data-section="charge">Emitir Cobrança</button>
                        <button class="sub-tab" data-section="webhook">Simular Webhook</button>
                        <button class="sub-tab" data-section="cobrancas-api">💳 Cobranças</button>
                    </div>
                    <div class="sub-sections">
                        ${this.generateChargeSection(bank.key)}
                        ${this.generateWebhookSection(bank.key)}
                        ${this.generateCobrancasApiSection(bank.key)}
                    </div>
                </div>
            `;
        });

        this.bankPanelsContainer.innerHTML = panels.join('');
    }

    /**
     * Generate charge section for a bank
     */
    generateChargeSection(bank) {
        const chargeTypes = {
            stone: ['bolepix', 'pix', 'boleto', 'credit_card_avista', 'credit_card_parcelado', 'debit_card'],
            asaas: ['bolepix', 'pix', 'boleto', 'credit_card_avista'],
            c6: ['bolepix', 'pix', 'credit_card_avista', 'credit_card_parcelado'],
            inter: ['bolepix', 'pix', 'boleto']
        };

        const types = chargeTypes[bank] || [];
        const typeOptions = types.map(t => 
            `<option value="${t}">${this.formatPaymentType(t)}</option>`
        ).join('');

        // Get filtered charge history for this bank
        const historicos = window.historicosData || { cobrancas: [], webhooks: [] };
        const cobrancasFiltered = historicos.cobrancas.filter(c => 
            (c.banco || '').toLowerCase() === bank.toLowerCase()
        );

        return `
            <div class="sub-section active" data-section="charge">
                <form class="form-charge" method="post" action="/index.php/cobrancas/criar">
                    <input type="hidden" name="banco" value="${bank}">
                    
                    <div class="form-grid-main">
                        <div class="form-grid-left-2-3">
                            <div class="card client-card">
                                <h3>👤 Dados do Cliente</h3>
                                <div class="client-columns-inner">
                                    <div class="client-col">
                                        <h4>Contacto</h4>
                                        <div class="form-group">
                                            <label>Nome</label>
                                            <input type="text" name="cliente_nome" value="Cliente ${bank.charAt(0).toUpperCase()}" placeholder="Nome completo" required>
                                        </div>
                                        <div class="form-group">
                                            <label>CPF/CNPJ</label>
                                            <input type="text" name="cliente_cpf" value="11144477735" placeholder="000.000.000-00">
                                        </div>
                                        <div class="form-group">
                                            <label>Email</label>
                                            <input type="email" name="cliente_email" value="cliente@${bank}.test" placeholder="email@example.com" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Celular</label>
                                            <input type="tel" name="cliente_celular" value="11987654321" placeholder="11 98765-4321">
                                        </div>
                                    </div>

                                    <div class="client-col">
                                        <h4>Endereço</h4>
                                        <div class="form-group full-width">
                                            <label>Endereço</label>
                                            <input type="text" name="cliente_endereco" value="Rua Exemplo" placeholder="Rua, Avenida, etc" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Número</label>
                                            <input type="text" name="cliente_numero" value="123" placeholder="123" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Complemento</label>
                                            <input type="text" name="cliente_complemento" value="Apto 456" placeholder="Apto, sala, etc (opcional)">
                                        </div>
                                        <div class="form-group">
                                            <label>CEP</label>
                                            <input type="text" name="cliente_cep" value="01310100" placeholder="00000-000" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Cidade</label>
                                            <input type="text" name="cliente_cidade" value="São Paulo" placeholder="Cidade" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Estado</label>
                                            <input type="text" name="cliente_estado" value="SP" placeholder="SP" maxlength="2" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-grid-right-1-3">
                            <div class="card">
                            <h3>📋 Dados da Cobrança & Pagamento</h3>
                            
                                <h4>Cobrança</h4>
                                <div class="form-group full-width">
                                    <label>ID do Pedido</label>
                                    <input type="text" name="pedido_id" value="ped_${Date.now()}" placeholder="ped_123456">
                                </div>
                                <div class="form-group">
                                    <label>Valor (R$)</label>
                                    <input type="number" name="valor" step="0.01" value="99.99" placeholder="0.00" required>
                                </div>
                                <div class="form-group">
                                    <label>Descrição</label>
                                    <input type="text" name="descricao" value="Teste ${bank}" placeholder="Descrição do pedido">
                                </div>

                                <div class="form-separator-v">
                                    <h4>Pagamento</h4>
                                </div>

                                <div class="form-group full-width">
                                    <label>Forma</label>
                                    <select name="tipo" class="payment-type-select">
                                        ${typeOptions}
                                    </select>
                                </div>

                                <div class="payment-method-group hidden" data-method="credit_card">
                                    <div class="form-group full-width">
                                        <label>Número do Cartão</label>
                                        <input type="text" name="cartao_numero" value="4111111111111111" placeholder="0000 0000 0000 0000">
                                    </div>
                                    <div class="form-group full-width">
                                        <label>Nome do Titular</label>
                                        <input type="text" name="cartao_nome" value="CLIENTE TEST" placeholder="NOME DO TITULAR">
                                    </div>
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label>Validade (MM)</label>
                                            <input type="number" name="cartao_mes" min="1" max="12" value="12" placeholder="MM">
                                        </div>
                                        <div class="form-group">
                                            <label>Validade (AA)</label>
                                            <input type="number" name="cartao_ano" value="30" placeholder="AA">
                                        </div>
                                        <div class="form-group">
                                            <label>CVV</label>
                                            <input type="text" name="cartao_cvv" value="123" placeholder="123">
                                        </div>
                                    </div>
                                    <div class="installments-group hidden" data-method="credit_card_parcelado">
                                        <div class="form-group full-width">
                                            <label>Parcelas</label>
                                            <input type="number" name="parcelas" min="1" max="12" value="1" placeholder="1">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">✅ Emitir Cobrança</button>
                        <button type="reset" class="btn btn-secondary">🔄 Limpar</button>
                    </div>
                </form>

                <!-- Charges History -->
                <div class="history-section">
                    <div class="history-card">
                        <h3>💳 Cobranças Emitidas</h3>
                        ${cobrancasFiltered.length > 0 ? `
                        <div class="table-responsive">
                            <table class="history-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Status</th>
                                        <th>Valor</th>
                                        <th>Forma</th>
                                        <th>Data</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${cobrancasFiltered.map(cobranca => {
                                        const valor = parseFloat(cobranca.valor || 0);
                                        return `
                                        <tr class="cobranca-row" data-id="${htmlspecialchars(cobranca.id || '')}">
                                            <td>${htmlspecialchars(cobranca.operadora_id || cobranca.id || '')}</td>
                                            <td><span class="badge badge-info">${htmlspecialchars(cobranca.status || 'pendente')}</span></td>
                                            <td>R$ ${valor.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                                            <td>${htmlspecialchars(cobranca.forma || '-')}</td>
                                            <td>${htmlspecialchars(this.formatDate(cobranca.created_at))}</td>
                                        </tr>
                                        `;
                                    }).join('')}
                                </tbody>
                            </table>
                        </div>
                        ` : `<div class="empty-state"><p>Nenhuma cobrança neste banco.</p></div>`}
                    </div>
                </div>
            </div>
        `;
    }

    /**
     * Generate webhook simulation section
     */
    generateWebhookSection(bank) {
        const events = Object.keys(MOCK_PAYLOADS[bank] || {});
        const eventOptions = events.map(evt => 
            `<option value="${evt}">${evt}</option>`
        ).join('');

        // Get filtered webhook history for this bank
        const historicos = window.historicosData || { cobrancas: [], webhooks: [] };
        const webhooksFiltered = historicos.webhooks.filter(w => 
            (w.banco || '').toLowerCase() === bank.toLowerCase()
        );

        return `
            <div class="sub-section" data-section="webhook">
                <div class="webhook-builder">
                    <div class="card">
                        <h3>🔔 Simular Webhook</h3>
                        <div class="form-group">
                            <label>Evento</label>
                            <select class="webhook-event-select" data-bank="${bank}">
                                <option value="">-- Selecione um evento --</option>
                                ${eventOptions}
                            </select>
                        </div>
                        <div class="form-group webhook-record-selection hidden">
                            <label>Registro de teste relacionado</label>
                            <select class="webhook-record-select" data-bank="${bank}" disabled>
                                <option value="">Selecione um evento com ID de objeto</option>
                            </select>
                            <small>O ID do objeto será substituído pelo ID da cobrança selecionada.</small>
                        </div>
                    </div>

                    <div class="card">
                        <h3>📝 Payload JSON</h3>
                        <textarea class="webhook-payload" data-bank="${bank}" placeholder='{"evento": "..."}' rows="15"></textarea>
                    </div>

                    <div class="form-actions">
                        <button class="btn btn-primary webhook-send-btn" data-bank="${bank}">🚀 Enviar Webhook</button>
                    </div>

                    <div class="webhook-result hidden"></div>
                </div>

                <!-- Webhooks History -->
                <div class="history-section">
                    <div class="history-card">
                        <h3>📜 Webhooks Recebidos</h3>
                        ${webhooksFiltered.length > 0 ? `
                        <div class="table-responsive">
                            <table class="history-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Evento</th>
                                        <th>Status</th>
                                        <th>Data</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${webhooksFiltered.map(webhook => {
                                        const payload = htmlspecialchars(webhook.payload_json || '');
                                        // Extrai evento do payload quando não está no campo evento
                                        const eventoDisplay = webhook.evento || (() => {
                                            try {
                                                const p = JSON.parse(webhook.payload_json || '{}');
                                                return p.type || p.event || p.evento || '-';
                                            } catch { return '-'; }
                                        })();
                                        const resultado = htmlspecialchars(webhook.resultado || '');
                                        return `
                                        <tr class="webhook-row" style="cursor:pointer"
                                            data-id="${htmlspecialchars(webhook.id || '')}"
                                            data-bank="${bank}"
                                            data-payload='${payload}'
                                            data-resultado='${resultado}'>
                                            <td>${htmlspecialchars(webhook.id || '')}</td>
                                            <td>${htmlspecialchars(eventoDisplay)}</td>
                                            <td><span class="badge badge-success">${htmlspecialchars(webhook.status_processamento || 'processado')}</span></td>
                                            <td>${htmlspecialchars(this.formatDate(webhook.created_at))}</td>
                                            <td>
                                                <button class="btn btn-sm btn-reprocess" title="Reprocessar webhook">♻️ Reprocessar</button>
                                            </td>
                                        </tr>
                                        `;
                                    }).join('')}
                                </tbody>
                            </table>
                        </div>
                        ` : `<div class="empty-state"><p>Nenhum webhook neste banco.</p></div>`}
                    </div>
                </div>
            </div>
        `;
    }

    generateCobrancasApiSection(bank) {
        return `
            <div class="sub-section" data-section="cobrancas-api">
                <div class="history-section">
                    <div class="history-card">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
                            <h3>💳 Cobranças na Operadora</h3>
                            <button class="btn btn-secondary btn-sm btn-reload-cobrancas" data-bank="${bank}">🔄 Atualizar</button>
                        </div>
                        <div class="cobrancas-api-list" data-bank="${bank}">
                            <div class="empty-state"><p>Clique em Atualizar para carregar.</p></div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    async loadCobrancasApi(bank) {
        const container = document.querySelector(`.cobrancas-api-list[data-bank="${bank}"]`);
        if (!container) return;
        container.innerHTML = '<div class="empty-state"><p>Carregando...</p></div>';
        try {
            const res  = await fetch(`/index.php/cobrancas/listar/${bank}`);
            const data = await res.json();
            if (!data.ok) {
                container.innerHTML = this.alertHtml(data.erro || 'Erro desconhecido');
                return;
            }
            if (!data.data?.length) {
                container.innerHTML = '<div class="empty-state"><p>Nenhuma cobrança encontrada na operadora.</p></div>';
                return;
            }
            container.innerHTML = `
                <div class="table-responsive">
                    <table class="history-table">
                        <thead><tr>
                            <th>ID Operadora</th><th>Status</th><th>Forma</th><th>Valor</th><th>Ações</th>
                        </tr></thead>
                        <tbody>
                            ${data.data.map(c => `
                            <tr>
                                <td style="font-size:0.8rem">${htmlspecialchars(c.operadoraId || '-')}</td>
                                <td><span class="badge badge-info">${htmlspecialchars(c.operadoraStatus || c.status || '-')}</span></td>
                                <td>${htmlspecialchars(c.formaPagamento || '-')}</td>
                                <td>R$ ${c.valorBruto != null ? parseFloat(c.valorBruto).toLocaleString('pt-BR',{minimumFractionDigits:2}) : '-'}</td>
                                <td class="action-toolbar">
                                    <button class="btn btn-sm" title="Visualizar" onclick="app.apiVerCobranca('${bank}','${htmlspecialchars(c.operadoraId||'')}')">👁️ Ver</button>
                                    <button class="btn btn-sm" title="Alterar" onclick="app.apiAbrirAlterar('${bank}','${htmlspecialchars(c.operadoraId||'')}')">✏️ Alterar</button>
                                    <button class="btn btn-sm btn-danger-outline" title="Cancelar" onclick="app.apiCancelarCobranca('${bank}','${htmlspecialchars(c.operadoraId||'')}')">❌ Cancelar</button>
                                    <button class="btn btn-sm btn-warning-outline" title="Estornar" onclick="app.apiEstornarCobranca('${bank}','${htmlspecialchars(c.operadoraId||'')}')">↩️ Estornar</button>
                                </td>
                            </tr>`).join('')}
                        </tbody>
                    </table>
                </div>`;
        } catch (e) {
            container.innerHTML = this.alertHtml(e.message);
        }
    }

    alertHtml(msg) {
        return `<div class="api-alert"><strong>Erro:</strong> <span class="api-alert-text">${htmlspecialchars(msg)}</span><button class="api-alert-copy" onclick="navigator.clipboard?.writeText(this.previousElementSibling.textContent).catch(()=>{});this.textContent='✅'">📋 Copiar</button></div>`;
    }

    async apiVerCobranca(bank, id) {
        document.getElementById('modal-api-view-title').textContent = `Cobrança ${id}`;
        document.getElementById('modal-api-view-content').textContent = 'Carregando...';
        const modal = document.getElementById('modal-api-view');
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        try {
            const res  = await fetch(`/index.php/cobrancas/consultar/${bank}/${encodeURIComponent(id)}`);
            const data = await res.json();
            document.getElementById('modal-api-view-content').textContent = this.formatJson(JSON.stringify(data.data ?? data));
        } catch (e) {
            document.getElementById('modal-api-view-content').textContent = 'Erro: ' + e.message;
        }
    }

    async apiCancelarCobranca(bank, id) {
        if (!confirm(`Cancelar cobrança ${id}?`)) return;
        const container = document.querySelector(`.cobrancas-api-list[data-bank="${bank}"]`);
        try {
            const res  = await fetch(`/index.php/cobrancas/cancelar/${bank}/${encodeURIComponent(id)}`, { method: 'POST' });
            const data = await res.json();
            if (data.ok) {
                this.showToast('✅ Cobrança cancelada', 'success');
                this.loadCobrancasApi(bank);
            } else {
                if (container) container.insertAdjacentHTML('afterbegin', this.alertHtml(data.erro || 'Falha ao cancelar'));
            }
        } catch (e) {
            if (container) container.insertAdjacentHTML('afterbegin', this.alertHtml(e.message));
        }
    }

    apiAbrirAlterar(bank, id) {
        document.getElementById('alterar-banco').value = bank;
        document.getElementById('alterar-id').value    = id;
        document.getElementById('modal-alterar-title').textContent = `Alterar Cobrança ${id}`;
        document.getElementById('alterar-vencimento').value = '';
        document.getElementById('alterar-valor').value      = '';
        document.getElementById('alterar-descricao').value  = '';
        document.getElementById('alterar-result').classList.add('hidden');
        const modal = document.getElementById('modal-alterar');
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    apiEstornarCobranca(bank, id) {
        const modal = document.getElementById('modal-estorno');
        modal.dataset.bank = bank;
        modal.dataset.id   = id;
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        document.getElementById('estorno-tipo').value = 'total';
        document.getElementById('estorno-valor-group').classList.add('hidden');
        document.getElementById('estorno-result').classList.add('hidden');
        document.getElementById('estorno-result').innerHTML = '';
    }

    /**
     * Format date for display
     */
    formatDate(dateStr) {
        if (!dateStr) return '-';
        return dateStr.substring(0, 19);
    }

    /**
     * Switch between bank tabs
     */
    switchBankTab(e) {
        const bank = e.currentTarget.dataset.bank;
        this.currentBank = bank;
        this.lsSet('active_bank', bank);

        // Update tabs
        this.bankTabs.forEach(tab => tab.classList.remove('active'));
        e.currentTarget.classList.add('active');

        // Update panels
        document.querySelectorAll('.bank-panel').forEach(panel => {
            panel.classList.remove('active');
        });
        document.querySelector(`.bank-panel[data-bank="${bank}"]`).classList.add('active');
    }

    /**
     * Switch between sub-tabs (Charge vs Webhook)
     */
    switchSubTab(e) {
        const section = e.target.dataset.section;
        const panel = e.target.closest('.bank-panel');

        if (!panel) return;
        this.lsSet(`active_subtab_${panel.dataset.bank}`, section);

        // Update tabs
        panel.querySelectorAll('.sub-tab').forEach(tab => {
            tab.classList.remove('active');
        });
        e.target.classList.add('active');

        // Update sections
        panel.querySelectorAll('.sub-section').forEach(sec => {
            sec.classList.remove('active');
        });
        panel.querySelector(`.sub-section[data-section="${section}"]`)?.classList.add('active');
    }

    /**
     * Handle payment type change
     */
    handlePaymentTypeChange(e) {
        const form = e.target.closest('form');
        const paymentType = e.target.value;

        // Hide all card payment groups
        form.querySelectorAll('.payment-method-group').forEach(group => {
            group.classList.add('hidden');
        });

        // Hide all installments groups
        form.querySelectorAll('.installments-group').forEach(group => {
            group.classList.add('hidden');
        });

        // Show card fields for credit/debit
        if (paymentType.includes('credit_card') || paymentType.includes('debit')) {
            form.querySelector('[data-method="credit_card"]')?.classList.remove('hidden');
        }

        // Show installments only for parcelado
        if (paymentType === 'credit_card_parcelado') {
            form.querySelector('[data-method="credit_card_parcelado"]')?.classList.remove('hidden');
        }
    }

    /**
     * Handle webhook event selection - fill payload textarea
     */
    webhookObjectIdPath(bank, payload) {
        const candidates = {
            stone: ['data.id', 'data.charges.0.id'],
            asaas: ['payment.id', 'data.id'],
            c6: ['external_reference_id', 'external_id'],
            inter: ['cobranca.codigoSolicitacao', 'cobranca.txid']
        };

        for (const path of candidates[bank] || []) {
            const value = path.split('.').reduce((node, key) => node?.[key], payload);
            if (value !== undefined && value !== null && String(value).trim() !== '') {
                return path;
            }
        }

        return null;
    }

    setWebhookObjectId(payload, path, value) {
        const keys = path.split('.');
        const finalKey = keys.pop();
        let target = payload;

        for (const key of keys) {
            if (target[key] === undefined || target[key] === null) {
                target[key] = {};
            }
            target = target[key];
        }

        target[finalKey] = value;
    }

    handleWebhookEventSelect(e) {
        const bank = e.target.dataset.bank;
        const event = e.target.value;
        const builder = e.target.closest('.webhook-builder');
        const textarea = builder.querySelector('.webhook-payload');
        const selectionGroup = builder.querySelector('.webhook-record-selection');
        const recordSelect = builder.querySelector('.webhook-record-select');

        if (event && MOCK_PAYLOADS[bank] && MOCK_PAYLOADS[bank][event]) {
            const payload = JSON.parse(JSON.stringify(MOCK_PAYLOADS[bank][event]));
            textarea.value = JSON.stringify(payload, null, 2);

            const idPath = this.webhookObjectIdPath(bank, payload);
            selectionGroup.classList.toggle('hidden', !idPath);
            recordSelect.dataset.idPath = idPath || '';
            recordSelect.value = '';
            recordSelect.disabled = !idPath;

            if (idPath) {
                const historicos = window.historicosData || {};
                const records = (historicos.cobrancasWebhook || historicos.cobrancas || []).filter(record =>
                    (record.banco || '').toLowerCase() === bank
                    && record.operadora_id
                    && String(record.operadora_id).trim() !== ''
                );

                recordSelect.innerHTML = `<option value="">-- Selecione um registro --</option>${records.map(record => `
                    <option value="${htmlspecialchars(record.id)}" data-operadora-id="${htmlspecialchars(record.operadora_id)}">
                        #${htmlspecialchars(record.id)} · ${htmlspecialchars(record.operadora_id)} · ${htmlspecialchars(record.status || 'sem status')}
                    </option>
                `).join('')}`;

                if (records.length === 0) {
                    recordSelect.options[0].textContent = 'Nenhum registro deste gateway com ID de operadora';
                    recordSelect.disabled = true;
                }
            } else {
                recordSelect.innerHTML = '<option value="">Este evento não contém ID de objeto</option>';
            }
        } else {
            textarea.value = '';
            selectionGroup.classList.add('hidden');
            recordSelect.dataset.idPath = '';
            recordSelect.innerHTML = '<option value="">Selecione um evento com ID de objeto</option>';
            recordSelect.disabled = true;
        }
    }

    handleWebhookRecordSelect(e) {
        const builder = e.target.closest('.webhook-builder');
        const textarea = builder.querySelector('.webhook-payload');
        const option = e.target.selectedOptions[0];
        const idPath = e.target.dataset.idPath;
        const operatorId = option?.dataset.operadoraId;

        if (!idPath || !operatorId || !e.target.value) {
            return;
        }

        try {
            const payload = JSON.parse(textarea.value);
            this.setWebhookObjectId(payload, idPath, operatorId);
            textarea.value = JSON.stringify(payload, null, 2);
        } catch (error) {
            this.showToast(`❌ Payload JSON inválido: ${error.message}`, 'error');
        }
    }

    /**
     * Send webhook via AJAX
     */
    async sendWebhook(e) {
        const btn = e.target.closest('.webhook-send-btn');
        const bank = btn.dataset.bank;
        const container = btn.closest('.webhook-builder');
        const textarea = container.querySelector('textarea');
        const resultEl = container.querySelector('.webhook-result');

        if (!textarea.value.trim()) {
            this.showToast('⚠️ Payload vazio', 'error');
            return;
        }

        try {
            btn.disabled = true;
            btn.textContent = '🔄 Enviando...';

            const payload = JSON.parse(textarea.value);
            const recordSelect = container.querySelector('.webhook-record-select');
            const idPath = recordSelect?.dataset.idPath || '';
            let recordId = '';

            if (idPath) {
                const selectedOption = recordSelect.selectedOptions[0];
                const operatorId = selectedOption?.dataset.operadoraId;
                if (!recordSelect.value || !operatorId) {
                    throw new Error('Selecione um registro de teste para este objeto do webhook.');
                }

                recordId = recordSelect.value;
                this.setWebhookObjectId(payload, idPath, operatorId);
                textarea.value = JSON.stringify(payload, null, 2);
            }
            
            const response = await fetch('/index.php/webhook/receber', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Webhook-Bank': bank,
                    'X-Sandbox-Simulation': 'true',
                    ...(recordId ? { 'X-Sandbox-Record-Id': recordId } : {})
                },
                body: JSON.stringify(payload)
            });

            const data = await response.json();

            if (response.ok && data.ok !== false) {
                resultEl.className = 'webhook-result success';
                const registroMessage = data.registroAtualizado
                    ? ` Registro de teste #${data.registroLocalId} atualizado.`
                    : '';
                resultEl.textContent = `✅ Webhook processado. Status: ${data.status || 'processado'}.${registroMessage}`;
                this.showToast(`✅ Webhook processado.${registroMessage}`, 'success');
            } else {
                throw new Error(data.erro || data.message || 'Erro ao enviar webhook');
            }

            resultEl.classList.remove('hidden');
        } catch (error) {
            resultEl.className = 'webhook-result error';
            resultEl.innerHTML = `
                <strong>❌ Erro ao enviar webhook</strong><br>
                ${error.message}
            `;
            resultEl.classList.remove('hidden');
            this.showToast(`❌ ${error.message}`, 'error');
        } finally {
            btn.disabled = false;
            btn.textContent = '🚀 Enviar Webhook';
        }
    }

    /**
     * Reprocess webhook from history
     */
    async reprocessWebhook(e) {
        const row = e.target.closest('tr');
        const payload = row.dataset.payload;
        const headers = row.dataset.headers;
        const bank = row.dataset.bank || row.closest('.bank-panel')?.dataset.bank;

        if (!payload) {
            this.showToast('⚠️ Payload não disponível', 'error');
            return;
        }

        try {
            const btn = e.target;
            btn.disabled = true;
            btn.textContent = '🔄 Reprocessando...';

            const payloadObj = JSON.parse(payload);
            const headersObj = headers ? JSON.parse(headers) : {};

            const response = await fetch('/index.php/webhook/receber', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Webhook-Bank': bank || '',
                    'X-Sandbox-Simulation': 'true',
                    ...headersObj
                },
                body: JSON.stringify(payloadObj)
            });

            const data = await response.json();

            if (response.ok && data.ok !== false) {
                this.showToast('✅ Webhook reprocessado com sucesso!', 'success');
            } else {
                throw new Error(data.erro || data.message || 'Erro ao reprocessar webhook');
            }
        } catch (error) {
            this.showToast(`❌ Erro: ${error.message}`, 'error');
        } finally {
            e.target.disabled = false;
            e.target.textContent = '♻️ Reprocessar';
        }
    }

    /**
     * Show toast notification
     */
    showToast(message, type = 'success') {
        this.toastEl.className = `toast ${type}`;
        this.toastEl.textContent = message;
        this.toastEl.classList.remove('hidden');

        setTimeout(() => {
            this.toastEl.classList.add('hidden');
        }, 4000);
    }

    /**
     * Format payment type for display
     */
    formatPaymentType(type) {
        const map = {
            bolepix: 'Boleto + Pix',
            pix: 'Pix Exclusivo',
            boleto: 'Boleto Exclusivo',
            credit_card_avista: 'Cartão Crédito (À Vista)',
            credit_card_parcelado: 'Cartão Crédito (Parcelado)',
            debit_card: 'Cartão Débito'
        };
        return map[type] || type;
    }

    /**
     * Open charge details modal
     */
    openWebhookModal(row) {
        const evento = row.dataset.id ? `Webhook #${row.dataset.id}` : 'Detalhes do Webhook';
        document.getElementById('modal-webhook-title').textContent = evento;
        document.getElementById('modal-wh-payload-content').textContent =
            this.formatJson(row.dataset.payload || '-');
        document.getElementById('modal-wh-resultado-content').textContent =
            this.formatJson(row.dataset.resultado || '-');

        // Reset tabs
        this.webhookModalEl.querySelectorAll('.modal-tab-btn').forEach(b => b.classList.remove('active'));
        this.webhookModalEl.querySelectorAll('.modal-tab-content').forEach(c => c.classList.remove('active'));
        this.webhookModalEl.querySelector('.modal-tab-btn[data-tab="wh-payload"]').classList.add('active');
        this.webhookModalEl.querySelector('.modal-tab-content[data-tab="wh-payload"]').classList.add('active');

        this.webhookModalEl.classList.remove('hidden');
        this.webhookModalEl.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    closeWebhookModal() {
        this.webhookModalEl.classList.add('hidden');
        this.webhookModalEl.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    openChargeModal(row) {
        const chargeId = row.dataset.id || 'Desconhecido';

        // Populate modal title
        document.getElementById('modal-title').textContent = `Detalhes da Cobrança #${chargeId}`;

        // Reset to first tab
        document.querySelectorAll('.modal-tab-btn').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.modal-tab-content').forEach(content => content.classList.remove('active'));
        document.querySelector('.modal-tab-btn[data-tab="payload-request"]').classList.add('active');
        document.querySelector('.modal-tab-content[data-tab="payload-request"]').classList.add('active');

        // Load payloads from server
        this.loadChargePayloads(chargeId);

        // Show modal
        this.modalEl.classList.remove('hidden');
        this.modalEl.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    /**
     * Load charge payloads from server via AJAX
     */
    async loadChargePayloads(chargeId) {
        try {
            // Show loading state
            document.getElementById('modal-request-content').textContent = 'Carregando...';
            document.getElementById('modal-response-content').textContent = 'Carregando...';
            document.getElementById('modal-lib-content').textContent = 'Carregando...';

            // Fetch ultima requisição
            const reqResp = await fetch(`/index.php/cobrancas/ultimaRequisicao/${chargeId}`);
            const reqData = await reqResp.json();
            document.getElementById('modal-request-content').textContent = this.formatJson(reqData.payload || '-');

            // Fetch ultima resposta
            const respResp = await fetch(`/index.php/cobrancas/ultimaResposta/${chargeId}`);
            const respData = await respResp.json();
            document.getElementById('modal-response-content').textContent = this.formatJson(respData.payload || '-');

            // Fetch ultima resposta lib
            const libResp = await fetch(`/index.php/cobrancas/ultimaRespostaLib/${chargeId}`);
            const libData = await libResp.json();
            document.getElementById('modal-lib-content').textContent = this.formatJson(libData.payload || '-');
        } catch (error) {
            console.error('Erro ao carregar payloads:', error);
            document.getElementById('modal-request-content').textContent = 'Erro ao carregar dados';
            document.getElementById('modal-response-content').textContent = 'Erro ao carregar dados';
            document.getElementById('modal-lib-content').textContent = 'Erro ao carregar dados';
        }
    }

    /**
     * Close modal
     */
    closeModal() {
        this.modalEl.classList.add('hidden');
        this.modalEl.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    /**
     * Switch modal tabs
     */
    switchModalTab(e) {
        const btn = e.target.closest('.modal-tab-btn');
        if (!btn) return;

        const tabName = btn.dataset.tab;

        // Update buttons
        document.querySelectorAll('.modal-tab-btn').forEach(button => {
            button.classList.remove('active');
        });
        btn.classList.add('active');

        // Update content
        document.querySelectorAll('.modal-tab-content').forEach(content => {
            content.classList.remove('active');
        });
        document.querySelector(`.modal-tab-content[data-tab="${tabName}"]`).classList.add('active');
    }

    /**
     * Format JSON string for display
     */
    formatJson(jsonStr) {
        if (!jsonStr || jsonStr === '-') {
            return 'Sem dados disponíveis';
        }

        // Parsear recursivamente strings que contenham JSON embutido
        const deepParse = val => {
            if (typeof val === 'string') {
                const t = val.trim();
                if (t.startsWith('{') || t.startsWith('[')) {
                    try { return deepParse(JSON.parse(val)); } catch { /* not JSON */ }
                }
                return val;
            }
            if (Array.isArray(val)) return val.map(deepParse);
            if (val && typeof val === 'object') {
                return Object.fromEntries(Object.entries(val).map(([k, v]) => [k, deepParse(v)]));
            }
            return val;
        };

        const unescape = str => str
            .replace(/\\r\\n/g, '\n')
            .replace(/\\r/g, '')
            .replace(/\\n/g, '\n')
            .replace(/\\t/g, '\t');

        try {
            const parsed = JSON.parse(jsonStr);
            return unescape(JSON.stringify(deepParse(parsed), null, 2));
        } catch (e) {
            return unescape(jsonStr);
        }
    }

    /**
     * Copy JSON content to clipboard
     */
    async copyJsonToClipboard(e) {
        const button = e.target.closest('.btn-copy-json');
        const container = button.closest('.json-viewer');
        const preEl = container.querySelector('pre');
        const text = preEl.textContent;

        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(text);
            } else {
                // Fallback para HTTP (sem contexto seguro)
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.cssText = 'position:fixed;top:0;left:0;opacity:0;pointer-events:none';
                document.body.appendChild(ta);
                ta.focus();
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
            }

            const originalText = button.textContent;
            button.textContent = '✅ Copiado!';
            setTimeout(() => { button.textContent = originalText; }, 2000);
            this.showToast('✅ JSON copiado para a área de transferência', 'success');
        } catch (error) {
            this.showToast('❌ Erro ao copiar JSON', 'error');
        }
    }
}

/**
 * Initialize app when DOM is ready
 */
document.addEventListener('DOMContentLoaded', () => {
    window.app = new DashboardApp();
});
