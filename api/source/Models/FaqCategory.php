<?php

namespace Source\Models;

use Source\Core\Connect;

class FaqCategory
{
    private ?int $idCategoriaFaq;
    private ?string $nome;

    public function __construct(?int $idCategoriaFaq = null, ?string $nome = null)
    {
        $this->idCategoriaFaq = $idCategoriaFaq;
        $this->nome = $nome;
    }

    public function getIdCategoriaFaq(): ?int
    {
        return $this->idCategoriaFaq;
    }

    public function getNome(): ?string
    {
        return $this->nome;
    }

    public function setIdCategoriaFaq(int $idCategoriaFaq): void
    {
        $this->idCategoriaFaq = $idCategoriaFaq;
    }

    public function setNome(string $nome): void
    {
        $this->nome = $nome;
    }

    public function listAll(): array
    {
        $query = "SELECT * FROM categoria_faq
                  WHERE ativo = 1
                  ORDER BY nome, id_categoria_faq";
        $stmt = Connect::getInstance()->query($query);
        return $stmt->fetchAll();
    }

    public function listById(int $id): object|bool
    {
        $query = "SELECT * FROM categoria_faq
                  WHERE id_categoria_faq = :id AND ativo = 1";
        $stmt = Connect::getInstance()->prepare($query);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch() ?: false;
    }

    public function insert(): bool
    {
        $query = "INSERT INTO categoria_faq (nome) VALUES (:nome)";
        $stmt = Connect::getInstance()->prepare($query);
        $stmt->bindValue(':nome', $this->nome, \PDO::PARAM_STR);

        if (!$stmt->execute()) {
            return false;
        }

        $this->idCategoriaFaq = (int) Connect::getInstance()->lastInsertId();
        return true;
    }

    public function update(array $data): bool
    {
        $id = $data['id_categoria_faq'] ?? $data['categoryId'] ?? null;
        if (!$id || !isset($data['nome'])) {
            return false;
        }

        $exists = Connect::getInstance()->prepare(
            "SELECT 1 FROM categoria_faq WHERE id_categoria_faq = :id AND ativo = 1"
        );
        $exists->bindValue(':id', $id, \PDO::PARAM_INT);
        $exists->execute();
        if (!$exists->fetchColumn()) {
            return false;
        }

        $query = "UPDATE categoria_faq
                  SET nome = :nome
                  WHERE id_categoria_faq = :id AND ativo = 1";
        $stmt = Connect::getInstance()->prepare($query);
        $stmt->bindValue(':nome', $data['nome'], \PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function delete(int $id): int|bool
    {
        $query = "SELECT COUNT(*) FROM faq WHERE id_categoria_faq = :id";
        $stmt = Connect::getInstance()->prepare($query);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        if ((int) $stmt->fetchColumn() > 0) {
            return 409;
        }

        $query = "UPDATE categoria_faq
                  SET ativo = 0
                  WHERE id_categoria_faq = :id AND ativo = 1";
        $stmt = Connect::getInstance()->prepare($query);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}
