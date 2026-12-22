<?php

declare(strict_types=1);

namespace CANNAL\Entities;

/**
 * Classe base para todas as Entidades de domínio.
 *
 * Fornece hidratação por array e exportação reflexiva, eliminando boilerplate
 * nas subclasses. Subclasses que declarem getters/setters explícitos têm
 * precedência automática sobre qualquer delegação mágica.
 */
abstract class AbstractEntity
{
    /**
     * Importa valores de um array associativo para as propriedades do objeto.
     *
     * @param array<string, mixed> $array  Dados de origem.
     * @param string|null          $prefix Prefixo a remover das chaves antes do mapeamento.
     *
     * @return static
     */
    public function importArray(array $array, ?string $prefix): static
    {
        foreach ($array as $key => $value) {
            if ($prefix !== null) {
                $key = str_replace($prefix, '', $key);
            }
            if (property_exists($this, $key)) {
                $this->{$key} = $value;
            }
        }
        return $this;
    }

    /**
     * Exporta as propriedades do objeto para um array associativo.
     *
     * @param bool $includeNull Quando false, propriedades nulas são omitidas.
     *
     * @return array<string, mixed>
     */
    public function toArray(bool $includeNull = true): array
    {
        $result = [];
        $reflect = new \ReflectionClass($this);
        foreach ($reflect->getProperties() as $prop) {
            $key = $prop->getName();
            $value = $prop->isInitialized($this) ? $this->{$key} : null;
            if (!$includeNull && $value === null) {
                continue;
            }
            // Recursivamente converte entidades aninhadas para array
            $result[$key] = $value instanceof self ? $value->toArray($includeNull) : $value;
        }
        return $result;
    }

    /**
     * Copia as propriedades de outra instância compatível para este objeto.
     *
     * @param static $obj         Objeto de origem do mesmo tipo.
     * @param bool   $includeNull Quando false, propriedades nulas da origem são ignoradas.
     *
     * @return static
     */
    public function import(self $obj, bool $includeNull = false): static
    {
        $this->importArray($obj->toArray($includeNull), null);
        return $this;
    }

    /**
     * Delega getters, setters, adders e removers para propriedades declaradas nas subclasses.
     *
     * Padrões reconhecidos: `get{Property}`, `set{Property}`, `add{Property}`, `remove{Property}`.
     * Subclasses com métodos explícitos têm precedência automática sobre esta delegação.
     *
     * @param string       $name      Nome do método chamado.
     * @param array<mixed> $arguments Argumentos passados.
     *
     * @return mixed
     *
     * @throws \BadMethodCallException Se o padrão ou a propriedade não existirem.
     */
    public function __call(string $name, array $arguments): mixed
    {
        if (!preg_match('/^(get|set|add|remove)(.+)$/', $name, $matches)) {
            throw new \BadMethodCallException('Método não encontrado: ' . static::class . '::' . $name . '()');
        }

        $action   = $matches[1];
        $property = lcfirst($matches[2]);

        if (!property_exists($this, $property)) {
            throw new \BadMethodCallException('Propriedade não encontrada: ' . static::class . '::$' . $property);
        }

        if ($action === 'get') {
            return $this->{$property};
        }

        if ($action === 'set') {
            $this->{$property} = $arguments[0] ?? null;
            return $this;
        }

        if ($action === 'add') {
            $this->{$property} ??= [];
            if (!is_array($this->{$property})) {
                $this->{$property} = [$this->{$property}];
            }
            $this->{$property}[] = $arguments[0] ?? null;
            return $this;
        }

        // remove
        if (!is_array($this->{$property})) {
            return $this;
        }
        $target             = $arguments[0] ?? null;
        $this->{$property}  = array_values(
            array_filter($this->{$property}, static fn ($item) => $item !== $target)
        );
        return $this;
    }
}
