<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use RuntimeException;

final class AuthController
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function login(array $body): array
    {
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');

        if ($email === '' || $password === '') {
            return ['ok' => false, 'error' => 'Ingresa tu correo y contraseña.'];
        }

        $this->ensureDefaultUser();

        $stmt = $this->pdo->prepare(
            'SELECT id, full_name, email, password_hash, role
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, (string) ($user['password_hash'] ?? ''))) {
            return ['ok' => false, 'error' => 'Credenciales inválidas.'];
        }

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'full_name' => (string) $user['full_name'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
        ];

        return [
            'ok' => true,
            'message' => 'Inicio de sesión correcto.',
            'user' => [
                'id' => (int) $user['id'],
                'full_name' => (string) $user['full_name'],
                'email' => (string) $user['email'],
                'role' => (string) $user['role'],
            ],
        ];
    }

    public function logout(): array
    {
        session_unset();
        session_destroy();

        return ['ok' => true, 'message' => 'Sesión cerrada.'];
    }

    public function check(): array
    {
        if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
            return ['authenticated' => false];
        }

        $user = $_SESSION['user'];

        return [
            'authenticated' => true,
            'user' => [
                'id' => (int) ($user['id'] ?? 0),
                'full_name' => (string) ($user['full_name'] ?? ''),
                'email' => (string) ($user['email'] ?? ''),
                'role' => (string) ($user['role'] ?? ''),
            ],
        ];
    }

    private function ensureDefaultUser(): void
    {
        $row = $this->pdo->query('SELECT COUNT(*) AS total FROM users')->fetch(PDO::FETCH_ASSOC);
        if ((int) ($row['total'] ?? 0) > 0) {
            return;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, role)
             VALUES (:full_name, :email, :password_hash, :role)'
        );
        $stmt->execute([
            'full_name' => 'Administrador',
            'email' => 'admin@example.com',
            'password_hash' => password_hash('admin123', PASSWORD_DEFAULT),
            'role' => 'admin',
        ]);
    }
}
