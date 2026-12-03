<?php

namespace Source\Controller;

use Source\Core\JWTToken;
use Source\Models\Medicamento;

class Medicamentos
{
    public function listById(array $data): void
    {
        $userId = $this->authenticatedUserId();
        $id = $this->positiveInteger($data['medicamento_id'] ?? null);
        if ($userId === null) {
            $this->respond(401, 'unauthorized', 'Token de usuário inválido ou ausente.');
            return;
        }
        if ($id === null) {
            $this->respond(400, 'bad_request', 'ID do medicamento inválido.');
            return;
        }

        $model = new Medicamento();
        $record = $model->listById($id, $userId);
        if ($record === false && $model->getErrorMessage() !== null) {
            $this->respond(500, 'internal_server_error', 'Falha ao consultar o medicamento.');
            return;
        }
        if ($record === false) {
            $this->respond(404, 'not_found', 'Medicamento não encontrado.');
            return;
        }
        $this->respond(200, 'success', 'Medicamento encontrado.', $record);
    }

    public function listAll(array $data): void
    {
        $userId = $this->authenticatedUserId();
        if ($userId === null) {
            $this->respond(401, 'unauthorized', 'Token de usuário inválido ou ausente.');
            return;
        }

        $model = new Medicamento();
        $records = $model->listAll($userId);
        if ($model->getErrorMessage() !== null) {
            $this->respond(500, 'internal_server_error', 'Falha ao listar medicamentos.');
            return;
        }
        $this->respond(200, 'success', 'Lista de medicamentos.', $records);
    }

    public function listPaginator(array $data): void
    {
        $userId = $this->authenticatedUserId();
        $page = $this->positiveInteger($data['page'] ?? null);
        $perPage = $this->positiveInteger($data['per_page'] ?? null);
        if ($userId === null) {
            $this->respond(401, 'unauthorized', 'Token de usuário inválido ou ausente.');
            return;
        }
        if ($page === null || $perPage === null) {
            $this->respond(400, 'bad_request', 'page e per_page devem ser inteiros maiores que zero.');
            return;
        }

        $model = new Medicamento();
        $result = $model->listPaginator($page, $perPage, $userId);
        if ($model->getErrorMessage() !== null) {
            $this->respond(500, 'internal_server_error', 'Falha ao paginar medicamentos.');
            return;
        }
        $this->respond(200, 'success', 'Lista paginada de medicamentos.', $result);
    }

    public function insert(array $data): void
    {
        $userId = $this->authenticatedUserId();
        if ($userId === null) {
            $this->respond(401, 'unauthorized', 'Token de usuário inválido ou ausente.');
            return;
        }
        if (!$this->validPayload($data)) {
            $this->respond(400, 'bad_request', 'Dados obrigatórios ou valores do medicamento inválidos.');
            return;
        }

        $model = $this->makeModel($data, $userId);
        if (!$model->insert()) {
            $this->respond(500, 'internal_server_error', 'Falha ao inserir medicamento.');
            return;
        }
        $record = $model->listById((int)$model->getIdMedicamento(), $userId);
        if ($record === false) {
            $this->respond(500, 'internal_server_error', 'Medicamento inserido, mas não foi possível consultá-lo.');
            return;
        }
        $this->respond(201, 'success', 'Medicamento inserido com sucesso.', $record);
    }

    public function update(array $data): void
    {
        $userId = $this->authenticatedUserId();
        $id = $this->positiveInteger($data['medicamento_id'] ?? null);
        if ($userId === null) {
            $this->respond(401, 'unauthorized', 'Token de usuário inválido ou ausente.');
            return;
        }
        if ($id === null || !$this->validPayload($data)) {
            $this->respond(400, 'bad_request', 'ID ou dados do medicamento inválidos.');
            return;
        }

        $model = new Medicamento();
        if (!$model->update($this->modelValues($data), $id, $userId)) {
            $this->respond(500, 'internal_server_error', 'Falha ao atualizar medicamento.');
            return;
        }
        $record = $model->listById($id, $userId);
        if ($record === false) {
            if ($model->getErrorMessage() !== null) {
                $this->respond(500, 'internal_server_error', 'Medicamento atualizado, mas não foi possível consultá-lo.');
                return;
            }
            $this->respond(404, 'not_found', 'Medicamento não encontrado.');
            return;
        }
        $this->respond(200, 'success', 'Medicamento atualizado com sucesso.', $record);
    }

    public function delete(array $data): void
    {
        $userId = $this->authenticatedUserId();
        $id = $this->positiveInteger($data['medicamento_id'] ?? null);
        if ($userId === null) {
            $this->respond(401, 'unauthorized', 'Token de usuário inválido ou ausente.');
            return;
        }
        if ($id === null) {
            $this->respond(400, 'bad_request', 'ID do medicamento inválido.');
            return;
        }

        $model = new Medicamento();
        if (!$model->delete($id, $userId)) {
            $status = $model->getErrorMessage() === null ? 404 : 500;
            $message = $status === 404 ? 'Medicamento não encontrado.' : 'Falha ao excluir medicamento.';
            $this->respond($status, $status === 404 ? 'not_found' : 'internal_server_error', $message);
            return;
        }
        $this->respond(200, 'success', 'Medicamento excluído com sucesso.');
    }

