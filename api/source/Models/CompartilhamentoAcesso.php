<?php

namespace Source\Models;

use PDO;
use PDOException;
use Source\Core\Connect;

class CompartilhamentoAcesso
{
    private ?int $id_compartilhamento;
    private ?int $id_titular;
    private ?int $id_cuidador;
    private ?string $status;
    private ?int $pode_registrar_dose;
    private ?string $criado_em;
    private ?string $errorMessage = null;
    private ?string $errorCode = null;

    public function __construct(
        ?int $id_compartilhamento = null,
        ?int $id_titular = null,
        ?int $id_cuidador = null,
        ?string $status = null,
        ?int $pode_registrar_dose = null,
        ?string $criado_em = null
    ) {
        $this->id_compartilhamento = $id_compartilhamento;
        $this->id_titular = $id_titular;
        $this->id_cuidador = $id_cuidador;
        $this->status = $status;
        $this->pode_registrar_dose = $pode_registrar_dose;
        $this->criado_em = $criado_em;
    }

    public function getIdCompartilhamento(): ?int
    {
        return $this->id_compartilhamento;
    }

    public function getIdTitular(): ?int
    {
        return $this->id_titular;
    }

    public function getIdCuidador(): ?int
    {
        return $this->id_cuidador;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function getPodeRegistrarDose(): ?int
    {
        return $this->pode_registrar_dose;
    }

    public function getCriadoEm(): ?string
    {
        return $this->criado_em;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    public function listAll(int $idUsuario): array
    {
        try {
            $query = "SELECT ca.*, titular.nome AS titular_nome, cuidador.nome AS cuidador_nome
                      FROM compartilhamento_acesso ca
                      JOIN usuario titular ON titular.id_usuario = ca.id_titular
                      JOIN usuario cuidador ON cuidador.id_usuario = ca.id_cuidador
                      WHERE ca.id_titular = :id_titular
                         OR ca.id_cuidador = :id_cuidador
                      ORDER BY ca.criado_em DESC, ca.id_compartilhamento DESC";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_titular', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':id_cuidador', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $exception) {
            $this->setError($exception);
            return [];
        }
    }

    public function listById(int $idCompartilhamento, int $idUsuario): object|false
    {
        try {
            $query = "SELECT ca.*, titular.nome AS titular_nome, cuidador.nome AS cuidador_nome
                      FROM compartilhamento_acesso ca
                      JOIN usuario titular ON titular.id_usuario = ca.id_titular
                      JOIN usuario cuidador ON cuidador.id_usuario = ca.id_cuidador
                      WHERE ca.id_compartilhamento = :id_compartilhamento
                        AND (ca.id_titular = :id_titular OR ca.id_cuidador = :id_cuidador)
                      LIMIT 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_compartilhamento', $idCompartilhamento, PDO::PARAM_INT);
            $stmt->bindValue(':id_titular', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':id_cuidador', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch();
        } catch (PDOException $exception) {
            $this->setError($exception);
            return false;
        }
    }

    public function insert(): bool
    {
        if ($this->id_titular === null || $this->id_cuidador === null || $this->id_titular === $this->id_cuidador) {
            return false;
        }

        try {
            $query = "INSERT INTO compartilhamento_acesso
                      (id_titular, id_cuidador, status, pode_registrar_dose)
                      SELECT titular.id_usuario, cuidador.id_usuario, :status, :pode_registrar_dose
                      FROM usuario titular
                      JOIN usuario cuidador ON cuidador.id_usuario = :id_cuidador
                      WHERE titular.id_usuario = :id_titular
                        AND titular.ativo = 1
                        AND cuidador.ativo = 1
                        AND titular.id_usuario <> cuidador.id_usuario";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':status', $this->status ?? 'PENDENTE', PDO::PARAM_STR);
            $stmt->bindValue(':pode_registrar_dose', $this->pode_registrar_dose ?? 0, PDO::PARAM_INT);
            $stmt->bindValue(':id_cuidador', $this->id_cuidador, PDO::PARAM_INT);
            $stmt->bindValue(':id_titular', $this->id_titular, PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->rowCount() === 0) {
                return false;
            }

            $this->id_compartilhamento = (int) Connect::getInstance()->lastInsertId();
            return $this->id_compartilhamento > 0;
        } catch (PDOException $exception) {
            $this->setError($exception);
            return false;
        }
    }

    public function update(array $data, int $idCompartilhamento, int $idTitular): bool
    {
        if (!isset($data['status'], $data['pode_registrar_dose'])) {
            return false;
        }

        try {
            $exists = Connect::getInstance()->prepare(
                "SELECT 1
                 FROM compartilhamento_acesso
                 WHERE id_compartilhamento = :id_compartilhamento
                   AND id_titular = :id_titular
                 LIMIT 1"
            );
            $exists->bindValue(':id_compartilhamento', $idCompartilhamento, PDO::PARAM_INT);
            $exists->bindValue(':id_titular', $idTitular, PDO::PARAM_INT);
            $exists->execute();
            if (!$exists->fetchColumn()) {
                return false;
            }

            $query = "UPDATE compartilhamento_acesso
                      SET status = :status,
                          pode_registrar_dose = :pode_registrar_dose
                      WHERE id_compartilhamento = :id_compartilhamento
                        AND id_titular = :id_titular";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':status', $data['status'], PDO::PARAM_STR);
            $stmt->bindValue(':pode_registrar_dose', $data['pode_registrar_dose'], PDO::PARAM_INT);
            $stmt->bindValue(':id_compartilhamento', $idCompartilhamento, PDO::PARAM_INT);
            $stmt->bindValue(':id_titular', $idTitular, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $exception) {
            $this->setError($exception);
            return false;
        }
    }

    public function delete(int $idCompartilhamento, int $idUsuario): bool
    {
        try {
            $query = "DELETE FROM compartilhamento_acesso
                      WHERE id_compartilhamento = :id_compartilhamento
                        AND (id_titular = :id_titular OR id_cuidador = :id_cuidador)";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_compartilhamento', $idCompartilhamento, PDO::PARAM_INT);
            $stmt->bindValue(':id_titular', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':id_cuidador', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch (PDOException $exception) {
            $this->setError($exception);
            return false;
        }
    }

    private function setError(PDOException $exception): void
    {
        $this->errorMessage = $exception->getMessage();
        $this->errorCode = (string) $exception->getCode();
    }
}
