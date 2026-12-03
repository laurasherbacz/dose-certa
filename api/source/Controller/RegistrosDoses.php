<?php

namespace Source\Controller;

use Source\Core\JWTToken;
use Source\Models\RegistroDose;

class RegistrosDoses
{
    public function listByDate(array $data): void
    {
        $actorId = $this->authenticatedUserId();
        $idTitular = $this->positiveInteger($data['id_titular'] ?? null);
        $date = $data['data_prevista'] ?? null;

        if ($actorId === null) {
            $this->respond(401, 'unauthorized', 'Token de usuário inválido ou ausente.');
            return;
        }
        if ($idTitular === null || !$this->validDate($date)) {
            $this->respond(400, 'bad_request', 'Titular ou data prevista inválidos.');
            return;
        }

        $model = new RegistroDose();
        $records = $model->listByDate($idTitular, $date, $actorId);
        if ($records === false) {
            $status = $model->getErrorMessage() === null ? 403 : 500;
            $message = $status === 403
                ? 'Você não tem acesso às doses deste usuário.'
                : 'Falha ao consultar os registros de dose.';
            $this->respond($status, $status === 403 ? 'forbidden' : 'internal_server_error', $message);
            return;
        }

        $this->respond(200, 'success', 'Registros de dose encontrados.', $records);
    }

    public function generateForDate(array $data): void
    {
        $actorId = $this->authenticatedUserId();
        $idTitular = $this->positiveInteger($data['id_titular'] ?? null);
        $date = $data['data_prevista'] ?? null;

        if ($actorId === null) {
            $this->respond(401, 'unauthorized', 'Token de usuário inválido ou ausente.');
            return;
        }
        if ($idTitular === null || !$this->validDate($date)) {
            $this->respond(400, 'bad_request', 'Titular ou data prevista inválidos.');
            return;
        }

        $model = new RegistroDose();
        if (!$model->generateForDate($idTitular, $date, $actorId)) {
            $status = $model->getErrorMessage() === null ? 403 : 500;
            $message = $status === 403
                ? 'Você não tem permissão para registrar doses deste usuário.'
                : 'Falha ao gerar os registros de dose.';
            $this->respond($status, $status === 403 ? 'forbidden' : 'internal_server_error', $message);
            return;
        }

        $records = $model->listByDate($idTitular, $date, $actorId);
        if ($records === false) {
            $this->respond(500, 'internal_server_error', 'Registros gerados, mas não foi possível consultá-los.');
            return;
        }

        $this->respond(201, 'created', 'Registros de dose gerados.', $records);
    }

    public function markStatus(array $data): void
    {
        $actorId = $this->authenticatedUserId();
        $idRegistro = $this->positiveInteger($data['id_registro'] ?? null);
        $status = $data['status'] ?? null;

        if ($actorId === null) {
            $this->respond(401, 'unauthorized', 'Token de usuário inválido ou ausente.');
            return;
        }
        if ($idRegistro === null || !in_array($status, ['TOMADO', 'NAO_TOMADO'], true)) {
            $this->respond(400, 'bad_request', 'ID ou status do registro de dose inválido.');
            return;
        }

        $model = new RegistroDose();
        $record = $model->markStatus($idRegistro, $status, $actorId);
        if ($record === 404) {
            $this->respond(404, 'not_found', 'Registro de dose não encontrado.');
            return;
        }
        if ($record === 403) {
            $this->respond(403, 'forbidden', 'Você não tem permissão para registrar esta dose.');
            return;
        }
        if ($record === 409) {
            $this->respond(409, 'conflict', 'Esta dose já foi registrada e não pode ser alterada.');
            return;
        }
        if ($record === false) {
            $statusCode = $model->getErrorMessage() === null ? 400 : 500;
            $this->respond(
                $statusCode,
                $statusCode === 400 ? 'bad_request' : 'internal_server_error',
                $statusCode === 400 ? 'Status do registro de dose inválido.' : 'Falha ao atualizar o registro de dose.'
            );
            return;
        }

        $this->respond(200, 'success', 'Status da dose atualizado.', $record);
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
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id !== false && $id > 0 ? $id : null;
    }

    private function validDate(mixed $value): bool
    {
        return is_string($value)
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1
            && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4));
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
