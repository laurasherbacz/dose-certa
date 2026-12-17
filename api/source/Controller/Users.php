<?php

namespace Source\Controller;

use Source\Models\User;
use Source\Support\Upload;

class Users extends Api
{
    public function administratorsList(): void
    {
        if (!$this->authToken(1)) {
            $this->call(401, "unauthorized", "É necessário autenticar-se como administrador.", "error")->back();
            return;
        }

        $user = new User();
        $administrators = $user->listAdministrators();
        if ($administrators === null) {
            $this->call(500, "internal_server_error", $user->getErrorMessage() ?? "Não foi possível listar os administradores.", "error")->back();
            return;
        }

        $this->call(200, "success", "Administradores encontrados.", "success")->back([
            "administrators" => $administrators,
        ]);
    }

    public function usersList(): void
    {
        $user = new User();
        $counts = $user->countUsersByProfile();
        if ($counts === null) {
            $this->call(500, "internal_server_error", "Não foi possível consultar os usuários.", "error")->back();
            return;
        }

        $this->call(200, "success", "Contagem de usuários ativos por perfil.", "success")->back($counts);
    }

    public function register (array $data): void
    {
        $data = $this->requestData($data);
        if ($data === null) {
            $this->call(400, "bad_request", "O corpo da requisição não contém um JSON válido.", "error")->back();
            return;
        }

        if (!isset($data['password']) || !is_string($data['password']) || strlen($data['password']) < 8) {
            $this->call(400,
                "bad_request",
                "A senha deve ter pelo menos 8 caracteres.",
                "error")->back();
            return;
        }

        if(!$this->validateNameEmail($data)){
            $this->call(400,
                "bad_request",
                "Nome e e-mail são obrigatórios. O e-mail deve ser válido.",
                "error")->back();
            return;
        }

        $user = new User(
            null,
            2,
            trim($data['name']),
            trim($data['email']),
            $data['password']
        );

        if(!$user->insert()) {
            $message = $user->getErrorMessage() ?? "Não foi possível cadastrar o usuário.";
            $code = $message === "Este e-mail já está cadastrado." ? 409 : 500;
            $status = $code === 409 ? "conflict" : "internal_server_error";
            $this->call($code, $status, $message, "error")->back();
            return;
        }

        $response = [
            "id" => $user->getId(),
            "name" => $user->getName(),
            "email" => $user->getEmail()
        ];

        $this->call(201,"success","Usuário inserido com sucesso","created")->back($response);
    }

    public function registerAdmin(array $data): void
    {
        $data = $this->requestData($data);
        if ($data === null) {
            $this->call(400, "bad_request", "O corpo da requisição não contém um JSON válido.", "error")->back();
            return;
        }

        if (!$this->authToken(1)) {
            $this->call(401, "unauthorized", "É necessário autenticar-se como administrador.", "error")->back();
            return;
        }

        if (!isset($data["password"]) || !is_string($data["password"]) || strlen($data["password"]) < 8) {
            $this->call(400, "bad_request", "A senha deve ter pelo menos 8 caracteres.", "error")->back();
            return;
        }
        if (!$this->validateNameEmail($data)) {
            $this->call(400, "bad_request", "Nome e e-mail são obrigatórios. O e-mail deve ser válido.", "error")->back();
            return;
        }

        $user = new User(null, 1, trim($data["name"]), trim($data["email"]), $data["password"]);
        if (!$user->insertAdmin($this->userAuthId)) {
            $message = $user->getErrorMessage() ?? "Não foi possível cadastrar o administrador.";
            $code = match ($message) {
                "Este e-mail já está cadastrado." => 409,
                "Somente o proprietário pode cadastrar administradores." => 403,
                "Proprietário não configurado no banco de dados." => 500,
                default => 500,
            };
            $status = match ($code) {
                403 => "forbidden",
                409 => "conflict",
                default => "internal_server_error",
            };
            $this->call($code, $status, $message, "error")->back();
            return;
        }

        $this->call(201, "created", "Administrador cadastrado com sucesso.", "success")->back([
            "id" => $user->getId(),
            "name" => $user->getName(),
            "email" => $user->getEmail(),
        ]);
    }

    public function auth (array $data): void
    {
        $data = $this->requestData($data);
        if ($data === null) {
            $this->call(400, "bad_request", "O corpo da requisição não contém um JSON válido.", "error")->back();
            return;
        }

        if (!isset($data["email"], $data["password"])
            || !is_string($data["email"])
            || !is_string($data["password"])
            || trim($data["email"]) === ""
            || $data["password"] === ""
            || !filter_var(trim($data["email"]), FILTER_VALIDATE_EMAIL)) {
            $this->call(
                400,
                "bad_request",
                "E-mail e senha são obrigatórios. O e-mail deve ser válido.",
                "error")->back();
            return;
        }

        $user = new User();
        if(!$user->login(trim($data['email']), $data['password'])) {
            $this->call(
                401,
                "unauthorized",
                $user->getErrorMessage(),
                "error")->back();
            return;
        }

        $response = [
            "id" => $user->getId(),
            "name" => $user->getName(),
            "email" => $user->getEmail(),
            "photo" => $this->photoUrl($user->getPhoto()),
            "type_id" => $user->getTypeId(),
            "token" => $user->getToken(),
        ];

        $this->call(
            200,
            "success",
            "Usuário logado com sucesso",
            "success")->back($response);
    }

