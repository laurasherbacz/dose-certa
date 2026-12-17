<?php

namespace Source\Controller;

use Source\Core\JWTToken;
use Source\Models\CatalogoMedicamento;
use Source\Models\User;
use Source\Support\Upload;

class CatalogoMedicamentos
{
    public function listImages(array $data): void
    {
        if (!$this->isAdmin()) {
            $this->respond(403, 'forbidden', 'Apenas administradores podem consultar imagens do catálogo.');
            return;
        }

        $catalogId = $this->positiveInteger($data['catalogo_id'] ?? null);
        if ($catalogId === null) {
            $this->respond(400, 'bad_request', 'ID do medicamento inválido.');
            return;
        }

        $model = new CatalogoMedicamento();
        $record = $model->listById($catalogId);
        if ($record === false) {
            $status = $model->getErrorMessage() === null ? 404 : 500;
            $this->respond($status, $status === 404 ? 'not_found' : 'internal_server_error', 'Não foi possível localizar o medicamento.');
            return;
        }

        $images = $model->listImages($catalogId);
        if ($images === null) {
            $this->respond(500, 'internal_server_error', 'Falha ao listar imagens do medicamento.');
            return;
        }
        foreach ($images as &$image) {
            $image['url'] = url($image['caminho']);
        }
        unset($image);
        $this->respond(200, 'success', 'Imagens do medicamento.', $images);
    }

    public function uploadImages(array $data): void
    {
        if (!$this->isAdmin()) {
            $this->respond(403, 'forbidden', 'Apenas administradores podem enviar imagens ao catálogo.');
            return;
        }

        $catalogId = $this->positiveInteger($data['catalogo_id'] ?? null);
        if ($catalogId === null) {
            $this->respond(400, 'bad_request', 'ID do medicamento inválido.');
            return;
        }

        $model = new CatalogoMedicamento();
        $record = $model->listById($catalogId);
        if ($record === false) {
            $status = $model->getErrorMessage() === null ? 404 : 500;
            $this->respond($status, $status === 404 ? 'not_found' : 'internal_server_error', 'Não foi possível localizar o medicamento.');
            return;
        }

        $files = $this->normalizeImageFiles($_FILES['images'] ?? $_FILES['image'] ?? null);
        if ($files === []) {
            $this->respond(400, 'bad_request', 'Selecione pelo menos uma imagem.');
            return;
        }
        if (count($files) > 10) {
            $this->respond(400, 'bad_request', 'Envie no máximo 10 imagens por vez.');
            return;
        }

        $directory = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'catalogo-medicamentos';
        $uploader = new Upload($directory);
        $saved = [];
        foreach ($files as $file) {
            try {
                $filename = $uploader->image($file);
            } catch (\RuntimeException $exception) {
                $this->rollbackImageUploads($model, $catalogId, $saved, $directory);
                $code = $exception->getCode() === 400 ? 400 : 500;
                $status = $code === 400 ? 'bad_request' : 'internal_server_error';
                $this->respond($code, $status, $exception->getMessage());
                return;
            }

            $relativePath = 'uploads/catalogo-medicamentos/' . $filename;
            $imageId = $model->insertImage($catalogId, $relativePath, $record->nome);
            if ($imageId === false) {
                $this->removeStoredFile($relativePath, $directory);
                $this->rollbackImageUploads($model, $catalogId, $saved, $directory);
                $this->respond(500, 'internal_server_error', 'Não foi possível registrar as imagens do medicamento.');
                return;
            }
            $saved[] = [
                'id_imagem' => $imageId,
                'id_catalogo' => $catalogId,
                'caminho' => $relativePath,
                'texto_alt' => $record->nome,
                'url' => url($relativePath),
            ];
        }

        $this->respond(201, 'success', 'Imagens enviadas para o medicamento.', $saved);
    }

