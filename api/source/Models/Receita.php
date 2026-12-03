<?php

namespace Source\Models;

use PDO;
use PDOException;
use Source\Core\Connect;

class Receita
{
    private ?int $id_receita;
    private ?int $id_usuario;
    private ?string $medico;
    private ?string $data_emissao;
    private ?string $validade;
    private ?string $observacao;
    private ?array $id_medicamentos;
    private ?string $errorMessage = null;

    public function __construct(
        ?int $id_receita = null,
        ?int $id_usuario = null,
        ?string $medico = null,
        ?string $data_emissao = null,
        ?string $validade = null,
        ?string $observacao = null,
        ?array $id_medicamentos = null
    ) {
        $this->id_receita = $id_receita;
        $this->id_usuario = $id_usuario;
        $this->medico = $medico;
        $this->data_emissao = $data_emissao;
        $this->validade = $validade;
        $this->observacao = $observacao;
        $this->id_medicamentos = $id_medicamentos;
    }

    public function getIdReceita(): ?int
    {
        return $this->id_receita;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function listAll(int $idUsuario): array
    {
        try {
            return $this->fetchRecipes('r.id_usuario = :id_usuario', [
                ':id_usuario' => $idUsuario
            ]);
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return [];
        }
    }

    public function listById(int $idReceita, int $idUsuario): object|false
    {
        try {
            $recipes = $this->fetchRecipes(
                'r.id_receita = :id_receita AND r.id_usuario = :id_usuario',
                [
                    ':id_receita' => $idReceita,
                    ':id_usuario' => $idUsuario
                ]
            );
            return $recipes[0] ?? false;
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function insert(): bool
    {
        if ($this->id_usuario === null || $this->medico === null || $this->validade === null) {
            return false;
        }

        try {
            $connection = Connect::getInstance();
            $connection->beginTransaction();

            $query = "INSERT INTO receita
                      (id_usuario, medico, data_emissao, validade, observacao)
                      VALUES (:id_usuario, :medico, :data_emissao, :validade, :observacao)";
            $stmt = $connection->prepare($query);
            $stmt->bindValue(':id_usuario', $this->id_usuario, PDO::PARAM_INT);
            $stmt->bindValue(':medico', $this->medico, PDO::PARAM_STR);
            $stmt->bindValue(
                ':data_emissao',
                $this->data_emissao,
                $this->data_emissao === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $stmt->bindValue(':validade', $this->validade, PDO::PARAM_STR);
            $stmt->bindValue(
                ':observacao',
                $this->observacao,
                $this->observacao === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $stmt->execute();
            $this->id_receita = (int) $connection->lastInsertId();

            if (!$this->saveMedicationLinks($connection, $this->id_receita, $this->id_usuario, $this->id_medicamentos ?? [])) {
                $connection->rollBack();
                return false;
            }

            $connection->commit();
            return true;
        } catch (PDOException $exception) {
            if (isset($connection) && $connection->inTransaction()) {
                $connection->rollBack();
            }
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function update(array $data, int $idReceita, int $idUsuario): bool
    {
        if (
            !isset($data['medico'], $data['validade'])
            || !array_key_exists('data_emissao', $data)
            || !array_key_exists('observacao', $data)
        ) {
            return false;
        }

        try {
            $connection = Connect::getInstance();
            $connection->beginTransaction();

            $exists = $connection->prepare(
                "SELECT 1 FROM receita WHERE id_receita = :id_receita AND id_usuario = :id_usuario LIMIT 1"
            );
            $exists->bindValue(':id_receita', $idReceita, PDO::PARAM_INT);
            $exists->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $exists->execute();
            if (!$exists->fetchColumn()) {
                $connection->rollBack();
                return false;
            }

            $query = "UPDATE receita
                      SET medico = :medico,
                          data_emissao = :data_emissao,
                          validade = :validade,
                          observacao = :observacao
                      WHERE id_receita = :id_receita AND id_usuario = :id_usuario";
            $stmt = $connection->prepare($query);
            $stmt->bindValue(':medico', $data['medico'], PDO::PARAM_STR);
            $stmt->bindValue(
                ':data_emissao',
                $data['data_emissao'],
                $data['data_emissao'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $stmt->bindValue(':validade', $data['validade'], PDO::PARAM_STR);
            $stmt->bindValue(
                ':observacao',
                $data['observacao'],
                $data['observacao'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $stmt->bindValue(':id_receita', $idReceita, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();

            if (array_key_exists('id_medicamentos', $data)
                && !$this->saveMedicationLinks($connection, $idReceita, $idUsuario, $data['id_medicamentos'])) {
                $connection->rollBack();
                return false;
            }

            $connection->commit();
            return true;
        } catch (PDOException $exception) {
            if (isset($connection) && $connection->inTransaction()) {
                $connection->rollBack();
            }
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function delete(int $idReceita, int $idUsuario): bool
    {
        try {
            $query = "DELETE FROM receita
                      WHERE id_receita = :id_receita AND id_usuario = :id_usuario";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id_receita', $idReceita, PDO::PARAM_INT);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    private function saveMedicationLinks(PDO $connection, int $idReceita, int $idUsuario, array $idMedicamentos): bool
    {
        $idMedicamentos = array_values(array_unique(array_map('intval', $idMedicamentos)));
        if ($idMedicamentos !== []) {
            $placeholders = [];
            foreach ($idMedicamentos as $index => $idMedicamento) {
                $placeholders[] = ':id_medicamento_' . $index;
            }

            $query = "SELECT COUNT(*)
                      FROM medicamento
                      WHERE id_usuario = :id_usuario
                        AND id_medicamento IN (" . implode(', ', $placeholders) . ")";
            $stmt = $connection->prepare($query);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            foreach ($idMedicamentos as $index => $idMedicamento) {
                $stmt->bindValue(':id_medicamento_' . $index, $idMedicamento, PDO::PARAM_INT);
            }
            $stmt->execute();
            if ((int) $stmt->fetchColumn() !== count($idMedicamentos)) {
                return false;
            }
        }

        $stmt = $connection->prepare(
            "DELETE FROM receita_medicamento WHERE id_receita = :id_receita"
        );
        $stmt->bindValue(':id_receita', $idReceita, PDO::PARAM_INT);
        $stmt->execute();

        if ($idMedicamentos === []) {
            return true;
        }

        $values = [];
        foreach (array_keys($idMedicamentos) as $index) {
            $values[] = '(:id_receita_' . $index . ', :id_medicamento_' . $index . ')';
        }
        $query = "INSERT INTO receita_medicamento (id_receita, id_medicamento)
                  VALUES " . implode(', ', $values);
        $stmt = $connection->prepare($query);
        foreach ($idMedicamentos as $index => $idMedicamento) {
            $stmt->bindValue(':id_receita_' . $index, $idReceita, PDO::PARAM_INT);
            $stmt->bindValue(':id_medicamento_' . $index, $idMedicamento, PDO::PARAM_INT);
        }
        return $stmt->execute();
    }

    private function fetchRecipes(string $where, array $values): array
    {
        $query = "SELECT r.*, rm.id_medicamento, m.nome AS medicamento, m.dosagem
                  FROM receita r
                  LEFT JOIN receita_medicamento rm ON rm.id_receita = r.id_receita
                  LEFT JOIN medicamento m
                    ON m.id_medicamento = rm.id_medicamento AND m.id_usuario = r.id_usuario
                  WHERE {$where}
                  ORDER BY r.validade DESC, r.id_receita, m.nome";
        $stmt = Connect::getInstance()->prepare($query);
        foreach ($values as $placeholder => $value) {
            $stmt->bindValue($placeholder, $value, PDO::PARAM_INT);
        }
        $stmt->execute();

        $recipes = [];
        while ($row = $stmt->fetch()) {
            $id = (int) $row->id_receita;
            if (!isset($recipes[$id])) {
                $recipe = clone $row;
                unset($recipe->id_medicamento, $recipe->medicamento, $recipe->dosagem);
                $recipe->medicamentos = [];
                $recipes[$id] = $recipe;
            }
            if ($row->id_medicamento !== null && $row->medicamento !== null) {
                $recipes[$id]->medicamentos[] = [
                    'id_medicamento' => (int) $row->id_medicamento,
                    'nome' => $row->medicamento,
                    'dosagem' => $row->dosagem
                ];
            }
        }

        return array_values($recipes);
    }
}
