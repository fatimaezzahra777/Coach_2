<?php

require_once __DIR__ . '/../config/Database.php';

class User
{
    private ?int $id;
    private string $nom;
    private string $prenom;
    private string $email;
    private ?string $passwordHash;

    public function __construct(
        ?int $id,
        string $nom,
        string $prenom,
        string $email,
        ?string $passwordHash = null
    ) {
        $this->id = $id;
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->email = $email;
        $this->passwordHash = $passwordHash;
    }

    /* ================= GETTERS ================= */

    public function getId(): ?int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getPrenom(): string { return $this->prenom; }
    public function getEmail(): string { return $this->email; }

    public function __toString(): string
    {
        return $this->nom . ' ' . $this->prenom;
    }

   

    private function setPassword(string $password): void
    {
        $this->passwordHash = password_hash($password, PASSWORD_BCRYPT);
    }

    

    public function save(): int
    {
        $db = Database::getInstance()->getConnection();

        if ($this->id) {
            $stmt = $db->prepare("
                UPDATE users 
                SET nom = :nom, prenom = :prenom, email = :email
                WHERE id = :id
            ");
            $stmt->execute([
                ':id' => $this->id,
                ':nom' => $this->nom,
                ':prenom' => $this->prenom,
                ':email' => $this->email
            ]);
        } else {
            $stmt = $db->prepare("
                INSERT INTO users (nom, prenom, email, password)
                VALUES (:nom, :prenom, :email, :password)
            ");
            $stmt->execute([
                ':nom' => $this->nom,
                ':prenom' => $this->prenom,
                ':email' => $this->email,
                ':password' => $this->passwordHash
            ]);
            $this->id = (int)$db->lastInsertId();
        }

        return $this->id;
    }

    

    public static function findByEmail(string $email): ?User
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        return $data ? new User(
            $data['id'],
            $data['nom'],
            $data['prenom'],
            $data['email'],
            $data['password']
        ) : null;
    }

    public static function findById(int $id): ?User
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        return $data ? new User(
            $data['id'],
            $data['nom'],
            $data['prenom'],
            $data['email'],
            $data['password']
        ) : null;
    }

    public static function searchByName(string $name): array
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("
            SELECT * FROM users 
            WHERE nom LIKE :name OR prenom LIKE :name
        ");
        $stmt->execute([':name' => "%$name%"]);

        $users = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $u) {
            $users[] = new User(
                $u['id'],
                $u['nom'],
                $u['prenom'],
                $u['email'],
                $u['password']
            );
        }
        return $users;
    }

    /* ================= AUTH ================= */

    public static function signup(
        string $nom,
        string $prenom,
        string $email,
        string $password
    ): int {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Email invalide");
        }

        if (strlen($password) < 6) {
            throw new Exception("Mot de passe trop court");
        }

        if (self::findByEmail($email)) {
            throw new Exception("Email déjà utilisé");
        }

        $user = new User(
            null,
            htmlspecialchars($nom),
            htmlspecialchars($prenom),
            $email
        );
        $user->setPassword($password);

        return $user->save();
    }

    public static function signin(string $email, string $password): User
    {
        $user = self::findByEmail($email);

        if (!$user || !password_verify($password, $user->passwordHash)) {
            throw new Exception("Email ou mot de passe incorrect");
        }

        return $user;
    }

    public function changePassword(string $newPassword): void
    {
        $this->setPassword($newPassword);

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            UPDATE users SET password = :password WHERE id = :id
        ");
        $stmt->execute([
            ':password' => $this->passwordHash,
            ':id' => $this->id
        ]);
    }
}
