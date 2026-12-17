<?php

namespace Source\Models;

use PDO;
use PDOException;
use Source\Core\Connect;

class CatalogoMedicamento
{
    private ?int $id_catalogo = null;
    private ?int $id_categoria = null;
    private ?string $nome = null;
    private ?string $dosagem_padrao = null;
    private ?int $ativo = null;
    private ?string $errorMessage = null;

    public function __construct(
        ?int $id_catalogo = null,
        ?int $id_categoria = null,
        ?string $nome = null,
        ?string $dosagem_padrao = null,
        ?int $ativo = null
    ) {
        $this->id_catalogo = $id_catalogo;
        $this->id_categoria = $id_categoria;
        $this->nome = $nome;
        $this->dosagem_padrao = $dosagem_padrao;
        $this->ativo = $ativo;
    }

    public function getIdCategoria(): ?int
    {
        return $this->id_categoria;
    }

    public function setIdCategoria(int $id): void
    {
        $this->id_categoria = $id;
    }

    public function getNome(): ?string
    {
        return $this->nome;
    }

    public function setNome(string $nome): void
    {
        $this->nome = $nome;
    }

    public function getDosagemPadrao(): ?string
    {
        return $this->dosagem_padrao;
    }

    public function setDosagemPadrao(string $dosagem): void
    {
        $this->dosagem_padrao = $dosagem;
    }

    public function setAtivo(int $ativo): void
    {
        $this->ativo = $ativo;
    }

    public function getAtivo(): ?int
    {
        return $this->ativo;
    }

    public function getIdCatalogo(): ?int
    {
        return $this->id_catalogo;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function listAll(): array
    {
        try {
            $query = "SELECT c.*, cat.nome AS nome_categoria
                      FROM catalogo_medicamento c
                      INNER JOIN categoria_medicamento cat
                        ON cat.id_categoria = c.id_categoria
                      ORDER BY c.id_catalogo ASC";
            return Connect::getInstance()->query($query)->fetchAll();
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return [];
        }
    }

    public function listById(int $id): object|false
    {
        try {
            $query = "SELECT c.*, cat.nome AS nome_categoria
                      FROM catalogo_medicamento c
                      INNER JOIN categoria_medicamento cat
                        ON cat.id_categoria = c.id_categoria
                      WHERE c.id_catalogo = :id
                      LIMIT 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch();
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function listPaginator(int $page, int $perPage): array
    {
        try {
            $connection = Connect::getInstance();
            $total = (int)$connection->query(
                "SELECT COUNT(*) FROM catalogo_medicamento"
            )->fetchColumn();

            $stmt = $connection->prepare(
                "SELECT c.*, cat.nome AS nome_categoria
                 FROM catalogo_medicamento c
                 INNER JOIN categoria_medicamento cat
                   ON cat.id_categoria = c.id_categoria
                 ORDER BY c.id_catalogo ASC
                 LIMIT :limit OFFSET :offset"
            );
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
            $stmt = Connect::getInstance()->prepare(
                "INSERT INTO catalogo_medicamento
                 (id_categoria, nome, dosagem_padrao, ativo)
                 VALUES (:id_categoria, :nome, :dosagem_padrao, :ativo)"
            );
            $stmt->execute([
                ':id_categoria' => $this->id_categoria,
                ':nome' => $this->nome,
                ':dosagem_padrao' => $this->dosagem_padrao,
                ':ativo' => $this->ativo ?? 1
            ]);
            $this->id_catalogo = (int)Connect::getInstance()->lastInsertId();
            return true;
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function update(array $data, int $id): bool
    {
        try {
            $stmt = Connect::getInstance()->prepare(
                "UPDATE catalogo_medicamento
                 SET id_categoria = :id_categoria,
                     nome = :nome,
                     dosagem_padrao = :dosagem_padrao,
                     ativo = :ativo
                 WHERE id_catalogo = :id"
            );
            return $stmt->execute([
                ':id_categoria' => $data['id_categoria'],
                ':nome' => $data['nome'],
                ':dosagem_padrao' => $data['dosagem_padrao'],
                ':ativo' => $data['ativo'],
                ':id' => $id
            ]);
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function delete(int $id): bool
    {
        try {
            $stmt = Connect::getInstance()->prepare(
                "UPDATE catalogo_medicamento SET ativo = 0
                 WHERE id_catalogo = :id AND ativo = 1"
            );
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function listImages(int $catalogId): ?array
    {
        try {
            $stmt = Connect::getInstance()->prepare(
                "SELECT id_imagem, id_catalogo, caminho, texto_alt, ordem, criado_em
                 FROM catalogo_medicamento_imagem
                 WHERE id_catalogo = :id_catalogo
                 ORDER BY ordem ASC, id_imagem ASC"
            );
            $stmt->execute([':id_catalogo' => $catalogId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return null;
        }
    }

    public function insertImage(int $catalogId, string $path, ?string $altText = null): int|false
    {
        try {
            $stmt = Connect::getInstance()->prepare(
                "INSERT INTO catalogo_medicamento_imagem
                 (id_catalogo, caminho, texto_alt)
                 VALUES (:id_catalogo, :caminho, :texto_alt)"
            );
            $stmt->execute([
                ':id_catalogo' => $catalogId,
                ':caminho' => $path,
                ':texto_alt' => $altText
            ]);
            return (int)Connect::getInstance()->lastInsertId();
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }

    public function findImage(int $catalogId, int $imageId): object|false|null
    {
        try {
            $stmt = Connect::getInstance()->prepare(
                "SELECT id_imagem, caminho
                 FROM catalogo_medicamento_imagem
                 WHERE id_catalogo = :id_catalogo AND id_imagem = :id_imagem
                 LIMIT 1"
            );
            $stmt->execute([
                ':id_catalogo' => $catalogId,
                ':id_imagem' => $imageId
            ]);
            $record = $stmt->fetch(PDO::FETCH_OBJ);
            return $record ?: false;
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return null;
        }
    }

    public function deleteImage(int $catalogId, int $imageId): bool
    {
        try {
            $stmt = Connect::getInstance()->prepare(
                "DELETE FROM catalogo_medicamento_imagem
                 WHERE id_catalogo = :id_catalogo AND id_imagem = :id_imagem"
            );
            $stmt->execute([
                ':id_catalogo' => $catalogId,
                ':id_imagem' => $imageId
            ]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $exception) {
            $this->errorMessage = $exception->getMessage();
            return false;
        }
    }
}
