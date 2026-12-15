<?php

namespace Source\Controller;

use Source\Core\JWTToken;
use Source\Models\Faq;
use Source\Models\FaqCategory;

class Faqs extends Api
{
    public function faqsListAll(): void
    {
        $faq = new Faq();
        $this->call(
            200,
            "success",
            "Lista de FAQs",
            "success"
        )->back($faq->listAll($this->isAdmin()));
    }

    public function faqsListById(array $data): void
    {
        $faqId = filter_var($data['faqId'] ?? null, FILTER_VALIDATE_INT);
        if ($faqId === false || $faqId <= 0) {
            $this->call(
                400,
                "bad_request",
                "ID do FAQ é obrigatório e deve ser um número inteiro válido",
                "error"
            )->back();
            return;
        }

        $faq = (new Faq())->listById($faqId, $this->isAdmin());
        if ($faq === false) {
            $this->call(
                404,
                "not_found",
                "FAQ não encontrado",
                "error"
            )->back();
            return;
        }

        $this->call(
            200,
            "success",
            "FAQ encontrado",
            "success"
        )->back($faq);
    }

    public function faqInsert(array $data): void
    {
        if (!$this->isAdmin()) {
            $this->call(403, "forbidden", "Apenas administradores podem alterar FAQs.", "error")->back();
            return;
        }

        if (!$this->validPayload($data)) {
            $this->call(
                400,
                "bad_request",
                "Informe pergunta e resposta; categoria, id_admin, publicada e ordem devem ser válidos.",
                "error"
            )->back();
            return;
        }

        $categoryId = $data['id_categoria_faq'] ?? null;
        if ($categoryId !== null && (new FaqCategory())->listById((int) $categoryId) === false) {
            $this->call(404, "not_found", "Categoria de FAQ não encontrada.", "error")->back();
            return;
        }

        $idAdmin = isset($data['id_admin']) ? (int) $data['id_admin'] : null;
        $faq = new Faq(
            null,
            $idAdmin,
            trim($data['pergunta']),
            trim($data['resposta']),
            (int) ($data['publicada'] ?? 0),
            (int) ($data['ordem'] ?? 0),
            isset($data['id_categoria_faq']) ? (int) $data['id_categoria_faq'] : null
        );
        $response = $faq->insert();

        if ($response === false) {
            $this->call(
                500,
                "internal_server_error",
                "Não foi possível cadastrar o FAQ",
                "error"
            )->back();
            return;
        }

        $this->call(
            201,
            "created",
            "FAQ criado com sucesso",
            "success"
        )->back($response);
    }

    public function faqUpdate(array $data): void
    {
        if (!$this->isAdmin()) {
            $this->call(403, "forbidden", "Apenas administradores podem alterar FAQs.", "error")->back();
            return;
        }

        $faqId = filter_var($data['faqId'] ?? null, FILTER_VALIDATE_INT);
        if ($faqId === false || $faqId <= 0 || !$this->validPayload($data)) {
            $this->call(
                400,
                "bad_request",
                "ID ou dados do FAQ inválidos.",
                "error"
            )->back();
            return;
        }

        $categoryId = $data['id_categoria_faq'] ?? null;
        if ($categoryId !== null && (new FaqCategory())->listById((int) $categoryId) === false) {
            $this->call(404, "not_found", "Categoria de FAQ não encontrada.", "error")->back();
            return;
        }

        $data['faqId'] = $faqId;
        $faq = new Faq();
        $response = $faq->update($data);

        if ($response === false) {
            $this->call(
                404,
                "not_found",
                "FAQ não encontrado",
                "error"
            )->back();
            return;
        }

        $this->call(
            200,
            "success",
            "FAQ atualizado com sucesso",
            "success"
        )->back($response);
    }

    public function faqDelete(array $data): void
    {
        if (!$this->isAdmin()) {
            $this->call(403, "forbidden", "Apenas administradores podem alterar FAQs.", "error")->back();
            return;
        }

        $faqId = filter_var($data['faqId'] ?? null, FILTER_VALIDATE_INT);
        if ($faqId === false || $faqId <= 0) {
            $this->call(
                400,
                "bad_request",
                "ID do FAQ é obrigatório e deve ser um número inteiro",
                "error"
            )->back();
            return;
        }

        $faq = new Faq();
        if (!$faq->delete($faqId)) {
            $this->call(
                404,
                "not_found",
                "FAQ não encontrado",
                "error"
            )->back();
            return;
        }

        $this->call(
            200,
            "success",
            "FAQ removido com sucesso",
            "success"
        )->back();
    }

    private function validPayload(array $data): bool
    {
        $pergunta = $data['pergunta'] ?? null;
        $resposta = $data['resposta'] ?? null;
        $publicada = $data['publicada'] ?? 0;
        $ordem = filter_var($data['ordem'] ?? 0, FILTER_VALIDATE_INT);
        $idAdmin = $data['id_admin'] ?? null;
        $idCategoriaFaq = $data['id_categoria_faq'] ?? null;

        return is_string($pergunta) && trim($pergunta) !== ''
            && is_string($resposta) && trim($resposta) !== ''
            && (is_bool($publicada) || in_array((string) $publicada, ['0', '1'], true))
            && $ordem !== false && $ordem >= 0
            && ($idAdmin === null || (
                filter_var($idAdmin, FILTER_VALIDATE_INT) !== false
                && (int) $idAdmin > 0
            ))
            && ($idCategoriaFaq === null || (
                filter_var($idCategoriaFaq, FILTER_VALIDATE_INT) !== false
                && (int) $idCategoriaFaq > 0
            ));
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
