<?php

namespace Source\Models;

use PDO;
use PDOException;
use Source\Core\Connect;

class Gasto extends Api
{
    private ?int $id_gasto;
    private ?int $id_usuario;
    private ?int $id_medicamento;
    private ?string $descricao;
    private ?string $data_compra;
    private ?int $quantidade;
    private ?float $valor;
    private ?string $errorMessage = null;

    public function __construct(
        ?int $id_gasto = null,
        ?int $id_usuario = null,
        ?int $id_medicamento = null,
        ?string $descricao = null,
        ?string $data_compra = null,
        ?int $quantidade = null,
        ?float $valor = null
    ) {
        $this->id_gasto = $id_gasto;
        $this->id_usuario = $id_usuario;
        $this->id_medicamento = $id_medicamento;
        $this->descricao = $descricao;
        $this->data_compra = $data_compra;
        $this->quantidade = $quantidade;
        $this->valor = $valor;
    }

    public function getIdGasto(): ?int
    {
        return $this->id_gasto;
    }

    public function getIdUsuario(): ?int
    {
        return $this->id_usuario;
    }

    public function getIdMedicamento(): ?int
    {
        return $this->id_medicamento;
    }

    public function getDescricao(): ?string
    {
        return $this->descricao;
    }

    public function getDataCompra(): ?string
    {
        return $this->data_compra;
    }

    public function getQuantidade(): ?int
    {
        return $this->quantidade;
    }

    public function getValor(): ?float
    {
        return $this->valor;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function listAll(int $idUsuario): array
    {
        try {
            $query = "SELECT g.*, m.nome AS medicamento, m.dosagem
                      FROM gasto g
                      LEFT JOIN medicamento m
                        ON m.id_medicamento = g.id_medicamento
                       AND m.id_usuario = g.id_usuario
                      WHERE g.id_usuario = :id_usuario
                      ORDER BY g.data_compra DESC, g.id_gasto DESC";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return [];
        }
    }

    public function listById(int $idGasto, int $idUsuario): object|false
    {
        try {
            $query = "SELECT g.*, m.nome AS medicamento, m.dosagem
                      FROM gasto g
                      LEFT JOIN medicamento m
                        ON m.id_medicamento = g.id_medicamento
                       AND m.id_usuario = g.id_usuario
                      WHERE g.id_gasto = :id_gasto
                        AND g.id_usuario = :id_usuario
                      LIMIT 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_gasto', $idGasto, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch();
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function insert(): bool
    {
        if (
            $this->id_usuario === null
            || $this->descricao === null
            || $this->data_compra === null
            || $this->quantidade === null
            || $this->valor === null
        ) {
            return false;
        }

        try {
            if (!$this->ownsMedication($this->id_medicamento, $this->id_usuario)) {
                return false;
            }

            $query = "INSERT INTO gasto
                      (id_usuario, id_medicamento, descricao, data_compra, quantidade, valor)
                      VALUES (:id_usuario, :id_medicamento, :descricao, :data_compra, :quantidade, :valor)";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_usuario', $this->id_usuario, PDO::PARAM_INT);
            $stmt->bindValue(
                ':id_medicamento',
                $this->id_medicamento,
                $this->id_medicamento === null ? PDO::PARAM_NULL : PDO::PARAM_INT
            );
            $stmt->bindValue(':descricao', $this->descricao, PDO::PARAM_STR);
            $stmt->bindValue(':data_compra', $this->data_compra, PDO::PARAM_STR);
            $stmt->bindValue(':quantidade', $this->quantidade, PDO::PARAM_INT);
            $stmt->bindValue(':valor', $this->valor, PDO::PARAM_STR);
            $stmt->execute();
            $this->id_gasto = (int) Connect::getInstance()->lastInsertId();
            return $this->id_gasto > 0;
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function update(array $data, int $idGasto, int $idUsuario): bool
    {
        try {
            if (!$this->ownsMedication($data['id_medicamento'], $idUsuario)) {
                return false;
            }

            $exists = Connect::getInstance()->prepare(
                "SELECT 1 FROM gasto WHERE id_gasto = :id_gasto AND id_usuario = :id_usuario LIMIT 1"
            );
            $exists->bindValue(':id_gasto', $idGasto, PDO::PARAM_INT);
            $exists->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $exists->execute();
            if (!$exists->fetchColumn()) {
                return false;
            }

            $query = "UPDATE gasto
                      SET id_medicamento = :id_medicamento,
                          descricao = :descricao,
                          data_compra = :data_compra,
                          quantidade = :quantidade,
                          valor = :valor
                      WHERE id_gasto = :id_gasto AND id_usuario = :id_usuario";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(
                ':id_medicamento',
                $data['id_medicamento'],
                $data['id_medicamento'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT
            );
            $stmt->bindValue(':descricao', $data['descricao'], PDO::PARAM_STR);
            $stmt->bindValue(':data_compra', $data['data_compra'], PDO::PARAM_STR);
            $stmt->bindValue(':quantidade', $data['quantidade'], PDO::PARAM_INT);
            $stmt->bindValue(':valor', $data['valor'], PDO::PARAM_STR);
            $stmt->bindValue(':id_gasto', $idGasto, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function delete(int $idGasto, int $idUsuario): bool
    {
        try {
            $query = "DELETE FROM gasto
                      WHERE id_gasto = :id_gasto AND id_usuario = :id_usuario";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_gasto', $idGasto, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    private function ownsMedication(?int $idMedicamento, int $idUsuario): bool
    {
        if ($idMedicamento === null) {
            return true;
        }

        $query = "SELECT 1 FROM medicamento
                  WHERE id_medicamento = :id_medicamento
                    AND id_usuario = :id_usuario
                  LIMIT 1";
        $stmt = Connect::getInstance()->prepare($query);
        $stmt->bindValue(':id_medicamento', $idMedicamento, PDO::PARAM_INT);
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        return (bool) $stmt->fetchColumn();
    }
}
