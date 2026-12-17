<?php

namespace Source\Models;

use PDO;
use Source\Core\Model;
use Source\Core\Connect;
use Source\Core\JWTToken;

class User extends Model
{
    private ?int $id;
    private ?int $typeId;
    private ?string $name;
    private ?string $email;
    private ?string $password;
    private ?string $photo;
    private ?string $address;
    private ?int $active = null;

    private ?string $token = null;

    public function __construct(?int $id = null, ?int $typeId = null, ?string $name = null, ?string $email = null, ?string $password = null, ?string $photo = null)
    {
        $this->id = $id;
        $this->typeId = $typeId;
        $this->name = $name;
        $this->email = $email;
        $this->password = $password;
        $this->photo = $photo;
        $this->address = null;

        $this->table = 'usuario';
        $this->primaryKey = 'id_usuario';
        $this->fillable = [];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getTypeId(): ?int
    {
        return $this->typeId;
    }

    public function setTypeId(?int $typeId): void
    {
        $this->typeId = $typeId;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): void
    {
        $this->email = $email;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): void
    {
        $this->password = $password;
    }

    public function getPhoto(): ?string
    {
        return $this->photo;
    }

    public function setPhoto(?string $photo): void
    {
        $this->photo = $photo;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): void
    {
        $this->address = $address;
    }

    public function getActive(): ?int
    {
        return $this->active;
    }

    public function setActive(?int $active): void
    {
        $this->active = $active;
    }

    public function updateProfile(
        int $id,
        string $name,
        string $email,
        ?string $address = null,
        ?string $currentPassword = null,
        ?string $newPassword = null,
        int $typeId = 2
    ): bool {
        $profile = $this->profileForType($typeId);
        if ($profile === null) {
            $this->errorMessage = "Tipo de usuário inválido.";
            return false;
        }

        try {
            $query = "SELECT senha_hash, foto_perfil
                      FROM usuario
                      WHERE id_usuario = :id AND perfil = :perfil AND ativo = 1
                      LIMIT 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(":id", $id, PDO::PARAM_INT);
            $stmt->bindValue(":perfil", $profile, PDO::PARAM_STR);
            $stmt->execute();
            $currentUser = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$currentUser) {
                $this->errorMessage = "Perfil não encontrado.";
                return false;
            }

            $query = "SELECT id_usuario FROM usuario WHERE email = :email AND id_usuario <> :id LIMIT 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(":email", $email);
            $stmt->bindValue(":id", $id, PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                $this->errorMessage = "Este e-mail já está cadastrado.";
                return false;
            }

            if ($currentPassword !== null || $newPassword !== null) {
                if ($currentPassword === null || $newPassword === null || strlen($newPassword) < 8) {
                    $this->errorMessage = "Informe a senha atual e uma nova senha com pelo menos 8 caracteres.";
                    return false;
                }

                if (!password_verify($currentPassword, $currentUser["senha_hash"])) {
                    $this->errorMessage = "A senha atual está incorreta.";
                    return false;
                }
            }

            $params = [
                ":name" => $name,
                ":email" => $email,
                ":id" => $id,
            ];
            $setParts = ["nome = :name", "email = :email"];
            if ($address !== null) {
                $setParts[] = "endereco = :address";
                $params[":address"] = trim($address) === "" ? null : trim($address);
            }
            if ($newPassword !== null) {
                $setParts[] = "senha_hash = :password";
                $params[":password"] = password_hash($newPassword, PASSWORD_DEFAULT);
            }

            $query = "UPDATE usuario SET " . implode(", ", $setParts)
                . " WHERE id_usuario = :id AND perfil = :profile AND ativo = 1";
            $params[":profile"] = $profile;
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->execute($params);

            $this->id = $id;
            $this->typeId = $typeId;
            $this->name = $name;
            $this->email = $email;
            $this->photo = $currentUser["foto_perfil"];
            $this->address = $address;
            $this->token = $this->createToken($id, $name, $email, $typeId, $profile);

            return true;
        } catch (\PDOException $exception) {
            $this->errorMessage = (string)$exception->getCode() === "23000"
                ? "Este e-mail já está cadastrado."
                : "Não foi possível atualizar o perfil.";
            return false;
        }
    }

