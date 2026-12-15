<?php

namespace Source\Models;

use Source\Core\Connect;

class Faq
{
    private ?int $idFaq;
    private ?int $idAdmin;
    private ?int $idCategoriaFaq;
    private ?string $pergunta;
    private ?string $resposta;
    private ?int $publicada;
    private ?int $ordem;

    public function __construct(
        ?int $idFaq = null,
        ?int $idAdmin = null,
        ?string $pergunta = null,
        ?string $resposta = null,
        ?int $publicada = null,
        ?int $ordem = null,
        ?int $idCategoriaFaq = null
    ) {
        $this->idFaq = $idFaq;
        $this->idAdmin = $idAdmin;
        $this->idCategoriaFaq = $idCategoriaFaq;
        $this->pergunta = $pergunta;
        $this->resposta = $resposta;
        $this->publicada = $publicada;
        $this->ordem = $ordem;
    }

    public function getIdFaq(): ?int
    {
        return $this->idFaq;
    }

    public function getIdAdmin(): ?int
    {
        return $this->idAdmin;
    }

    public function getIdCategoriaFaq(): ?int
    {
        return $this->idCategoriaFaq;
    }

    public function getPergunta(): ?string
    {
        return $this->pergunta;
    }

    public function getResposta(): ?string
    {
        return $this->resposta;
    }

    public function getPublicada(): ?int
    {
        return $this->publicada;
    }

    public function getOrdem(): ?int
    {
        return $this->ordem;
    }

    public function setIdFaq(int $idFaq): void
    {
        $this->idFaq = $idFaq;
    }

    public function setIdAdmin(?int $idAdmin): void
    {
        $this->idAdmin = $idAdmin;
    }

    public function setIdCategoriaFaq(?int $idCategoriaFaq): void
    {
        $this->idCategoriaFaq = $idCategoriaFaq;
    }

    public function setPergunta(string $pergunta): void
    {
        $this->pergunta = $pergunta;
    }

    public function setResposta(string $resposta): void
    {
        $this->resposta = $resposta;
    }

    public function setPublicada(int $publicada): void
    {
        $this->publicada = $publicada;
    }

    public function setOrdem(int $ordem): void
    {
        $this->ordem = $ordem;
    }

    public function listAll(bool $includeUnpublished = false): array
    {
        $publishedCondition = $includeUnpublished ? "" : "WHERE faq.publicada = 1";
        $query = "SELECT faq.*, categoria_faq.nome AS categoria_nome
                  FROM faq
                  LEFT JOIN categoria_faq ON faq.id_categoria_faq = categoria_faq.id_categoria_faq
                  {$publishedCondition}
                  ORDER BY faq.ordem, faq.id_faq";
        $stmt = Connect::getInstance()->query($query);
        return $stmt->fetchAll();
    }

    public function listById(int $id, bool $includeUnpublished = false): object|bool
    {
        $publishedCondition = $includeUnpublished ? "" : " AND faq.publicada = 1";
        $query = "SELECT faq.*, categoria_faq.nome AS categoria_nome
                  FROM faq
                  LEFT JOIN categoria_faq ON faq.id_categoria_faq = categoria_faq.id_categoria_faq
                  WHERE faq.id_faq = :id{$publishedCondition}";
        $stmt = Connect::getInstance()->prepare($query);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch() ?: false;
    }

    public function insert(): object|array|bool
    {
        $query = "INSERT INTO faq (id_admin, id_categoria_faq, pergunta, resposta, publicada, ordem)
                  VALUES (:id_admin, :id_categoria_faq, :pergunta, :resposta, :publicada, :ordem)";
        $stmt = Connect::getInstance()->prepare($query);
        $stmt->bindValue(':id_admin', $this->idAdmin, $this->idAdmin === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $stmt->bindValue(
            ':id_categoria_faq',
            $this->idCategoriaFaq,
            $this->idCategoriaFaq === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT
        );
        $stmt->bindValue(':pergunta', $this->pergunta, \PDO::PARAM_STR);
        $stmt->bindValue(':resposta', $this->resposta, \PDO::PARAM_STR);
        $stmt->bindValue(':publicada', $this->publicada ?? 0, \PDO::PARAM_INT);
        $stmt->bindValue(':ordem', $this->ordem ?? 0, \PDO::PARAM_INT);

        if (!$stmt->execute()) {
            return false;
        }

        $this->idFaq = (int) Connect::getInstance()->lastInsertId();
        return $this->fetchById($this->idFaq);
    }

    public function update(array $data): object|array|bool
    {
        $faqId = $data['id_faq'] ?? $data['faqId'] ?? $data['id'] ?? null;
        if (!$faqId || !isset($data['pergunta'], $data['resposta'])) {
            return false;
        }

        $fields = ['pergunta = :pergunta', 'resposta = :resposta'];
        $values = [
            ':pergunta' => $data['pergunta'],
            ':resposta' => $data['resposta']
        ];

        foreach (['id_admin', 'id_categoria_faq', 'publicada', 'ordem'] as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = :{$field}";
                $values[":{$field}"] = $data[$field];
            }
        }

        $values[':id_faq'] = $faqId;
        $query = "UPDATE faq SET " . implode(', ', $fields) . " WHERE id_faq = :id_faq";
        $stmt = Connect::getInstance()->prepare($query);
        foreach ($values as $placeholder => $value) {
            $type = $value === null
                ? \PDO::PARAM_NULL
                : (in_array($placeholder, [':pergunta', ':resposta'], true) ? \PDO::PARAM_STR : \PDO::PARAM_INT);
            $stmt->bindValue($placeholder, $value, $type);
        }

        if (!$stmt->execute()) {
            return false;
        }

        return $this->fetchById((int) $faqId);
    }

    public function delete(int $id): bool
    {
        $query = "DELETE FROM faq WHERE id_faq = :id";
        $stmt = Connect::getInstance()->prepare($query);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    private function fetchById(int $id): object|false
    {
        $query = "SELECT faq.*, categoria_faq.nome AS categoria_nome
                  FROM faq
                  LEFT JOIN categoria_faq ON faq.id_categoria_faq = categoria_faq.id_categoria_faq
                  WHERE faq.id_faq = :id";
        $stmt = Connect::getInstance()->prepare($query);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }
}
