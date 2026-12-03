<?php

namespace Source\Models;

use PDO;
use PDOException;
use Source\Core\Connect;

class Medicamento
{
    private ?int $id_medicamento = null;
    private ?int $id_usuario = null;
    private ?int $id_catalogo = null;
    private ?string $nome = null;
    private ?string $dosagem = null;
    private ?string $unidade = null;
    private ?int $quantidade_por_dose = null;
    private ?string $data_inicio = null;
    private ?int $duracao_dias = null;
    private ?int $estoque_atual = null;
    private ?int $estoque_minimo = null;
    private ?float $valor_pago = null;
    private ?int $exige_receita = null;
    private ?int $ativo = null;
    private ?string $errorMessage = null;

    public function __construct(
        ?int $id_medicamento = null,
        ?int $id_usuario = null,
        ?string $nome = null,
        ?string $dosagem = null,
        ?int $quantidade_por_dose = null,
        ?string $data_inicio = null,
        ?int $duracao_dias = null,
        ?float $valor_pago = null,
        ?int $exige_receita = null,
        ?int $ativo = null,
        ?int $id_catalogo = null,
        ?string $unidade = null,
        ?int $estoque_atual = null,
        ?int $estoque_minimo = null
    ) {
        $this->id_medicamento = $id_medicamento;
        $this->id_usuario = $id_usuario;
        $this->id_catalogo = $id_catalogo;
        $this->nome = $nome;
        $this->dosagem = $dosagem;
        $this->unidade = $unidade;
        $this->quantidade_por_dose = $quantidade_por_dose;
        $this->data_inicio = $data_inicio;
        $this->duracao_dias = $duracao_dias;
        $this->estoque_atual = $estoque_atual;
        $this->estoque_minimo = $estoque_minimo;
        $this->valor_pago = $valor_pago;
        $this->exige_receita = $exige_receita;
        $this->ativo = $ativo;
    }

    public function getIdUsuario(): ?int
    {
        return $this->id_usuario;
    }

    public function getIdMedicamento(): ?int
    {
        return $this->id_medicamento;
    }

    public function getIdCatalogo(): ?int
    {
        return $this->id_catalogo;
    }

    public function getNome(): ?string
    {
        return $this->nome;
    }

    public function getDosagem(): ?string
    {
        return $this->dosagem;
    }

    public function getUnidade(): ?string
    {
        return $this->unidade;
    }

    public function getQuantidadePorDose(): ?int
    {
        return $this->quantidade_por_dose;
    }

    public function getDataInicio(): ?string
    {
        return $this->data_inicio;
    }

    public function getDuracaoDias(): ?int
    {
        return $this->duracao_dias;
    }

    public function getEstoqueAtual(): ?int
    {
        return $this->estoque_atual;
    }

    public function getEstoqueMinimo(): ?int
    {
        return $this->estoque_minimo;
    }

    public function getValorPago(): ?float
    {
        return $this->valor_pago;
    }

    public function getExigeReceita(): ?int
    {
        return $this->exige_receita;
    }

    public function getAtivo(): ?int
    {
        return $this->ativo;
    }

    public function setIdMedicamento(int $id): void
    {
        $this->id_medicamento = $id;
    }

    public function setIdUsuario(int $id): void
    {
        $this->id_usuario = $id;
    }

    public function setIdCatalogo(?int $id): void
    {
        $this->id_catalogo = $id;
    }

    public function setNome(string $nome): void
    {
        $this->nome = $nome;
    }

    public function setDosagem(string $dosagem): void
    {
        $this->dosagem = $dosagem;
    }

    public function setUnidade(string $unidade): void
    {
        $this->unidade = $unidade;
    }

    public function setQuantidadePorDose(int $quantidade): void
    {
        $this->quantidade_por_dose = $quantidade;
    }

    public function setDataInicio(string $data): void
    {
        $this->data_inicio = $data;
    }

    public function setDuracaoDias(?int $dias): void
    {
        $this->duracao_dias = $dias;
    }

    public function setEstoqueAtual(int $estoque): void
    {
        $this->estoque_atual = $estoque;
    }