    private function validPayload(array $data): bool
    {
        $quantity = $this->positiveInteger($data['quantidade_por_dose'] ?? null);
        $startDate = $data['data_inicio'] ?? null;
        $dateIsValid = is_string($startDate)
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) === 1
            && checkdate((int)substr($startDate, 5, 2), (int)substr($startDate, 8, 2), (int)substr($startDate, 0, 4));
        $duration = $data['duracao_dias'] ?? null;
        $catalogId = $data['id_catalogo'] ?? null;
        $stock = $this->nonNegativeInteger($data['estoque_atual'] ?? 0);
        $minimumStock = $this->nonNegativeInteger($data['estoque_minimo'] ?? 5);
        $price = $data['valor_pago'] ?? 0;
        $requiresPrescription = $data['exige_receita'] ?? 1;
        $name = $data['nome'] ?? null;
        $dosage = $data['dosagem'] ?? null;
        $unit = $data['unidade'] ?? 'comprimido';

        return is_string($name) && trim($name) !== '' && strlen($name) <= 120
            && is_string($dosage) && trim($dosage) !== '' && strlen($dosage) <= 40
            && $quantity !== null
            && $dateIsValid
            && ($duration === null || $this->positiveInteger($duration) !== null)
            && ($catalogId === null || $this->positiveInteger($catalogId) !== null)
            && $stock !== null
            && $minimumStock !== null
            && is_numeric($price) && (float)$price >= 0
            && (is_bool($requiresPrescription)
                || in_array((string)$requiresPrescription, ['0', '1'], true))
            && is_string($unit) && trim($unit) !== '' && strlen($unit) <= 20;
    }

    private function makeModel(array $data, int $userId): Medicamento
    {
        $model = new Medicamento();
        $model->setIdUsuario($userId);
        $model->setIdCatalogo(isset($data['id_catalogo']) ? (int)$data['id_catalogo'] : null);
        $model->setNome(trim($data['nome']));
        $model->setDosagem(trim($data['dosagem']));
        $model->setUnidade(trim($data['unidade'] ?? 'comprimido'));
        $model->setQuantidadePorDose((int)$data['quantidade_por_dose']);
        $model->setDataInicio($data['data_inicio']);
        $model->setDuracaoDias(isset($data['duracao_dias']) ? (int)$data['duracao_dias'] : null);
        $model->setEstoqueAtual((int)($data['estoque_atual'] ?? 0));
        $model->setEstoqueMinimo((int)($data['estoque_minimo'] ?? 5));
        $model->setValorPago((float)($data['valor_pago'] ?? 0));
        $model->setExigeReceita((int)($data['exige_receita'] ?? 1));
        return $model;
    }

    private function modelValues(array $data): array
    {
        return [
            ':id_catalogo' => isset($data['id_catalogo']) ? (int)$data['id_catalogo'] : null,
            ':nome' => trim($data['nome']),
            ':dosagem' => trim($data['dosagem']),
            ':unidade' => trim($data['unidade'] ?? 'comprimido'),
            ':quantidade_por_dose' => (int)$data['quantidade_por_dose'],
            ':data_inicio' => $data['data_inicio'],
            ':duracao_dias' => isset($data['duracao_dias']) ? (int)$data['duracao_dias'] : null,
            ':estoque_atual' => (int)($data['estoque_atual'] ?? 0),
            ':estoque_minimo' => (int)($data['estoque_minimo'] ?? 5),
            ':valor_pago' => (float)($data['valor_pago'] ?? 0),
            ':exige_receita' => (int)($data['exige_receita'] ?? 1)
        ];
    }

    private function authenticatedUserId(): ?int
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            return null;
        }

        $token = (new JWTToken())->decode($matches[1]);
        $id = is_object($token) ? ($token->data->id_usuario ?? null) : null;
        return $this->positiveInteger($id);
    }

    private function positiveInteger(mixed $value): ?int
    {
        $validated = filter_var($value, FILTER_VALIDATE_INT);
        return $validated !== false && $validated > 0 ? $validated : null;
    }

    private function nonNegativeInteger(mixed $value): ?int
    {
        $validated = filter_var($value, FILTER_VALIDATE_INT);
        return $validated !== false && $validated >= 0 ? $validated : null;
    }

    private function respond(int $code, string $status, string $message, mixed $data = null): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'code' => $code,
            'status' => $status,
            'message' => $message,
            'data' => $data
        ], JSON_UNESCAPED_UNICODE);
    }
}
