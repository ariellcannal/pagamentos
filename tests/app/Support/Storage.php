<?php

declare(strict_types=1);

namespace App\Support;

use PDO;

final class Storage
{
    private static ?PDO $pdo = null;

    public static function init(string $testsRoot): void
    {
        if (self::$pdo instanceof PDO) {
            return;
        }

        $dbPath = (string) (getenv('DB_PATH') ?: './writable/sandbox.sqlite');
        if (!preg_match('/^[a-zA-Z]:\\\\|^\//', $dbPath)) {
            $dbPath = $testsRoot . DIRECTORY_SEPARATOR . str_replace(['/', '\\\\'], DIRECTORY_SEPARATOR, $dbPath);
        }

        $dir = dirname($dbPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        self::$pdo = new PDO('sqlite:' . $dbPath);
        self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $schema = $testsRoot . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'schema.sql';
        if (file_exists($schema)) {
            $sql = file_get_contents($schema);
            if (is_string($sql) && trim($sql) !== '') {
                self::$pdo->exec($sql);
            }
        }

        self::ensureSchema();
    }

    private static function ensureSchema(): void
    {
        self::ensureColumn('cobrancas', 'payload_request', 'TEXT');
        self::ensureColumn('cobrancas', 'payload_response', 'TEXT');
        self::ensureColumn('cobrancas', 'payload_lib_response', 'TEXT');
        self::ensureColumn('cobrancas', 'erro_mensagem', 'TEXT');
        self::ensureColumn('webhooks', 'resultado', 'TEXT');
    }

    private static function ensureColumn(string $table, string $column, string $definition): void
    {
        $stmt = self::$pdo?->query('PRAGMA table_info(' . $table . ')');
        $columns = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        foreach ($columns as $item) {
            if (($item['name'] ?? '') === $column) {
                return;
            }
        }

        self::$pdo?->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $definition);
    }

    public static function insertCobranca(array $row): int
    {
        $stmt = self::$pdo?->prepare('INSERT INTO cobrancas (banco, operadora_id, status, forma, valor, payload_request, payload_response, payload_lib_response, erro_mensagem) VALUES (:banco, :operadora_id, :status, :forma, :valor, :payload_request, :payload_response, :payload_lib_response, :erro_mensagem)');
        $stmt?->execute([
            ':banco' => $row['banco'] ?? null,
            ':operadora_id' => $row['operadora_id'] ?? null,
            ':status' => $row['status'] ?? null,
            ':forma' => $row['forma'] ?? null,
            ':valor' => $row['valor'] ?? null,
            ':payload_request' => $row['payload_request'] ?? null,
            ':payload_response' => $row['payload_response'] ?? null,
            ':payload_lib_response' => $row['payload_lib_response'] ?? null,
            ':erro_mensagem' => $row['erro_mensagem'] ?? null,
        ]);

        return (int) (self::$pdo?->lastInsertId() ?: 0);
    }

    public static function insertWebhook(array $row): void
    {
        $stmt = self::$pdo?->prepare('INSERT INTO webhooks (banco, evento, payload_json, headers_json, resultado, status_processamento, erro_mensagem) VALUES (:banco, :evento, :payload_json, :headers_json, :resultado, :status_processamento, :erro_mensagem)');
        $stmt?->execute([
            ':banco' => $row['banco'] ?? null,
            ':evento' => $row['evento'] ?? null,
            ':payload_json' => $row['payload_json'] ?? null,
            ':headers_json' => $row['headers_json'] ?? null,
            ':resultado' => $row['resultado'] ?? null,
            ':status_processamento' => $row['status_processamento'] ?? 'processado',
            ':erro_mensagem' => $row['erro_mensagem'] ?? null,
        ]);
    }

    public static function persistirWebhookProcessado(
        array $webhook,
        string $banco,
        string $operadoraId,
        ?string $status,
        ?string $erro,
        ?int $registroLocalId = null
    ): ?int {
        if (!self::$pdo instanceof PDO) {
            throw new \LogicException('O armazenamento do sandbox não foi inicializado.');
        }

        $pdo = self::$pdo;
        $pdo->beginTransaction();

        try {
            $registro = null;

            if ($registroLocalId !== null) {
                if ($operadoraId === '') {
                    throw new \RuntimeException('O webhook processado não retornou o ID da operadora selecionada.');
                }

                $registro = self::getCobrancaById($registroLocalId);
                if (
                    $registro === null
                    || strcasecmp((string) ($registro['banco'] ?? ''), $banco) !== 0
                    || (string) ($registro['operadora_id'] ?? '') !== $operadoraId
                ) {
                    throw new \RuntimeException('O registro selecionado não corresponde ao objeto do webhook.');
                }
            } elseif ($operadoraId !== '') {
                $stmt = $pdo->prepare('SELECT id FROM cobrancas WHERE LOWER(banco) = LOWER(:banco) AND operadora_id = :operadora_id ORDER BY id DESC LIMIT 1');
                $stmt->execute([
                    ':banco' => $banco,
                    ':operadora_id' => $operadoraId,
                ]);
                $registro = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            }

            $registroIdAtualizado = $registro === null ? null : (int) $registro['id'];
            if ($registroIdAtualizado !== null) {
                $stmt = $pdo->prepare('UPDATE cobrancas SET status = COALESCE(:status, status), erro_mensagem = :erro_mensagem WHERE id = :id');
                $stmt->execute([
                    ':status' => $status,
                    ':erro_mensagem' => $erro,
                    ':id' => $registroIdAtualizado,
                ]);
            }

            self::insertWebhook($webhook);
            $pdo->commit();

            return $registroIdAtualizado;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function ultimasCobrancas(int $limit = 20): array
    {
        $stmt = self::$pdo?->prepare('SELECT * FROM cobrancas ORDER BY id DESC LIMIT :limit');
        $stmt?->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt?->execute();
        return $stmt?->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function cobrancasParaWebhook(): array
    {
        $stmt = self::$pdo?->query("SELECT id, banco, operadora_id, status, forma, valor, created_at FROM cobrancas WHERE operadora_id IS NOT NULL AND TRIM(operadora_id) <> '' ORDER BY id DESC");
        return $stmt?->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function ultimosWebhooks(int $limit = 20): array
    {
        $stmt = self::$pdo?->prepare('SELECT * FROM webhooks ORDER BY id DESC LIMIT :limit');
        $stmt?->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt?->execute();
        return $stmt?->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getCobrancaById(int $id): ?array
    {
        $stmt = self::$pdo?->prepare('SELECT * FROM cobrancas WHERE id = :id LIMIT 1');
        $stmt?->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt?->execute();
        $result = $stmt?->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }
}