    public function updatePhoto(int $id, string $photo, int $typeId = 2): bool
    {
        $profile = $this->profileForType($typeId);
        if ($profile === null) {
            $this->errorMessage = "Tipo de usuário inválido.";
            return false;
        }

        try {
            $query = "UPDATE usuario
                      SET foto_perfil = :photo
                      WHERE id_usuario = :id AND perfil = :profile AND ativo = 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(":photo", $photo);
            $stmt->bindValue(":id", $id, PDO::PARAM_INT);
            $stmt->bindValue(":profile", $profile, PDO::PARAM_STR);
            $stmt->execute();

            if ($stmt->rowCount() < 1) {
                $this->errorMessage = "Perfil não encontrado ou foto não alterada.";
                return false;
            }

            $this->id = $id;
            $this->photo = $photo;
            return true;
        } catch (\PDOException $exception) {
            $this->errorMessage = "Não foi possível atualizar a foto do perfil.";
            return false;
        }
    }

    public function getToken(): ?string
    {
        return $this->token;
    }

    public function insert (): bool
    {
        $profile = $this->profileForType($this->typeId ?? 2);
        if ($profile === null || $this->name === null || $this->email === null || $this->password === null) {
            $this->errorMessage = "Dados do usuário inválidos.";
            return false;
        }

        try {
            $query = "INSERT INTO usuario (nome, email, senha_hash, perfil)
                      VALUES (:nome, :email, :senha_hash, :perfil)";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(":nome", $this->name, PDO::PARAM_STR);
            $stmt->bindValue(":email", $this->email, PDO::PARAM_STR);
            $stmt->bindValue(":senha_hash", password_hash($this->password, PASSWORD_DEFAULT), PDO::PARAM_STR);
            $stmt->bindValue(":perfil", $profile, PDO::PARAM_STR);
            $stmt->execute();

            $this->id = (int) Connect::getInstance()->lastInsertId();
            $this->typeId = $this->typeId ?? 2;
            $this->active = 1;
            return $this->id > 0;
        } catch (\PDOException $exception) {
            $this->errorMessage = (string) $exception->getCode() === "23000"
                ? "Este e-mail já está cadastrado."
                : "Não foi possível cadastrar o usuário.";
            return false;
        }
    }

    public function insertAdmin(int $requesterId): bool
    {
        $connection = Connect::getInstance();
        try {
            $connection->beginTransaction();

            $setup = $connection->prepare(
                "SELECT setup_state.owner_user_id
                 FROM admin_setup_state setup_state
                 INNER JOIN usuario owner
                    ON owner.id_usuario = setup_state.owner_user_id
                   AND owner.perfil = 'ADMIN'
                   AND owner.ativo = 1
                 WHERE setup_state.id = 1
                 FOR UPDATE"
            );
            $setup->execute();
            $ownerId = $setup->fetchColumn();

            if ($ownerId === false) {
                $this->errorMessage = "Proprietário não configurado no banco de dados.";
                $connection->rollBack();
                return false;
            }
            if ((int) $ownerId !== $requesterId) {
                $this->errorMessage = "Somente o proprietário pode cadastrar administradores.";
                $connection->rollBack();
                return false;
            }
            if ($this->typeId !== 1 || !$this->insert()) {
                $connection->rollBack();
                return false;
            }

            $connection->exec(
                "UPDATE admin_setup_state SET setup_completed = 1 WHERE id = 1"
            );
            $connection->commit();
            return true;
        } catch (\PDOException $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            $this->errorMessage = "Não foi possível cadastrar o administrador.";
            return false;
        }
    }