    public function deleteImage(array $data): void
    {
        if (!$this->isAdmin()) {
            $this->respond(403, 'forbidden', 'Apenas administradores podem remover imagens do catálogo.');
            return;
        }

        $catalogId = $this->positiveInteger($data['catalogo_id'] ?? null);
        $imageId = $this->positiveInteger($data['image_id'] ?? null);
        if ($catalogId === null || $imageId === null) {
            $this->respond(400, 'bad_request', 'ID do medicamento ou da imagem inválido.');
            return;
        }

        $model = new CatalogoMedicamento();
        $image = $model->findImage($catalogId, $imageId);
        if ($image === null) {
            $this->respond(500, 'internal_server_error', 'Falha ao consultar a imagem.');
            return;
        }
        if ($image === false) {
            $this->respond(404, 'not_found', 'Imagem não encontrada para este medicamento.');
            return;
        }
        if (!$model->deleteImage($catalogId, $imageId)) {
            $this->respond(500, 'internal_server_error', 'Falha ao remover a imagem do banco de dados.');
            return;
        }

        $directory = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'catalogo-medicamentos';
        if (!$this->removeStoredFile($image->caminho, $directory)) {
            error_log('O registro da imagem foi removido, mas o arquivo correspondente não pôde ser excluído.');
            $this->respond(500, 'internal_server_error', 'A imagem foi desvinculada, mas não foi possível remover o arquivo.');
            return;
        }
        $this->respond(200, 'success', 'Imagem removida do medicamento.');
    }

    public function listById(array $data): void
    {
        $id = $this->positiveInteger($data['catalogo_id'] ?? null);
        if ($id === null) {
            $this->respond(400, 'bad_request', 'ID do item do catálogo inválido.');
            return;
        }

        $model = new CatalogoMedicamento();
        $record = $model->listById($id);
        if ($record === false && $model->getErrorMessage() !== null) {
            $this->respond(500, 'internal_server_error', 'Falha ao consultar o catálogo.');
            return;
        }
        if ($record === false) {
            $this->respond(404, 'not_found', 'Item do catálogo não encontrado.');
            return;
        }
        $this->respond(200, 'success', 'Item do catálogo encontrado.', $record);
    }

    public function listAll(array $data): void
    {
        $model = new CatalogoMedicamento();
        $records = $model->listAll();
        if ($model->getErrorMessage() !== null) {
            $this->respond(500, 'internal_server_error', 'Falha ao listar o catálogo.');
            return;
        }
        $this->respond(200, 'success', 'Lista do catálogo de medicamentos.', $records);
    }

    public function listPaginator(array $data): void
    {
        $page = $this->positiveInteger($data['page'] ?? null);
        $perPage = $this->positiveInteger($data['per_page'] ?? null);
        if ($page === null || $perPage === null) {
            $this->respond(400, 'bad_request', 'page e per_page devem ser inteiros maiores que zero.');
            return;
        }

        $model = new CatalogoMedicamento();
        $result = $model->listPaginator($page, $perPage);
        if ($model->getErrorMessage() !== null) {
            $this->respond(500, 'internal_server_error', 'Falha ao paginar o catálogo.');
            return;
        }
        $this->respond(200, 'success', 'Lista paginada do catálogo.', $result);
    }

    public function insert(array $data): void
    {
        if (!$this->isAdmin()) {
            $this->respond(403, 'forbidden', 'Apenas administradores podem alterar o catálogo.');
            return;
        }
        if (!$this->validPayload($data)) {
            $this->respond(400, 'bad_request', 'Categoria, nome e dosagem padrão são obrigatórios.');
            return;
        }

        $model = $this->makeModel($data);
        if (!$model->insert()) {
            $this->respond(500, 'internal_server_error', 'Falha ao inserir item no catálogo.');
            return;
        }
        $record = $model->listById((int)$model->getIdCatalogo());
        if ($record === false) {
            $this->respond(500, 'internal_server_error', 'Item inserido, mas não foi possível consultá-lo.');
            return;
        }
        $this->respond(201, 'success', 'Item inserido no catálogo.', $record);
    }

    public function update(array $data): void
    {
        if (!$this->isAdmin()) {
            $this->respond(403, 'forbidden', 'Apenas administradores podem alterar o catálogo.');
            return;
        }
        $id = $this->positiveInteger($data['catalogo_id'] ?? null);
        if ($id === null || !$this->validPayload($data)) {
            $this->respond(400, 'bad_request', 'ID ou dados do item do catálogo inválidos.');
            return;
        }

        $model = new CatalogoMedicamento();
        if (!$model->update($this->modelValues($data), $id)) {
            $this->respond(500, 'internal_server_error', 'Falha ao atualizar item do catálogo.');
            return;
        }
        $record = $model->listById($id);
        if ($record === false) {
            if ($model->getErrorMessage() !== null) {
                $this->respond(500, 'internal_server_error', 'Item atualizado, mas não foi possível consultá-lo.');
                return;
            }
            $this->respond(404, 'not_found', 'Item do catálogo não encontrado.');
            return;
        }
        $this->respond(200, 'success', 'Item do catálogo atualizado.', $record);
    }

