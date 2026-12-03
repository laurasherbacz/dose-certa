<?php

namespace Source\Controller;

use Source\Core\JWTToken;
use Source\Models\Gasto;

class Gastos
{
    public function list(array $data): void
    {
        $idUsuario = $this->userId();
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }

        $model = new Gasto();
        $gastos = $model->listAll($idUsuario);
        if ($model->getErrorMessage() !== null) {
            $this->respond(500, 'internal_server_error', 'Falha ao listar gastos.');
            return;
        }
        $this->respond(200, 'success', 'Lista de gastos.', $gastos);
    }

    public function listById(array $data): void
    {
        $idUsuario = $this->userId();
        $idGasto = $this->positiveInteger($data['id_gasto'] ?? null);
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }
        if ($idGasto === null) {
            $this->respond(400, 'bad_request', 'ID do gasto inválido.');
            return;
        }

        $model = new Gasto();
        $gasto = $model->listById($idGasto, $idUsuario);
        if ($gasto === false) {
            $this->respond(
                $model->getErrorMessage() === null ? 404 : 500,
                $model->getErrorMessage() === null ? 'not_found' : 'internal_server_error',
                $model->getErrorMessage() === null ? 'Gasto não encontrado.' : 'Falha ao consultar o gasto.'
            );
            return;
        }
        $this->respond(200, 'success', 'Gasto encontrado.', $gasto);
    }

    public function insert(array $data): void
    {
        $idUsuario = $this->userId();
        $values = $this->values($data);
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }
        if ($values === null) {
            $this->respond(400, 'bad_request', 'Dados do gasto inválidos.');
            return;
        }

        $model = new Gasto(
            null,
            $idUsuario,
            $values['id_medicamento'],
            $values['descricao'],
            $values['data_compra'],
            $values['quantidade'],
            $values['valor']
        );
        if (!$model->insert()) {
            $this->respond(
                $model->getErrorMessage() === null ? 400 : 500,
                $model->getErrorMessage() === null ? 'bad_request' : 'internal_server_error',
                $model->getErrorMessage() === null
                    ? 'O medicamento informado não pertence a este usuário.'
                    : 'Falha ao cadastrar o gasto.'
            );
            return;
        }

        $gasto = $model->listById((int) $model->getIdGasto(), $idUsuario);
        if ($gasto === false) {
            $this->respond(500, 'internal_server_error', 'Gasto cadastrado, mas não foi possível consultá-lo.');
            return;
        }
        $this->respond(201, 'created', 'Gasto cadastrado.', $gasto);
    }

    public function update(array $data): void
    {
        $idUsuario = $this->userId();
        $idGasto = $this->positiveInteger($data['id_gasto'] ?? null);
        $values = $this->values($data);
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }
        if ($idGasto === null || $values === null) {
            $this->respond(400, 'bad_request', 'ID ou dados do gasto inválidos.');
            return;
        }

        $model = new Gasto();
        if ($model->listById($idGasto, $idUsuario) === false) {
            $this->respond(
                $model->getErrorMessage() === null ? 404 : 500,
                $model->getErrorMessage() === null ? 'not_found' : 'internal_server_error',
                $model->getErrorMessage() === null ? 'Gasto não encontrado.' : 'Falha ao consultar o gasto.'
            );
            return;
        }
        if (!$model->update($values, $idGasto, $idUsuario)) {
            $this->respond(
                $model->getErrorMessage() === null ? 400 : 500,
                $model->getErrorMessage() === null ? 'bad_request' : 'internal_server_error',
                $model->getErrorMessage() === null
                    ? 'O medicamento informado não pertence a este usuário.'
                    : 'Falha ao atualizar o gasto.'
            );
            return;
        }

        $gasto = $model->listById($idGasto, $idUsuario);
        if ($gasto === false) {
            $this->respond(500, 'internal_server_error', 'Gasto atualizado, mas não foi possível consultá-lo.');
            return;
        }
        $this->respond(200, 'success', 'Gasto atualizado.', $gasto);
    }

    public function delete(array $data): void
    {
        $idUsuario = $this->userId();
        $idGasto = $this->positiveInteger($data['id_gasto'] ?? null);
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }
        if ($idGasto === null) {
            $this->respond(400, 'bad_request', 'ID do gasto inválido.');
            return;
        }

        $model = new Gasto();
        if (!$model->delete($idGasto, $idUsuario)) {
            $this->respond(
                $model->getErrorMessage() === null ? 404 : 500,
                $model->getErrorMessage() === null ? 'not_found' : 'internal_server_error',
                $model->getErrorMessage() === null ? 'Gasto não encontrado.' : 'Falha ao excluir o gasto.'
            );
            return;
        }
        $this->respond(200, 'success', 'Gasto excluído.');
    }

    private function values(array $data): ?array
    {
        $descricao = $data['descricao'] ?? null;
        $dataCompra = $data['data_compra'] ?? null;
        $quantidade = $this->positiveInteger($data['quantidade'] ?? null);
        $valor = $data['valor'] ?? null;
        $idMedicamento = $data['id_medicamento'] ?? null;
        if ($idMedicamento === '') {
            $idMedicamento = null;
        }

        if (
            !is_string($descricao)
            || trim($descricao) === ''
            || !$this->fits(trim($descricao), 150)
            || !$this->validDate($dataCompra)
            || $quantidade === null
            || !is_numeric($valor)
            || !preg_match('/^\d+(?:\.\d{1,2})?$/', (string) $valor)
            || (float) $valor < 0
            || (float) $valor > 99999999.99
            || ($idMedicamento !== null && $this->positiveInteger($idMedicamento) === null)
        ) {
            return null;
        }

        return [
            'id_medicamento' => $idMedicamento === null ? null : (int) $idMedicamento,
            'descricao' => trim($descricao),
            'data_compra' => $dataCompra,
            'quantidade' => $quantidade,
            'valor' => (float) $valor
        ];
    }

    private function userId(): ?int
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            return null;
        }
        $token = (new JWTToken())->decode($matches[1]);
        return $this->positiveInteger(is_object($token) ? ($token->data->id_usuario ?? null) : null);
    }

    private function positiveInteger(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id !== false && $id > 0 ? $id : null;
    }

    private function validDate(mixed $value): bool
    {
        return is_string($value)
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1
            && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4));
    }

    private function fits(string $value, int $max): bool
    {
        $length = preg_match_all('/./us', $value);
        return $length !== false && $length <= $max;
    }

    private function respond(int $code, string $status, string $message, mixed $data = null): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(compact('code', 'status', 'message', 'data'), JSON_UNESCAPED_UNICODE);
    }
}