    public function login (string $email, string $password, int $typeId = 2): bool
    {
        $profile = $this->profileForType($typeId);
        if ($profile === null) {
            $this->errorMessage = "Tipo de usuário inválido.";
            return false;
        }

        try {
            $query = "SELECT id_usuario, nome, email, senha_hash, foto_perfil, ativo
                      FROM usuario
                      WHERE email = :email AND perfil = :perfil AND ativo = 1
                      LIMIT 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(":email", $email, PDO::PARAM_STR);
            $stmt->bindValue(":perfil", $profile, PDO::PARAM_STR);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || !password_verify($password, $user["senha_hash"])) {
                $this->errorMessage = "E-mail ou senha inválidos.";
                return false;
            }

            $this->id = (int) $user["id_usuario"];
            $this->typeId = $typeId;
            $this->name = $user["nome"];
            $this->email = $user["email"];
            $this->photo = $user["foto_perfil"];
            $this->address = $user["endereco"] ?? null;
            $this->active = (int) $user["ativo"];
            $this->token = $this->createToken(
                $this->id,
                $this->name,
                $this->email,
                $typeId,
                $profile
            );
            return true;
        } catch (\PDOException $exception) {
            $this->errorMessage = "Não foi possível autenticar o usuário.";
            return false;
        }
    }

    public function permissionVerify (string $email, $typeId): bool
    {
        $profile = $this->profileForType((int) $typeId);
        if ($profile === null) {
            return false;
        }

        try {
            $query = "SELECT 1 FROM usuario
                      WHERE email = :email AND perfil = :perfil AND ativo = 1
                      LIMIT 1";
            $stmt = Connect::getInstance()->prepare($query);
            $stmt->bindValue(":email", $email, PDO::PARAM_STR);
            $stmt->bindValue(":perfil", $profile, PDO::PARAM_STR);
            $stmt->execute();
            return (bool) $stmt->fetchColumn();
        } catch (\PDOException $exception) {
            $this->errorMessage = "Não foi possível verificar as permissões do usuário.";
            return false;
        }
    }

    public function countUsersByProfile(): ?array
    {
        try {
            $stmt = Connect::getInstance()->query(
                "SELECT perfil, COUNT(*) AS total
                 FROM usuario
                 WHERE ativo = 1
                 GROUP BY perfil"
            );
            $counts = [
                "usuarios_comuns" => 0,
                "administradores" => 0,
            ];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if ($row["perfil"] === "USUARIO") {
                    $counts["usuarios_comuns"] = (int) $row["total"];
                } elseif ($row["perfil"] === "ADMIN") {
                    $counts["administradores"] = (int) $row["total"];
                }
            }
            return $counts;
        } catch (\PDOException $exception) {
            $this->errorMessage = "Não foi possível contar os usuários por perfil.";
            return null;
        }
    }

    public function listAdministrators(): ?array
    {
        try {
            $stmt = Connect::getInstance()->prepare(
                "SELECT id_usuario, nome, email, criado_em, ativo
                 FROM usuario
                 WHERE perfil = 'ADMIN'
                 ORDER BY criado_em DESC, id_usuario DESC"
            );
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\PDOException $exception) {
            $this->errorMessage = "Não foi possível listar os administradores.";
            return null;
        }
    }

    public function selectById(int $id): bool
    {
        try {
            $stmt = Connect::getInstance()->prepare(
                "SELECT id_usuario, nome, email, senha_hash, foto_perfil, endereco, perfil, ativo
                 FROM usuario
                 WHERE id_usuario = :id
                 LIMIT 1"
            );
            $stmt->bindValue(":id", $id, PDO::PARAM_INT);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user) {
                $this->errorMessage = "Perfil não encontrado.";
                return false;
            }

            $this->id = (int) $user["id_usuario"];
            $this->typeId = $user["perfil"] === "ADMIN" ? 1 : 2;
            $this->name = $user["nome"];
            $this->email = $user["email"];
            $this->password = $user["senha_hash"];
            $this->photo = $user["foto_perfil"];
            $this->active = (int) $user["ativo"];
            return true;
        } catch (\PDOException $exception) {
            $this->errorMessage = "Não foi possível consultar o perfil.";
            return false;
        }
    }

    private function profileForType(int $typeId): ?string
    {
        return match ($typeId) {
            1 => "ADMIN",
            2 => "USUARIO",
            default => null,
        };
    }

    private function createToken(int $id, string $name, string $email, int $typeId, string $profile): string
    {
        return (new JWTToken())->encode([
            "id" => $id,
            "id_usuario" => $id,
            "name" => $name,
            "email" => $email,
            "type_id" => $typeId,
            "perfil" => $profile,
        ]);
    }

}