    public function authAthlete (array $data): void
    {
        if (!$this->validateCredentials($data)) {
            $this->call(
                400,
                "bad_request",
                "E-mail e senha são obrigatórios. O e-mail deve ser válido.",
                "error"
            )->back();
            return;
        }

        $user = new User();
        if (!$user->login($data["email"], $data["password"], 3)) {
            $this->call(
                401,
                "unauthorized",
                $user->getErrorMessage() ?: "Credenciais inválidas ou conta inativa.",
                "error"
            )->back();
            return;
        }

        $this->call(
            200,
            "success",
            "Acesso do corredor realizado com sucesso",
            "success"
        )->back([
            "id" => $user->getId(),
            "name" => $user->getName(),
            "email" => $user->getEmail(),
            "photo" => $this->photoUrl($user->getPhoto()),
            "type_id" => $user->getTypeId(),
            "token" => $user->getToken()
        ]);
    }

    public function authAdmin (array $data): void
    {
        $data = $this->requestData($data);
        if ($data === null) {
            $this->call(400, "bad_request", "O corpo da requisição não contém um JSON válido.", "error")->back();
            return;
        }

        if (!isset($data["email"], $data["password"])
            || !is_string($data["email"])
            || !is_string($data["password"])
            || trim($data["email"]) === ""
            || $data["password"] === ""
            || !filter_var(trim($data["email"]), FILTER_VALIDATE_EMAIL)) {
            $this->call(
                400,
                "bad_request",
                "E-mail e senha são obrigatórios. O e-mail deve ser válido.",
                "error")->back();
            return;
        }

        $user = new User();
        if(!$user->login(trim($data['email']), $data['password'], 1)) {
            $this->call(
                401,
                "unauthorized",
                $user->getErrorMessage(),
                "error")->back();
            return;
        }

        $response = [
            "id" => $user->getId(),
            "name" => $user->getName(),
            "email" => $user->getEmail(),
            "photo" => $this->photoUrl($user->getPhoto()),
            "type_id" => $user->getTypeId(),
            "token" => $user->getToken(),
        ];

        $this->call(
            200,
            "success",
            "Usuário logado com sucesso",
            "success")->back($response);
    }

    public function update (array $data): void
    {
        $this->updateProfile($data, 2);
    }

    public function me(array $data): void
    {
        if (!$this->authToken(2)) {
            $this->call(401, "unauthorized", "Usuário não está autenticado (sem token ou token inválido).", "error")->back();
            return;
        }

        $user = new User();
        if (!$user->selectById($this->userAuthId)) {
            $this->call(404, "not_found", "Perfil não encontrado.", "error")->back();
            return;
        }

        $this->call(200, "success", "Perfil carregado com sucesso.", "success")->back([
            "id" => $user->getId(),
            "name" => $user->getName(),
            "email" => $user->getEmail(),
            "address" => $user->getAddress(),
            "photo" => $this->photoUrl($user->getPhoto()),
        ]);
    }

    public function updateAdmin (array $data): void
    {
        $this->updateProfile($data, 1);
    }

    private function updateProfile(array $data, int $typeId): void
    {
        $data = $this->requestData($data);
        if ($data === null) {
            $this->call(400, "bad_request", "O corpo da requisição não contém um JSON válido.", "error")->back();
            return;
        }

        if (!$this->authToken($typeId)) {
            $this->call(401, "unauthorized", "Usuário não está autenticado ou não tem o perfil exigido.", "error")->back();
            return;
        }

        $name = isset($data["name"]) && is_string($data["name"]) ? trim($data["name"]) : "";
        $email = isset($data["email"]) && is_string($data["email"]) ? trim($data["email"]) : "";
        if ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->call(400, "bad_request", "Informe um nome e um e-mail válido.", "error")->back();
            return;
        }

        $passwordFieldsProvided = array_key_exists("current_password", $data) || array_key_exists("new_password", $data);
        $currentPassword = $passwordFieldsProvided ? ($data["current_password"] ?? null) : null;
        $newPassword = $passwordFieldsProvided ? ($data["new_password"] ?? null) : null;
        if ($passwordFieldsProvided && (
            !is_string($currentPassword) || $currentPassword === ""
            || !is_string($newPassword) || strlen($newPassword) < 8
        )) {
            $this->call(400, "bad_request", "Informe a senha atual e uma nova senha com pelo menos 8 caracteres.", "error")->back();
            return;
        }

        $address = array_key_exists("address", $data) && is_string($data["address"])
            ? trim($data["address"])
            : null;

