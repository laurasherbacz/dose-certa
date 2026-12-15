<?php

namespace Source\Controller;

use Source\Core\JWTToken;
use Source\Models\Receita;

class Receitas
{
    public function list(array $data): void
    {
        $idUsuario = $this->userId();
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }

        $model = new Receita();
        $receitas = $model->listAll($idUsuario);
        if ($model->getErrorMessage() !== null) {
            $this->respond(500, 'internal_server_error', 'Falha ao listar receitas.');
            return;
        }
        $this->respond(200, 'success', 'Lista de receitas.', $receitas);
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

        $model = new Receita();
        $receita = $model->listById($idReceita, $idUsuario);
        if ($receita === false) {
            $this->respond(
                $model->getErrorMessage() === null ? 404 : 500,
                $model->getErrorMessage() === null ? 'not_found' : 'internal_server_error',
                $model->getErrorMessage() === null ? 'Receita não encontrada.' : 'Falha ao consultar a receita.'
            );
            return;
        }
        $this->respond(200, 'success', 'Receita encontrada.', $receita);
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
            $this->respond(400, 'bad_request', 'Dados da receita inválidos.');
            return;
        }

        $model = new Receita(
            null,
            $idUsuario,
            $values['medico'],
            $values['data_emissao'],
            $values['validade'],
            $values['observacao'],
            $values['id_medicamentos'] ?? []
        );
        if (!$model->insert()) {
            $this->respond(
                $model->getErrorMessage() === null ? 400 : 500,
                $model->getErrorMessage() === null ? 'bad_request' : 'internal_server_error',
                $model->getErrorMessage() === null
                    ? 'Os medicamentos informados não pertencem a este usuário.'
                    : 'Falha ao cadastrar a receita.'
            );
            return;
        }

        $receita = $model->listById((int) $model->getIdReceita(), $idUsuario);
        if ($receita === false) {
            $this->respond(500, 'internal_server_error', 'Receita cadastrada, mas não foi possível consultá-la.');
            return;
        }
        $this->respond(201, 'created', 'Receita cadastrada.', $receita);
    }

    public function update(array $data): void
    {
        $idUsuario = $this->userId();
        $idReceita = $this->positiveInteger($data['id_receita'] ?? null);
        $values = $this->values($data);
        if ($idUsuario === null) {
            $this->respond(401, 'unauthorized', 'Token inválido ou ausente.');
            return;
        }
        if ($idReceita === null || $values === null) {
            $this->respond(400, 'bad_request', 'ID ou dados da receita inválidos.');
            return;
        }

        $model = new Receita();
        if ($model->listById($idReceita, $idUsuario) === false) {
            $this->respond(
                $model->getErrorMessage() === null ? 404 : 500,
                $model->getErrorMessage() === null ? 'not_found' : 'internal_server_error',
                $model->getErrorMessage() === null ? 'Receita não encontrada.' : 'Falha ao consultar a receita.'
            );
            return;
        }
        if (!$model->update($values, $idReceita, $idUsuario)) {
            $this->respond(
                $model->getErrorMessage() === null ? 400 : 500,
                $model->getErrorMessage() === null ? 'bad_request' : 'internal_server_error',
                $model->getErrorMessage() === null
                    ? 'Os medicamentos informados não pertencem a este usuário.'
                    : 'Falha ao atualizar a receita.'
            );
            return;
        }

        $receita = $model->listById($idReceita, $idUsuario);
        if ($receita === false) {
            $this->respond(500, 'internal_server_error', 'Receita atualizada, mas não foi possível consultá-la.');
            return;
        }
        $this->respond(200, 'success', 'Receita atualizada.', $receita);
    }

    public function delete(array $data): void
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

        $model = new Receita();
        if (!$model->delete($idReceita, $idUsuario)) {
            $this->respond(
                $model->getErrorMessage() === null ? 404 : 500,
                $model->getErrorMessage() === null ? 'not_found' : 'internal_server_error',
                $model->getErrorMessage() === null ? 'Receita não encontrada.' : 'Falha ao excluir a receita.'
            );
            return;
        }
        $this->respond(200, 'success', 'Receita excluída.');
    }

    private function values(array $data): ?array
    {
        $medico = $data['medico'] ?? null;
        $dataEmissao = $data['data_emissao'] ?? null;
        $validade = $data['validade'] ?? null;
        $observacao = $data['observacao'] ?? null;
        if ($dataEmissao === '') {
            $dataEmissao = null;
        }

        if (
            !is_string($medico) || trim($medico) === ''             || !$this->fits(trim($medico), 120)
            || ($dataEmissao !== null && !$this->validDate($dataEmissao))
            || !$this->validDate($validade)
            || ($dataEmissao !== null && $validade < $dataEmissao)
            || ($observacao !== null && (!is_string($observacao) || !$this->fits($observacao, 255)))
        ) {
            return null;
        }

        $values = [
            'medico' => trim($medico),
            'data_emissao' => $dataEmissao,
            'validade' => $validade,
            'observacao' => is_string($observacao) && trim($observacao) !== '' ? trim($observacao) : null
        ];
        if (array_key_exists('id_medicamentos', $data)) {
            $medicationIds = $data['id_medicamentos'];
            if ($medicationIds === '') {
                $medicationIds = [];
            }
            if (!is_array($medicationIds)) {
                return null;
            }
            $ids = array_map(fn($id) => $this->positiveInteger($id), $medicationIds);
            if (in_array(null, $ids, true) || count(array_unique($ids)) !== count($ids)) {
                return null;
            }
            $values['id_medicamentos'] = $ids;
        }
        return $values;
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
