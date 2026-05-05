<?php

namespace App\Repositories;

class UserRepository extends BaseRepository
{
    protected string $table = 'users';

    public function findByEmail(string $email): ?array
    {
        return $this->queryOne("SELECT * FROM users WHERE email = ?", [$email]);
    }

    public function findByUsername(string $username): ?array
    {
        return $this->queryOne("SELECT * FROM users WHERE username = ?", [$username]);
    }

    public function create(array $data): int
    {
        return $this->insertAndGetId(
            "INSERT INTO users (username, email, password, created_at, updated_at)
             VALUES (?, ?, ?, NOW(), NOW())",
            [$data['username'], $data['email'], password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12])]
        );
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [];
        foreach ($data as $col => $val) {
            $fields[] = "{$col} = ?";
            $params[]  = $val;
        }
        $params[] = $id;
        return $this->execute(
            "UPDATE users SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE id = ?",
            $params
        );
    }

    public function findWithStats(int $id): ?array
    {
        return $this->queryOne(
            "SELECT u.*,
                (SELECT COUNT(*) FROM collectibles WHERE user_id = u.id) AS total_collectibles,
                (SELECT COUNT(*) FROM collections WHERE user_id = u.id) AS total_collections,
                (SELECT COALESCE(SUM(estimated_value),0) FROM collectibles WHERE user_id = u.id) AS total_value
             FROM users u WHERE u.id = ?",
            [$id]
        );
    }
}