        $user = new User();
        if (!$user->updateProfile($this->userAuthId, $name, $email, $address, $currentPassword, $newPassword, $typeId)) {
            $message = $user->getErrorMessage() ?? "Não foi possível atualizar o perfil.";
            $code = match ($message) {
                "Perfil não encontrado." => 404,
                "Este e-mail já está cadastrado." => 409,
                "A senha atual está incorreta." => 400,
                default => 500,
            };
            $status = match ($code) {
                400 => "bad_request",
                404 => "not_found",
                409 => "conflict",
                default => "internal_server_error",
            };
            $this->call($code, $status, $message, "error")->back();
            return;
        }

        $this->call(200, "success", "Perfil atualizado com sucesso.", "success")->back([
            "id" => $user->getId(),
            "name" => $user->getName(),
            "email" => $user->getEmail(),
            "photo" => $this->photoUrl($user->getPhoto()),
            "type_id" => $user->getTypeId(),
            "token" => $user->getToken(),
        ]);
    }

    public function uploadPhoto (array $data): void
    {
        $typeId = 1;
        if (!$this->authToken(1)) {
            $typeId = 2;
            if (!$this->authToken(2)) {
                $this->call(401, "unauthorized", "Usuário não está autenticado ou não tem permissão.", "error")->back();
                return;
            }
        }

        if (!isset($_FILES["photo"]) || !is_array($_FILES["photo"])) {
            $this->call(400, "bad_request", "Selecione uma imagem para enviar.", "error")->back();
            return;
        }

        $user = new User();
        if (!$user->selectById($this->userAuthId)) {
            $this->call(404, "not_found", "Perfil não encontrado.", "error")->back();
            return;
        }
        $oldPhoto = $user->getPhoto();

        $uploadDirectory = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . "users";
        $uploader = new Upload($uploadDirectory);
        try {
            $filename = $uploader->image($_FILES["photo"]);
        } catch (\RuntimeException $exception) {
            $code = $exception->getCode() === 400 ? 400 : 500;
            $status = $code === 400 ? "bad_request" : "internal_server_error";
            $this->call($code, $status, $exception->getMessage(), "error")->back();
            return;
        }

        $photoPath = "uploads/users/" . $filename;
        $photoUrl = $this->photoUrl($photoPath);
        if (!$user->updatePhoto($this->userAuthId, $photoPath, $typeId)) {
            $savedPath = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;
            if (is_file($savedPath) && !unlink($savedPath)) {
                error_log("Não foi possível remover a foto enviada após falha ao atualizar o perfil.");
            }
            $this->call(500, "internal_server_error", $user->getErrorMessage() ?? "Não foi possível atualizar a foto.", "error")->back();
            return;
        }

        $this->deletePreviousPhoto($oldPhoto, $uploadDirectory);

        $this->call(200, "success", "Foto atualizada com sucesso.", "success")->back([
            "photo" => $photoUrl,
        ]);
    }

    private function photoUrl(?string $photoPath): ?string
    {
        if ($photoPath === null || trim($photoPath) === "") {
            return null;
        }

        if (filter_var($photoPath, FILTER_VALIDATE_URL)) {
            return $photoPath;
        }

        return url(ltrim($photoPath, "/"));
    }

    private function deletePreviousPhoto(?string $photoUrl, string $uploadDirectory): void
    {
        if ($photoUrl === null || $photoUrl === "") {
            return;
        }

        $photoPath = parse_url($photoUrl, PHP_URL_PATH);
        $uploadsUrlPath = parse_url(url("uploads/users/"), PHP_URL_PATH);
        if (!is_string($photoPath) || !is_string($uploadsUrlPath)) {
            return;
        }

        $normalizedPath = ltrim($photoPath, "/");
        $managedPrefixes = ["uploads/users/", ltrim(rtrim($uploadsUrlPath, "/") . "/", "/")];
        $filename = null;
        foreach ($managedPrefixes as $managedPrefix) {
            if ($managedPrefix !== "" && str_starts_with($normalizedPath, $managedPrefix)) {
                $candidate = substr($normalizedPath, strlen($managedPrefix));
                if (preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $candidate)) {
                    $filename = $candidate;
                    break;
                }
            }
        }

        if ($filename === null) {
            return;
        }

        $oldFilePath = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;
        if (is_file($oldFilePath) && !unlink($oldFilePath)) {
            error_log("Não foi possível remover a foto antiga do perfil.");
        }
    }

    // Valida somente Nome e Email, mas pode ser alterada para validar mais campos
    private function validateNameEmail(array $data): bool
    {
        if (!isset($data["name"], $data["email"])
            || !is_string($data["name"])
            || !is_string($data["email"])
            || trim($data["name"]) === ""
            || !filter_var(trim($data["email"]), FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        return true;
    }

    private function validateCredentials(array $data): bool
    {
        return isset($data["email"], $data["password"])
            && is_string($data["email"])
            && is_string($data["password"])
            && filter_var(trim($data["email"]), FILTER_VALIDATE_EMAIL)
            && $data["password"] !== "";
    }

    private function requestData(array $data): ?array
    {
        $contentType = strtolower(trim(explode(";", $_SERVER["CONTENT_TYPE"] ?? "")[0]));
        if ($contentType !== "application/json") {
            return $data;
        }

        $body = file_get_contents("php://input");
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : null;
    }
}