<?php

namespace Source\Controller;

use Source\Core\JWTToken;
use Source\Models\ReceitaMedicamento;

class ReceitasMedicamentos
{
    public function list(array $data): void
    {
        $idUsuario = $this->userId();
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }

        $model = new ReceitaMedicamento();
        $vinculos = $model->listAll($idUsuario);
        if ($model->getErrorMessage() !== null) {
            $this->respond(500, 'internal_server_error', 'Falha ao listar vínculos de receitas.');
            return;
        }
        $this->respond(200, 'success', 'Lista de vínculos de receitas e medicamentos.', $vinculos);
    }

    public function listById(array $data): void
    {
        $idUsuario = $this->userId();
        $idReceita = $this->positiveInteger($data['id_receita'] ?? null);
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }
        if ($idReceita === null) {
            $this->respond(400, 'bad_request', 'ID da receita inválido.');
            return;
        }

        $model = new ReceitaMedicamento();
        $vinculos = $model->listByIdReceita($idReceita, $idUsuario);
        if ($model->getErrorMessage() !== null) {
            $this->respond(500, 'internal_server_error', 'Falha ao consultar os vínculos da receita.');
            return;
        }
        $this->respond(200, 'success', 'Vínculos da receita.', $vinculos);
    }

    public function insert(array $data): void
    {
        $idUsuario = $this->userId();
        $idReceita = $this->positiveInteger($data['id_receita'] ?? null);
        $idMedicamento = $this->positiveInteger($data['id_medicamento'] ?? null);
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }
        if ($idReceita === null || $idMedicamento === null) {
            $this->respond(400, 'bad_request', 'Informe id_receita e id_medicamento válidos.');
            return;
        }

        $model = new ReceitaMedicamento($idReceita, $idMedicamento);
        if (!$model->insert($idUsuario)) {
            $status = $model->getErrorMessage() === null ? 404 : 500;
            $this->respond(
                $status,
                $status === 404 ? 'not_found' : 'internal_server_error',
                $status === 404
                    ? 'Receita ou medicamento não encontrado para este usuário.'
                    : 'Falha ao vincular medicamento à receita.'
            );
            return;
        }
        $this->respond(201, 'created', 'Medicamento vinculado à receita.', [
            'id_receita' => $idReceita,
            'id_medicamento' => $idMedicamento
        ]);
    }

    public function update(array $data): void
    {
        $idUsuario = $this->userId();
        $idReceita = $this->positiveInteger($data['id_receita'] ?? null);
        $idMedicamento = $this->positiveInteger($data['id_medicamento'] ?? null);
        $novoIdMedicamento = $this->positiveInteger($data['novo_id_medicamento'] ?? null);
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }
        if ($idReceita === null || $idMedicamento === null || $novoIdMedicamento === null) {
            $this->respond(400, 'bad_request', 'Informe os IDs da receita, do medicamento atual e do novo medicamento.');
            return;
        }

        $model = new ReceitaMedicamento($idReceita, $idMedicamento);
        if (!$model->update($novoIdMedicamento, $idUsuario)) {
            $status = $model->getErrorMessage() === null ? 404 : 500;
            $this->respond(
                $status,
                $status === 404 ? 'not_found' : 'internal_server_error',
                $status === 404
                    ? 'Vínculo não encontrado ou novo medicamento não pertence a este usuário.'
                    : 'Falha ao atualizar o vínculo da receita.'
            );
            return;
        }
        $this->respond(200, 'success', 'Vínculo atualizado.', [
            'id_receita' => $idReceita,
            'id_medicamento' => $novoIdMedicamento
        ]);
    }

    public function delete(array $data): void
    {
        $idUsuario = $this->userId();
        $idReceita = $this->positiveInteger($data['id_receita'] ?? null);
        $idMedicamento = $this->positiveInteger($data['id_medicamento'] ?? null);
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }
        if ($idReceita === null || $idMedicamento === null) {
            $this->respond(400, 'bad_request', 'Informe id_receita e id_medicamento válidos.');
            return;
        }

        $model = new ReceitaMedicamento($idReceita, $idMedicamento);
        if (!$model->delete($idUsuario)) {
            $status = $model->getErrorMessage() === null ? 404 : 500;
            $this->respond(
                $status,
                $status === 404 ? 'not_found' : 'internal_server_error',
                $status === 404 ? 'Vínculo não encontrado.' : 'Falha ao excluir o vínculo.'
            );
            return;
        }
        $this->respond(200, 'success', 'Vínculo excluído.');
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

    private function respond(int $code, string $status, string $message, mixed $data = null): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(compact('code', 'status', 'message', 'data'), JSON_UNESCAPED_UNICODE);
    }
}