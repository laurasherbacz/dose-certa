<?php

namespace Source\Models;

use PDO;
use PDOException;
use Source\Core\Connect;

class HorarioMedicamento
{
    private ?int $id_horario = null;
    private ?int $id_medicamento = null;
    private ?string $hora = null;
    private ?int $lembrete_ativo = null;
    private ?string $errorMessage = null;

    public function __construct(
        ?int $id_horario = null,
        ?int $id_medicamento = null,
        ?string $hora = null,
        ?int $lembrete_ativo = null
    ) {
        $this->id_horario = $id_horario;
        $this->id_medicamento = $id_medicamento;
        $this->hora = $hora;
        $this->lembrete_ativo = $lembrete_ativo;
    }

    public function getIdHorario(): ?int
    {
        return $this->id_horario;
    }

    public function getIdMedicamento(): ?int
    {
        return $this->id_medicamento;
    }

    public function getHora(): ?string
    {
        return $this->hora;
    }

    public function getLembreteAtivo(): ?int
    {
        return $this->lembrete_ativo;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function listAll(int $idUsuario): array
    {
        try {
            $query = "SELECT h.*, m.nome AS medicamento, m.dosagem
                      FROM horario_medicamento h
                      JOIN medicamento m ON m.id_medicamento = h.id_medicamento
                      WHERE m.id_usuario = :id_usuario AND m.ativo = 1
                      ORDER BY h.hora, h.id_horario";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return [];
        }
    }

    public function listById(int $idHorario, int $idUsuario): object|false
    {
        try {
            $query = "SELECT h.*, m.nome AS medicamento, m.dosagem
                      FROM horario_medicamento h
                      JOIN medicamento m ON m.id_medicamento = h.id_medicamento
                      WHERE h.id_horario = :id_horario
                        AND m.id_usuario = :id_usuario
                        AND m.ativo = 1
                      LIMIT 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_horario', $idHorario, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch();
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function insert(int $idUsuario): bool
    {
        try {
            $query = "INSERT INTO horario_medicamento (id_medicamento, hora, lembrete_ativo)
                      SELECT m.id_medicamento, :hora, :lembrete_ativo
                      FROM medicamento m
                      WHERE m.id_medicamento = :id_medicamento
                        AND m.id_usuario = :id_usuario
                        AND m.ativo = 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':hora', $this->hora, PDO::PARAM_STR);
            $stmt->bindValue(':lembrete_ativo', $this->lembrete_ativo ?? 1, PDO::PARAM_INT);
            $stmt->bindValue(':id_medicamento', $this->id_medicamento, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            if (!$stmt->execute() || $stmt->rowCount() === 0) {
                return false;
            }

            $this->id_horario = (int) Connect::getInstance()->lastInsertId();
            return $this->id_horario > 0;
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function update(array $data, int $idHorario, int $idUsuario): bool
    {
        try {
            $idMedicamento = (int) $data['id_medicamento'];
            $query = "SELECT 1
                      FROM medicamento
                      WHERE id_medicamento = :id_medicamento
                        AND id_usuario = :id_usuario
                        AND ativo = 1
                      LIMIT 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_medicamento', $idMedicamento, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            if (!$stmt->fetchColumn()) {
                return false;
            }

            $query = "UPDATE horario_medicamento h
                      JOIN medicamento m ON m.id_medicamento = h.id_medicamento
                      SET h.id_medicamento = :id_medicamento,
                          h.hora = :hora,
                          h.lembrete_ativo = :lembrete_ativo
                      WHERE h.id_horario = :id_horario
                        AND m.id_usuario = :id_usuario
                        AND m.ativo = 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_medicamento', $idMedicamento, PDO::PARAM_INT);
            $stmt->bindValue(':hora', $data['hora'], PDO::PARAM_STR);
            $stmt->bindValue(':lembrete_ativo', (int) $data['lembrete_ativo'], PDO::PARAM_INT);
            $stmt->bindValue(':id_horario', $idHorario, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            if (!$stmt->execute()) {
                return false;
            }

            $record = $this->listById($idHorario, $idUsuario);
            return $record !== false
                && (int) $record->id_medicamento === $idMedicamento
                && $record->hora === $data['hora']
                && (int) $record->lembrete_ativo === (int) $data['lembrete_ativo'];
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function delete(int $idHorario, int $idUsuario): bool
    {
        try {
            $query = "DELETE h
                      FROM horario_medicamento h
                      JOIN medicamento m ON m.id_medicamento = h.id_medicamento
                      WHERE h.id_horario = :id_horario
                        AND m.id_usuario = :id_usuario";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_horario', $idHorario, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }
}
