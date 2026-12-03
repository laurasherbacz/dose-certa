<?php

namespace Source\Controller;

use Source\Core\JWTToken;
use Source\Models\CompartilhamentoAcesso;

class CompartilhamentosAcesso
{
    public function list(array $data): void
    {
        $idUsuario = $this->userId();
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }

        $model = new CompartilhamentoAcesso();
        $records = $model->listAll($idUsuario);
        if ($model->getErrorMessage() !== null) {
            $this->respond(500, 'internal_server_error', 'Falha ao listar compartilhamentos.');
            return;
        }
        $this->respond(200, 'success', 'Lista de compartilhamentos.', $records);
    }

    public function listById(array $data): void
    {
        $idUsuario = $this->userId();
        $idCompartilhamento = $this->positiveInteger($data['id_compartilhamento'] ?? null);
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }
        if ($idCompartilhamento === null) {
            $this->respond(400, 'bad_request', 'ID do compartilhamento inválido.');
            return;
        }

        $model = new CompartilhamentoAcesso();
        $record = $model->listById($idCompartilhamento, $idUsuario);
        if ($record === false) {
            $this->respond(
                $model->getErrorMessage() === null ? 404 : 500,
                $model->getErrorMessage() === null ? 'not_found' : 'internal_server_error',
                $model->getErrorMessage() === null ? 'Compartilhamento não encontrado.' : 'Falha ao consultar o compartilhamento.'
            );
            return;
        }
        $this->respond(200, 'success', 'Compartilhamento encontrado.', $record);
    }

    public function insert(array $data): void
    {
        $idTitular = $this->userId();
        $idCuidador = $this->positiveInteger($data['id_cuidador'] ?? null);
        $permission = $this->bit($data['pode_registrar_dose'] ?? 0);
        if ($idTitular === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }
        if ($idCuidador === null || $permission === null || $idTitular === $idCuidador) {
            $this->respond(400, 'bad_request', 'Cuidador ou permissão inválidos.');
            return;
        }

        $model = new CompartilhamentoAcesso(
            null,
            $idTitular,
            $idCuidador,
            'PENDENTE',
            $permission
        );
        if (!$model->insert()) {
            if ($model->getErrorCode() === '23000') {
                $this->respond(409, 'conflict', 'Já existe um compartilhamento entre esses usuários.');
                return;
            }
            $this->respond(
                $model->getErrorMessage() === null ? 404 : 500,
                $model->getErrorMessage() === null ? 'not_found' : 'internal_server_error',
                $model->getErrorMessage() === null
                    ? 'Titular ou cuidador não encontrado ou inativo.'
                    : 'Falha ao criar o compartilhamento.'
            );
            return;
        }

        $record = $model->listById((int) $model->getIdCompartilhamento(), $idTitular);
        if ($record === false) {
            $this->respond(500, 'internal_server_error', 'Compartilhamento criado, mas não foi possível consultá-lo.');
            return;
        }
        $this->respond(201, 'created', 'Compartilhamento criado como pendente.', $record);
    }

    public function update(array $data): void
    {
        $idTitular = $this->userId();
        $idCompartilhamento = $this->positiveInteger($data['id_compartilhamento'] ?? null);
        $status = $data['status'] ?? null;
        $permission = $this->bit($data['pode_registrar_dose'] ?? null);
        if ($idTitular === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }
        if (
            $idCompartilhamento === null
            || !in_array($status, ['PENDENTE', 'ATIVO', 'REVOGADO'], true)
            || $permission === null
        ) {
            $this->respond(400, 'bad_request', 'Status ou permissão do compartilhamento inválidos.');
            return;
        }

        $model = new CompartilhamentoAcesso();
        if (!$model->update([
            'status' => $status,
            'pode_registrar_dose' => $permission
        ], $idCompartilhamento, $idTitular)) {
            $this->respond(
                $model->getErrorMessage() === null ? 404 : 500,
                $model->getErrorMessage() === null ? 'not_found' : 'internal_server_error',
                $model->getErrorMessage() === null ? 'Compartilhamento não encontrado.' : 'Falha ao atualizar o compartilhamento.'
            );
            return;
        }

        $record = $model->listById($idCompartilhamento, $idTitular);
        if ($record === false) {
            $this->respond(500, 'internal_server_error', 'Compartilhamento atualizado, mas não foi possível consultá-lo.');
            return;
        }
        $this->respond(200, 'success', 'Compartilhamento atualizado.', $record);
    }

    public function delete(array $data): void
    {
        $idUsuario = $this->userId();
        $idCompartilhamento = $this->positiveInteger($data['id_compartilhamento'] ?? null);
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }
        if ($idCompartilhamento === null) {
            $this->respond(400, 'bad_request', 'ID do compartilhamento inválido.');
            return;
        }

        $model = new CompartilhamentoAcesso();
        if (!$model->delete($idCompartilhamento, $idUsuario)) {
            $this->respond(
                $model->getErrorMessage() === null ? 404 : 500,
                $model->getErrorMessage() === null ? 'not_found' : 'internal_server_error',
                $model->getErrorMessage() === null ? 'Compartilhamento não encontrado.' : 'Falha ao excluir o compartilhamento.'
            );
            return;
        }
        $this->respond(200, 'success', 'Compartilhamento excluído.');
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

    private function bit(mixed $value): ?int
    {
        if (is_bool($value)) {
            return (int) $value;
        }
        return in_array((string) $value, ['0', '1'], true) ? (int) $value : null;
    }

    private function respond(int $code, string $status, string $message, mixed $data = null): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(compact('code', 'status', 'message', 'data'), JSON_UNESCAPED_UNICODE);
    }
}