    public function setEstoqueMinimo(int $estoque): void
    {
        $this->estoque_minimo = $estoque;
    }

    public function setValorPago(float $valor): void
    {
        $this->valor_pago = $valor;
    }

    public function setExigeReceita(int $exige): void
    {
        $this->exige_receita = $exige;
    }

    public function setAtivo(int $ativo): void
    {
        $this->ativo = $ativo;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function listAll(int $idUsuario): array
    {
        try {
            $query = "SELECT * FROM medicamento
                      WHERE id_usuario = :id_usuario AND ativo = 1
                      ORDER BY id_medicamento ASC";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return [];
        }
    }

    public function listById(int $id, int $idUsuario): object|false
    {
        try {
            $query = "SELECT * FROM medicamento
                      WHERE id_medicamento = :id
                        AND id_usuario = :id_usuario
                        AND ativo = 1
                      LIMIT 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch();
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function listPaginator(int $page, int $perPage, int $idUsuario): array
    {
        try {
            $connection = Connect::getInstance();
            $count = $connection->prepare(
                "SELECT COUNT(*) FROM medicamento
                 WHERE id_usuario = :id_usuario AND ativo = 1"
            );
            $count->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $count->execute();
            $total = (int)$count->fetchColumn();

            $query = "SELECT * FROM medicamento
                      WHERE id_usuario = :id_usuario AND ativo = 1
                      ORDER BY id_medicamento ASC
                      LIMIT :limit OFFSET :offset";
            $stmt = $connection->prepare($query);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
            $stmt->execute();

            return [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'data' => $stmt->fetchAll()
            ];
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return [];
        }
    }

    public function insert(): bool
    {
        try {
            $query = "INSERT INTO medicamento
                      (id_usuario, id_catalogo, nome, dosagem, unidade,
                       quantidade_por_dose, data_inicio, duracao_dias,
                       estoque_atual, estoque_minimo, valor_pago, exige_receita)
                      VALUES
                      (:id_usuario, :id_catalogo, :nome, :dosagem, :unidade,
                       :quantidade_por_dose, :data_inicio, :duracao_dias,
                       :estoque_atual, :estoque_minimo, :valor_pago, :exige_receita)";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->execute($this->values());
            $this->id_medicamento = (int)Connect::getInstance()->lastInsertId();
            return true;
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function update(array $data, int $id, int $idUsuario): bool
    {
        try {
            $query = "UPDATE medicamento SET
                        id_catalogo = :id_catalogo,
                        nome = :nome,
                        dosagem = :dosagem,
                        unidade = :unidade,
                        quantidade_por_dose = :quantidade_por_dose,
                        data_inicio = :data_inicio,
                        duracao_dias = :duracao_dias,
                        estoque_atual = :estoque_atual,
                        estoque_minimo = :estoque_minimo,
                        valor_pago = :valor_pago,
                        exige_receita = :exige_receita
                      WHERE id_medicamento = :id
                        AND id_usuario = :id_usuario
                        AND ativo = 1";
            $values = $data;
            $values[':id'] = $id;
            $values[':id_usuario'] = $idUsuario;
            $stmt = Connect::getInstance()->prepare($query);
            return $stmt->execute($values);
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function delete(int $id, int $idUsuario): bool
    {
        try {
            $query = "UPDATE medicamento SET ativo = 0
                      WHERE id_medicamento = :id
                        AND id_usuario = :id_usuario
                        AND ativo = 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    private function values(): array
    {
        return [
            ':id_usuario' => $this->id_usuario,
            ':id_catalogo' => $this->id_catalogo,
            ':nome' => $this->nome,
            ':dosagem' => $this->dosagem,
            ':unidade' => $this->unidade,
            ':quantidade_por_dose' => $this->quantidade_por_dose,
            ':data_inicio' => $this->data_inicio,
            ':duracao_dias' => $this->duracao_dias,
            ':estoque_atual' => $this->estoque_atual,
            ':estoque_minimo' => $this->estoque_minimo,
            ':valor_pago' => $this->valor_pago,
            ':exige_receita' => $this->exige_receita
        ];
    }
}
