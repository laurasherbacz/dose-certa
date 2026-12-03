<?php

namespace Source\Controller;

use Source\Core\JWTToken;
use Source\Models\FaqCategory;

class FaqsCategories extends Api
{
    public function faqsCategoryList(): void
    {
        $category = new FaqCategory();
        $this->call(
            200,
            "success",
            "Lista de categorias de FAQ",
            "success"
        )->back($category->listAll());
    }

    public function faqsCategoryListById(array $data): void
    {
        $categoryId = $this->categoryId($data['categoryId'] ?? null);
        if ($categoryId === null) {
            $this->call(400, "bad_request", "ID da categoria inválido.", "error")->back();
            return;
        }

        $category = (new FaqCategory())->listById($categoryId);
        if ($category === false) {
            $this->call(404, "not_found", "Categoria de FAQ não encontrada.", "error")->back();
            return;
        }

        $this->call(200, "success", "Categoria de FAQ encontrada.", "success")->back($category);
    }

    public function faqsCategoriesCreate(array $data): void
    {
        if (!$this->isAdmin()) {
            $this->call(403, "forbidden", "Apenas administradores podem alterar categorias de FAQ.", "error")->back();
            return;
        }

        $name = $data['nome'] ?? null;
        if (!is_string($name) || trim($name) === '') {
            $this->call(400, "bad_request", "O campo nome é obrigatório.", "error")->back();
            return;
        }

        $category = new FaqCategory(null, trim($name));
        if (!$category->insert()) {
            $this->call(500, "internal_server_error", "Não foi possível cadastrar a categoria.", "error")->back();
            return;
        }

        $record = $category->listById((int) $category->getIdCategoriaFaq());
        $this->call(201, "created", "Categoria de FAQ criada com sucesso.", "success")->back($record);
    }

    public function faqCategoryUpdate(array $data): void
    {
        if (!$this->isAdmin()) {
            $this->call(403, "forbidden", "Apenas administradores podem alterar categorias de FAQ.", "error")->back();
            return;
        }

        $categoryId = $this->categoryId($data['categoryId'] ?? null);
        $name = $data['nome'] ?? null;
        if ($categoryId === null || !is_string($name) || trim($name) === '') {
            $this->call(400, "bad_request", "ID e nome da categoria são obrigatórios.", "error")->back();
            return;
        }

        $category = new FaqCategory();
        if (!$category->update([
            'categoryId' => $categoryId,
            'nome' => trim($name)
        ])) {
            $this->call(404, "not_found", "Categoria de FAQ não encontrada.", "error")->back();
            return;
        }

        $record = $category->listById($categoryId);
        $this->call(200, "success", "Categoria de FAQ atualizada com sucesso.", "success")->back($record);
    }

    public function faqCategoryDelete(array $data): void
    {
        if (!$this->isAdmin()) {
            $this->call(403, "forbidden", "Apenas administradores podem alterar categorias de FAQ.", "error")->back();
            return;
        }

        $categoryId = $this->categoryId($data['categoryId'] ?? null);
        if ($categoryId === null) {
            $this->call(400, "bad_request", "ID da categoria inválido.", "error")->back();
            return;
        }

        $result = (new FaqCategory())->delete($categoryId);
        if ($result === 409) {
            $this->call(409, "conflict", "A categoria está vinculada a um FAQ.", "error")->back();
            return;
        }
        if ($result === false) {
            $this->call(404, "not_found", "Categoria de FAQ não encontrada.", "error")->back();
            return;
        }

        $this->call(200, "success", "Categoria de FAQ removida com sucesso.", "success")->back();
    }

    private function categoryId(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id !== false && $id > 0 ? $id : null;
    }

    private function isAdmin(): bool
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            return false;
        }

        $token = (new JWTToken())->decode($matches[1]);
        return is_object($token)
            && isset($token->data->perfil)
            && strtoupper((string) $token->data->perfil) === 'ADMIN';
    }
}
