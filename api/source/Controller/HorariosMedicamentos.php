<?php

namespace Source\Controller;

use Source\Core\JWTToken;
use Source\Models\HorarioMedicamento;

class HorariosMedicamentos
{
    public function listAll(array $data): void
    {
        $idUsuario = $this->authenticatedUserId();
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token de usuário inválido ou ausente.');
            return;
        }

        $model = new HorarioMedicamento();
        $records = $model->listAll($idUsuario);
        if ($model->getErrorMessage() !== null) {
            $this->respond(500, 'internal_server_error', 'Falha ao listar horários de medicamentos.');
            return;
        }

        $this->respond(200, 'success', 'Lista de horários de medicamentos.', $records);
    }

    public function listById(array $data): void
    {
        $idUsuario = $this->authenticatedUserId();
        $idHorario = $this->positiveInteger($data['id_horario'] ?? null);
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token de usuário inválido ou ausente.');
            return;
        }
        if ($idHorario === null) {
            $this->respond(400, 'bad_request', 'ID do horário inválido.');
            return;
        }

        $model = new HorarioMedicamento();
        $record = $model->listById($idHorario, $idUsuario);
        if ($record === false) {
            $status = $model->getErrorMessage() === null ? 404 : 500;
            $this->respond(
                $status,
                $status === 404 ? 'not_found' : 'internal_server_error',
                $status === 404 ? 'Horário não encontrado.' : 'Falha ao consultar o horário.'
            );
            return;
        }

        $this->respond(200, 'success', 'Horário encontrado.', $record);
    }

    public function insert(array $data): void
    {
        $idUsuario = $this->authenticatedUserId();
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token de usuário inválido ou ausente.');
            return;
        }

        $values = $this->validatedValues($data);
        if ($values === null) {
            $this->respond(400, 'bad_request', 'Informe medicamento, horário válido e lembrete ativo igual a 0 ou 1.');
            return;
        }

        $model = new HorarioMedicamento(
            null,
            $values['id_medicamento'],
            $values['hora'],
            $values['lembrete_ativo']
        );
        if (!$model->insert($idUsuario)) {
            $status = $model->getErrorMessage() === null ? 404 : 500;
            $this->respond(
                $status,
                $status === 404 ? 'not_found' : 'internal_server_error',
                $status === 404
                    ? 'Medicamento não encontrado ou não pertence ao usuário.'
                    : 'Falha ao criar o horário. Verifique se já existe outro horário igual para o medicamento.'
            );
            return;
        }

        $record = $model->listById((int) $model->getIdHorario(), $idUsuario);
        if ($record === false) {
            $this->respond(500, 'internal_server_error', 'Horário criado, mas não foi possível consultá-lo.');
            return;
        }

        $this->respond(201, 'created', 'Horário criado com sucesso.', $record);
    }

    public function update(array $data): void
    {
        $idUsuario = $this->authenticatedUserId();
        $idHorario = $this->positiveInteger($data['id_horario'] ?? null);
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token de usuário inválido ou ausente.');
            return;
        }
        if ($idHorario === null) {
            $this->respond(400, 'bad_request', 'ID do horário inválido.');
            return;
        }

        $values = $this->validatedValues($data);
        if ($values === null) {
            $this->respond(400, 'bad_request', 'Informe medicamento, horário válido e lembrete ativo igual a 0 ou 1.');
            return;
        }

        $model = new HorarioMedicamento();
        if (!$model->update($values, $idHorario, $idUsuario)) {
            $status = $model->getErrorMessage() === null ? 404 : 500;
            $this->respond(
                $status,
                $status === 404 ? 'not_found' : 'internal_server_error',
                $status === 404
                    ? 'Horário ou medicamento não encontrado para este usuário.'
                    : 'Falha ao atualizar o horário. Verifique se já existe outro horário igual para o medicamento.'
            );
            return;
        }

        $record = $model->listById($idHorario, $idUsuario);
        if ($record === false) {
            $this->respond(500, 'internal_server_error', 'Horário atualizado, mas não foi possível consultá-lo.');
            return;
        }

        $this->respond(200, 'success', 'Horário atualizado com sucesso.', $record);
    }

    public function delete(array $data): void
    {
        $idUsuario = $this->authenticatedUserId();
        $idHorario = $this->positiveInteger($data['id_horario'] ?? null);
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token de usuário inválido ou ausente.');
            return;
        }
        if ($idHorario === null) {
            $this->respond(400, 'bad_request', 'ID do horário inválido.');
            return;
        }

        $model = new HorarioMedicamento();
        if (!$model->delete($idHorario, $idUsuario)) {
            $status = $model->getErrorMessage() === null ? 404 : 500;
            $this->respond(
                $status,
                $status === 404 ? 'not_found' : 'internal_server_error',
                $status === 404 ? 'Horário não encontrado.' : 'Falha ao excluir o horário.'
            );
            return;
        }

        $this->respond(200, 'success', 'Horário excluído com sucesso.');
    }

    private function validatedValues(array $data): ?array
    {
        $idMedicamento = $this->positiveInteger($data['id_medicamento'] ?? null);
        $hora = $this->normalizeTime($data['hora'] ?? null);
        $lembrete = $data['lembrete_ativo'] ?? 1;
        if (
            $idMedicamento === null
            || $hora === null
            || (!is_bool($lembrete) && !in_array((string) $lembrete, ['0', '1'], true))
        ) {
            return null;
        }

        return [
            'id_medicamento' => $idMedicamento,
            'hora' => $hora,
            'lembrete_ativo' => (int) $lembrete
        ];
    }

    private function normalizeTime(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value) === 1) {
            return $value . ':00';
        }
        return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', $value) === 1
            ? $value
            : null;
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