    public function delete(array $data): void
    {
        if (!$this->isAdmin()) {
            $this->respond(403, 'forbidden', 'Apenas administradores podem alterar o catálogo.');
            return;
        }
        $id = $this->positiveInteger($data['catalogo_id'] ?? null);
        if ($id === null) {
            $this->respond(400, 'bad_request', 'ID do item do catálogo inválido.');
            return;
        }

        $model = new CatalogoMedicamento();
        if (!$model->delete($id)) {
            $status = $model->getErrorMessage() === null ? 404 : 500;
            $message = $status === 404 ? 'Item do catálogo não encontrado.' : 'Falha ao excluir item do catálogo.';
            $this->respond($status, $status === 404 ? 'not_found' : 'internal_server_error', $message);
            return;
        }
        $this->respond(200, 'success', 'Item do catálogo excluído.');
    }

    private function validPayload(array $data): bool
    {
        $categoryId = $this->positiveInteger($data['id_categoria'] ?? null);
        $active = $data['ativo'] ?? 1;
        $name = $data['nome'] ?? null;
        $dosage = $data['dosagem_padrao'] ?? null;

        return $categoryId !== null
            && is_string($name) && trim($name) !== '' && strlen($name) <= 120
            && is_string($dosage) && trim($dosage) !== '' && strlen($dosage) <= 40
            && (is_bool($active) || in_array((string)$active, ['0', '1'], true));
    }

    private function makeModel(array $data): CatalogoMedicamento
    {
        $model = new CatalogoMedicamento();
        $model->setIdCategoria((int)$data['id_categoria']);
        $model->setNome(trim($data['nome']));
        $model->setDosagemPadrao(trim($data['dosagem_padrao']));
        $model->setAtivo((int)($data['ativo'] ?? 1));
        return $model;
    }

    private function modelValues(array $data): array
    {
        return [
            'id_categoria' => (int)$data['id_categoria'],
            'nome' => trim($data['nome']),
            'dosagem_padrao' => trim($data['dosagem_padrao']),
            'ativo' => (int)($data['ativo'] ?? 1)
        ];
    }

    private function isAdmin(): bool
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            return false;
        }
        $token = (new JWTToken())->decode($matches[1]);
        if (!is_object($token)
            || !isset($token->data->perfil, $token->data->email)
            || strtoupper((string)$token->data->perfil) !== 'ADMIN') {
            return false;
        }
        return (new User())->permissionVerify((string)$token->data->email, 1);
    }

    private function positiveInteger(mixed $value): ?int
    {
        $validated = filter_var($value, FILTER_VALIDATE_INT);
        return $validated !== false && $validated > 0 ? $validated : null;
    }

    private function normalizeImageFiles(mixed $files): array
    {
        if (!is_array($files) || !isset($files['name'])) {
            return [];
        }
        if (is_string($files['name'])) {
            return [$files];
        }

        $normalized = [];
        foreach ($files['name'] as $index => $name) {
            $normalized[] = [
                'name' => $name,
                'type' => $files['type'][$index] ?? '',
                'tmp_name' => $files['tmp_name'][$index] ?? '',
                'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$index] ?? 0,
            ];
        }
        return $normalized;
    }

    private function rollbackImageUploads(CatalogoMedicamento $model, int $catalogId, array $saved, string $directory): void
    {
        foreach ($saved as $image) {
            if (!$model->deleteImage($catalogId, $image['id_imagem'])) {
                error_log('Não foi possível remover um registro após falha no envio de imagens.');
                continue;
            }
            if (!$this->removeStoredFile($image['caminho'], $directory)) {
                error_log('Não foi possível remover um arquivo após falha no envio de imagens.');
            }
        }
    }

    private function removeStoredFile(string $relativePath, string $directory): bool
    {
        if (!preg_match('/\Auploads\/catalogo-medicamentos\/([a-f0-9]{32}\.(?:jpg|png|webp))\z/', $relativePath, $matches)) {
            return false;
        }
        $path = $directory . DIRECTORY_SEPARATOR . $matches[1];
        return !is_file($path) || unlink($path);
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
