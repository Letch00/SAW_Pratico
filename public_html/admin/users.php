<?php
require __DIR__ . "/../../config/database.php";
require __DIR__ . "/../../config/validate.php";

session_set_cookie_params([
    "lifetime" => 0,
    "path"     => "/",
    "httponly" => true,
    "samesite" => "Lax"
]);
session_start();

// Só administradores
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

// Session hijacking: IP e browser têm de ser os do login
if (
    isset($_SESSION["ip"]) &&
    (
        $_SESSION["ip"] !== $_SERVER["REMOTE_ADDR"] ||
        ($_SESSION["agent"] ?? "") !== ($_SERVER["HTTP_USER_AGENT"] ?? "")
    )
) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit;
}

$users   = [];
$error   = "";
$message = "";

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $csrf   = $_POST["csrf"] ?? "";
    $userId = (int) ($_POST["user_id"] ?? 0);

    if (!is_string($csrf) || !hash_equals($_SESSION["csrf"], $csrf)) {
        $error = "Pedido inválido.";
    } elseif ($userId <= 0 || $userId === (int) $_SESSION["user_id"]) {
        $error = "Não podes alterar esta conta.";
    } else {
        $query = $ligacao->prepare("
            UPDATE users
            SET is_active = IF(is_active = 1, 0, 1)
            WHERE id = ? AND role = 'user'
        ");
        $query->bind_param("i", $userId);
        $query->execute();

        if ($query->affected_rows > 0) {
            $message = "Estado do utilizador atualizado.";
        } else {
            $error = "Não foi possível alterar este utilizador.";
        }

        $query->close();
    }
}

try {
    $result = $ligacao->query("SELECT id, name, email, role, is_active FROM users ORDER BY id");
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
} catch (Exception $e) {
    error_log("Erro admin/users.php: " . $e->getMessage());
    $error = "Não foi possível carregar os utilizadores. Tente novamente mais tarde.";
}

$ligacao->close();
?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Utilizadores - StandAutomobel</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

    <header>
        <nav class="ah-nav" aria-label="Administração">
            <div class="container">
                <a class="ah-brand" href="index.php" aria-label="Admin">
                    <span class="ah-brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path
                                d="M3 13l2-5.5A2 2 0 0 1 6.9 6h10.2a2 2 0 0 1 1.9 1.5L21 13v5a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-1H6v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5z"
                                fill="#fff"
                            />
                            <circle cx="7" cy="15" r="1.3" fill="#2f6bff" />
                            <circle cx="17" cy="15" r="1.3" fill="#2f6bff" />
                        </svg>
                    </span>
                    <span>Stand<b>Automobel</b></span>
                </a>

                <div class="ah-nav-cta ah-nav-desktop">
                    <a href="../logout.php" class="btn btn-ah btn-sm">Sair</a>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <section class="ah-section">
            <div class="container">

                <div class="ah-section-head mb-4">
                    <span class="ah-eyebrow">Administração</span>
                    <h1 class="ah-section-title">Utilizadores</h1>
                    <p class="ah-section-sub">Listagem de todas as contas registadas na plataforma.</p>
                </div>

                <?php if ($error != ""): ?>
                    <div class="ah-error show mb-4" role="alert">
                        <?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?>
                    </div>
                <?php endif; ?>

                <?php if ($message !== ""): ?>
                    <div class="ah-form-success show mb-4" role="status">
                        <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
                    </div>
                <?php endif; ?>

                <div class="ah-booking" style="padding:0;overflow:hidden">
                    <div class="table-responsive">
                        <table class="ah-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nome</th>
                                    <th>Email</th>
                                    <th>Papel</th>
                                    <th>Estado</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (count($users) === 0): ?>
                                    <tr>
                                        <td colspan="6" style="color:var(--ah-muted)">
                                            Ainda não há utilizadores.
                                        </td>
                                    </tr>
                                <?php endif; ?>

                                <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td>#<?php echo (int) $u["id"]; ?></td>

                                        <td style="color:var(--ah-white);font-weight:600">
                                            <?php echo htmlspecialchars($u["name"], ENT_QUOTES, "UTF-8"); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($u["email"], ENT_QUOTES, "UTF-8"); ?>
                                        </td>

                                        <td>
                                            <?php if ($u["role"] === "admin"): ?>
                                                <span class="ah-badge new" style="position:static;display:inline-block">
                                                    Admin
                                                </span>
                                            <?php else: ?>
                                                <span class="ah-badge electric" style="position:static;display:inline-block">
                                                    Cliente
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?php if ($u["is_active"] == 1): ?>
                                                <span class="ah-badge new" style="position:static;display:inline-block">
                                                    Ativo
                                                </span>
                                            <?php else: ?>
                                                <span class="ah-badge" style="position:static;display:inline-block">
                                                    Desativado
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?php if ($u["role"] === "user"): ?>
                                                <form method="POST" action="users.php">
                                                    <input
                                                        type="hidden"
                                                        name="csrf"
                                                        value="<?php echo htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8"); ?>"
                                                    >
                                                    <input type="hidden" name="user_id" value="<?php echo (int) $u["id"]; ?>">

                                                    <button
                                                        type="submit"
                                                        class="btn btn-ghost btn-sm"
                                                        onclick="return confirm('Tens a certeza?')"
                                                    >
                                                        <?php echo $u["is_active"] == 1 ? "Desativar" : "Ativar"; ?>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span style="color:var(--ah-muted)">Admin</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </section>
    </main>

</body>

</html>