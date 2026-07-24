<?php

declare(strict_types=1);

session_start();

if (isset($_SESSION['user'])) {
    header('Location: /');
    exit;
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión</title>
    <link rel="stylesheet" href="/styles.css">
    <style>
        body { display: grid; place-items: center; min-height: 100vh; background: #f3f4f6; }
        .login-card { width: min(100%, 420px); background: white; padding: 2rem; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,.08); }
        .login-card h1 { margin-top: 0; }
        .login-card form { display: grid; gap: 1rem; }
        .login-card input { padding: .8rem; border: 1px solid #d1d5db; border-radius: 8px; }
        .login-card button { padding: .9rem; border: 0; border-radius: 8px; background: #2563eb; color: white; cursor: pointer; }
        .message { min-height: 1.25rem; color: #dc2626; font-size: .95rem; }
    </style>
</head>
<body>
    <div class="login-card">
        <h1>Iniciar sesión</h1>
        <form id="loginForm">
            <input type="email" name="email" placeholder="Correo" required>
            <input type="password" name="password" placeholder="Contraseña" required>
            <button type="submit">Entrar</button>
        </form>
        <p class="message" id="loginMessage"></p>
        <p>Demo: admin@example.com / admin123</p>
    </div>
    <script>
        const form = document.getElementById('loginForm');
        const message = document.getElementById('loginMessage');
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const payload = Object.fromEntries(new FormData(form).entries());
            try {
                const res = await fetch('/api/auth/login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    message.textContent = data.error || 'No se pudo iniciar sesión.';
                    return;
                }
                window.location.href = '/';
            } catch (error) {
                message.textContent = 'Error de conexión.';
            }
        });
    </script>
</body>
</html>
