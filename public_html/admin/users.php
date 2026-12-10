<?php
require __DIR__ . "/../config/validate.php";session_start();

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

$utilizadores = [
    ["id" => 1, "name" => "Carlos Mendes", "email" => "carlos.mendes@email.pt", "role" => "admin", "created" => "2026-01-10"],
    ["id" => 2, "name" => "Ana Silva", "email" => "ana.silva@email.pt", "role" => "user", "created" => "2026-02-14"],
    ["id" => 3, "name" => "João Pereira", "email" => "joao.pereira@email.pt", "role" => "user", "created" => "2026-03-02"],
    ["id" => 4, "name" => "Mariana Costa", "email" => "mariana.costa@email.pt", "role" => "user", "created" => "2026-05-21"],
    ["id" => 5, "name" => "Rui Oliveira", "email" => "rui.oliveira@email.pt", "role" => "user", "created" => "2026-08-09"],
];

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Utilizadores - Administração</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .ah-table { width: 100%; border-collapse: collapse; }
        .ah-table th, .ah-table td {
            padding: .9rem 1rem;
            border-bottom: 1px solid var(--ah-line);
            text-align: left;
            vertical-align: middle;
        }
        .ah-table th {
            color: var(--ah-muted);
            font-size: .8rem;
            text-transform: uppercase;
            letter-spacing: .06em;
            font-weight: 600;
        }
        .ah-table td { color: var(--ah-silver); }
        .ah-table tr:hover td { background: var(--ah-surface-2); }
    </style>
</head>

<body>

    <header>
        <nav class="ah-nav" aria-label="Administração">
            <div class="container">
                <a class="ah-brand" href="index.php" aria-label="Admin">
                    <span class="ah-brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M3 13l2-5.5A2 2 0 0 1 6.9 6h10.2a2 2 0 0 1 1.9 1.5L21 13v5a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-1H6v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5z" fill="#fff"/><circle cx="7" cy="15" r="1.3" fill="#2f6bff"/><circle cx="17" cy="15" r="1.3" fill="#2f6bff"/></svg>
                    </span>
                    <span>Stand<b>Auto</b> Admin</span>
                </a>

                <ul class="ah-nav-links ah-nav-desktop" role="list">
                    <li><a href="index.php">Painel</a></li>
                    <li><a href="users.php" class="active">Utilizadores</a></li>
                    <li><a href="vehicles.php">Veículos</a></li>
                    <li><a href="reservations.php">Test drives</a></li>
                </ul>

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

                <div class="ah-booking" style="padding:0;overflow:hidden">
                    <div class="table-responsive">
                        <table class="ah-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nome</th>
                                    <th>Email</th>
                                    <th>Papel</th>
                                    <th>Registo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($utilizadores as $u): ?>
                                    <tr>
                                        <td>#<?php echo (int) $u["id"]; ?></td>
                                        <td style="color:var(--ah-white);font-weight:600"><?php echo htmlspecialchars($u["name"]); ?></td>
                                        <td><?php echo htmlspecialchars($u["email"]); ?></td>
                                        <td>
                                            <?php if ($u["role"] === "admin"): ?>
                                                <span class="ah-badge new" style="position:static;display:inline-block">Admin</span>
                                            <?php else: ?>
                                                <span class="ah-badge electric" style="position:static;display:inline-block">Cliente</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($u["created"]); ?></td>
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