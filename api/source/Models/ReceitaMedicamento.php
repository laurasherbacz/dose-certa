<?php

namespace Source\Models;

use PDO;
use PDOException;
use Source\Core\Connect;

class ReceitaMedicamento
{
    private ?int $id_receita;
    private ?int $id_medicamento;
    private ?string $errorMessage = null;

    public function __construct(?int $id_receita = null, ?int $id_medicamento = null)
    {
        $this->id_receita = $id_receita;
        $this->id_medicamento = $id_medicamento;
    }

    public function getIdReceita(): ?int
    {
        return $this->id_receita;
    }

    public function getIdMedicamento(): ?int
    {
        return $this->id_medicamento;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function listAll(int $idUsuario): array
    {
        try {
            $query = "SELECT rm.id_receita, rm.id_medicamento
                      FROM receita_medicamento rm
                      JOIN receita r ON r.id_receita = rm.id_receita
                      JOIN medicamento m ON m.id_medicamento = rm.id_medicamento
                      WHERE r.id_usuario = :id_usuario_receita
                        AND m.id_usuario = :id_usuario_medicamento
                      ORDER BY rm.id_receita, rm.id_medicamento";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_usuario_receita', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario_medicamento', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return [];
        }
    }

    public function listByIdReceita(int $idReceita, int $idUsuario): array
    {
        try {
            $query = "SELECT rm.id_receita, rm.id_medicamento
                      FROM receita_medicamento rm
                      JOIN receita r ON r.id_receita = rm.id_receita
                      JOIN medicamento m ON m.id_medicamento = rm.id_medicamento
                      WHERE rm.id_receita = :id_receita
                        AND r.id_usuario = :id_usuario_receita
                        AND m.id_usuario = :id_usuario_medicamento
                      ORDER BY rm.id_medicamento";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_receita', $idReceita, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario_receita', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario_medicamento', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return [];
        }
    }

    public function insert(int $idUsuario): bool
    {
        try {
            $query = "INSERT INTO receita_medicamento (id_receita, id_medicamento)
                      SELECT r.id_receita, m.id_medicamento
                      FROM receita r
                      JOIN medicamento m ON m.id_medicamento = :id_medicamento
                      WHERE r.id_receita = :id_receita
                        AND r.id_usuario = :id_usuario_receita
                        AND m.id_usuario = :id_usuario_medicamento";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_medicamento', $this->id_medicamento, PDO::PARAM_INT);
            $stmt->bindValue(':id_receita', $this->id_receita, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario_receita', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario_medicamento', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function update(int $novoIdMedicamento, int $idUsuario): bool
    {
        try {
            $query = "UPDATE receita_medicamento rm
                      JOIN receita r ON r.id_receita = rm.id_receita
                      JOIN medicamento antigo ON antigo.id_medicamento = rm.id_medicamento
                      JOIN medicamento novo ON novo.id_medicamento = :id_medicamento_novo
                      SET rm.id_medicamento = :id_medicamento_atualizado
                      WHERE rm.id_receita = :id_receita
                        AND rm.id_medicamento = :id_medicamento_atual
                        AND r.id_usuario = :id_usuario_receita
                        AND antigo.id_usuario = :id_usuario_antigo
                        AND novo.id_usuario = :id_usuario_novo";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_medicamento_novo', $novoIdMedicamento, PDO::PARAM_INT);
            $stmt->bindValue(':id_medicamento_atualizado', $novoIdMedicamento, PDO::PARAM_INT);
            $stmt->bindValue(':id_receita', $this->id_receita, PDO::PARAM_INT);
            $stmt->bindValue(':id_medicamento_atual', $this->id_medicamento, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario_receita', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario_antigo', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario_novo', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function delete(int $idUsuario): bool
    {
        try {
            $query = "DELETE rm
                      FROM receita_medicamento rm
                      JOIN receita r ON r.id_receita = rm.id_receita
                      JOIN medicamento m ON m.id_medicamento = rm.id_medicamento
                      WHERE rm.id_receita = :id_receita
                        AND rm.id_medicamento = :id_medicamento
                        AND r.id_usuario = :id_usuario_receita
                        AND m.id_usuario = :id_usuario_medicamento";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_receita', $this->id_receita, PDO::PARAM_INT);
            $stmt->bindValue(':id_medicamento', $this->id_medicamento, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario_receita', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario_medicamento', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }
}
