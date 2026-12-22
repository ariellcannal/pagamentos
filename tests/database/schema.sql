CREATE TABLE IF NOT EXISTS cobrancas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    banco TEXT NOT NULL,
    operadora_id TEXT,
    status TEXT,
    forma TEXT,
    valor REAL,
    payload_request TEXT,
    payload_response TEXT,
    payload_lib_response TEXT,
    erro_mensagem TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS webhooks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    banco TEXT NOT NULL,
    evento TEXT,
    payload_json TEXT NOT NULL,
    headers_json TEXT,
    resultado TEXT,
    status_processamento TEXT NOT NULL,
    erro_mensagem TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
