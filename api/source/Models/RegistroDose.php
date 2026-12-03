<?php

namespace Source\Models;

use PDO;
use PDOException;
use Source\Core\Connect;

class RegistroDose
{
    private ?int $id_registro;
    private ?int $id_horario;
    private ?string $data_prevista;
    private ?string $status;
    private ?string $data_hora_tomada;
    private ?int $id_usuario_registro;
    private ?string $errorMessage = null;

    public function __construct(
        ?int $id_registro = null,
        ?int $id_horario = null,
        ?string $data_prevista = null,
        ?string $status = null,
        ?string $data_hora_tomada = null,
        ?int $id_usuario_registro = null
    ) {
        $this->id_registro = $id_registro;
        $this->id_horario = $id_horario;
        $this->data_prevista = $data_prevista;
        $this->status = $status;
        $this->data_hora_tomada = $data_hora_tomada;
        $this->id_usuario_registro = $id_usuario_registro;
    }

    public function getIdRegistro(): ?int
    {
        return $this->id_registro;
    }

    public function getIdHorario(): ?int
    {
        return $this->id_horario;
    }

    public function getDataPrevista(): ?string
    {
        return $this->data_prevista;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function getDataHoraTomada(): ?string
    {
        return $this->data_hora_tomada;
    }

    public function getIdUsuarioRegistro(): ?int
    {
        return $this->id_usuario_registro;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function canViewUser(int $idTitular, int $idActor): bool
    {
        try {
            $query = "SELECT 1
                      FROM usuario u
                      WHERE u.id_usuario = :id_titular
                        AND (
                            u.id_usuario = :id_actor_owner
                            OR EXISTS (
                                SELECT 1
                                FROM compartilhamento_acesso ca
                                WHERE ca.id_titular = u.id_usuario
                                  AND ca.id_cuidador = :id_actor_caregiver
                                  AND ca.status = 'ATIVO'
                            )
                        )
                      LIMIT 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_titular', $idTitular, PDO::PARAM_INT);
            $stmt->bindValue(':id_actor_owner', $idActor, PDO::PARAM_INT);
            $stmt->bindValue(':id_actor_caregiver', $idActor, PDO::PARAM_INT);
            $stmt->execute();
            return (bool) $stmt->fetchColumn();
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function canRegisterForUser(int $idTitular, int $idActor): bool
    {
        try {
            $query = "SELECT 1
                      FROM usuario u
                      WHERE u.id_usuario = :id_titular
                        AND (
                            u.id_usuario = :id_actor_owner
                            OR EXISTS (
                                SELECT 1
                                FROM compartilhamento_acesso ca
                                WHERE ca.id_titular = u.id_usuario
                                  AND ca.id_cuidador = :id_actor_caregiver
                                  AND ca.status = 'ATIVO'
                                  AND ca.pode_registrar_dose = 1
                            )
                        )
                      LIMIT 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_titular', $idTitular, PDO::PARAM_INT);
            $stmt->bindValue(':id_actor_owner', $idActor, PDO::PARAM_INT);
            $stmt->bindValue(':id_actor_caregiver', $idActor, PDO::PARAM_INT);
            $stmt->execute();
            return (bool) $stmt->fetchColumn();
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function generateForDate(int $idTitular, string $date, int $idActor): bool
    {
        try {
            if (!$this->canRegisterForUser($idTitular, $idActor)) {
                return false;
            }

            $query = "INSERT INTO registro_dose (id_horario, data_prevista)
                      SELECT h.id_horario, :data_prevista
                      FROM horario_medicamento h
                      JOIN medicamento m ON m.id_medicamento = h.id_medicamento
                      WHERE m.id_usuario = :id_titular
                        AND m.ativo = 1
                        AND m.data_inicio <= :data_inicio
                        AND (m.duracao_dias IS NULL OR
                             :data_fim < DATE_ADD(m.data_inicio, INTERVAL m.duracao_dias DAY))
                      ON DUPLICATE KEY UPDATE id_registro = id_registro";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':data_prevista', $date, PDO::PARAM_STR);
            $stmt->bindValue(':id_titular', $idTitular, PDO::PARAM_INT);
            $stmt->bindValue(':data_inicio', $date, PDO::PARAM_STR);
            $stmt->bindValue(':data_fim', $date, PDO::PARAM_STR);
            return $stmt->execute();
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function listByDate(int $idTitular, string $date, int $idActor): array|false
    {
        if (!$this->canViewUser($idTitular, $idActor)) {
            return false;
        }

        try {
            $query = "SELECT r.*, h.hora, m.id_medicamento, m.nome AS medicamento, m.dosagem
                      FROM registro_dose r
                      JOIN horario_medicamento h ON h.id_horario = r.id_horario
                      JOIN medicamento m ON m.id_medicamento = h.id_medicamento
                      WHERE m.id_usuario = :id_titular
                        AND r.data_prevista = :data_prevista
                      ORDER BY h.hora, r.id_registro";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_titular', $idTitular, PDO::PARAM_INT);
            $stmt->bindValue(':data_prevista', $date, PDO::PARAM_STR);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function markStatus(int $idRegistro, string $status, int $idActor): object|int|false
    {
        if (!in_array($status, ['TOMADO', 'NAO_TOMADO'], true)) {
            return false;
        }

        try {
            $query = "SELECT r.status, m.id_usuario AS id_titular
                      FROM registro_dose r
                      JOIN horario_medicamento h ON h.id_horario = r.id_horario
                      JOIN medicamento m ON m.id_medicamento = h.id_medicamento
                      WHERE r.id_registro = :id_registro
                      LIMIT 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_registro', $idRegistro, PDO::PARAM_INT);
            $stmt->execute();
            $record = $stmt->fetch();
            if (!$record) {
                return 404;
            }

            if (!$this->canRegisterForUser((int) $record->id_titular, $idActor)) {
                return $this->errorMessage === null ? 403 : false;
            }
            if ($record->status !== 'PENDENTE') {
                return 409;
            }

            $query = "UPDATE registro_dose
                      SET status = :status,
                          data_hora_tomada = CASE WHEN :taken = 1 THEN NOW() ELSE NULL END,
                          id_usuario_registro = :id_usuario_registro
                      WHERE id_registro = :id_registro AND status = 'PENDENTE'";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':status', $status, PDO::PARAM_STR);
            $stmt->bindValue(':taken', $status === 'TOMADO' ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario_registro', $idActor, PDO::PARAM_INT);
            $stmt->bindValue(':id_registro', $idRegistro, PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->rowCount() === 0) {
                return 409;
            }

            return $this->fetchById($idRegistro);
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    private function fetchById(int $idRegistro): object|false
    {
        $query = "SELECT r.*, h.hora, m.id_medicamento, m.nome AS medicamento, m.dosagem
                  FROM registro_dose r
                  JOIN horario_medicamento h ON h.id_horario = r.id_horario
                  JOIN medicamento m ON m.id_medicamento = h.id_medicamento
                  WHERE r.id_registro = :id_registro";
        $stmt = Connect::getInstance()->prepare($query);
        $stmt->bindValue(':id_registro', $idRegistro, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }
}
