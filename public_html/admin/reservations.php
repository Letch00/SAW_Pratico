<?php
require __DIR__ . "/../config/validate.php";
session_start();

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

$reservas = [
    ["id" => 1, "data" => "2026-12-12", "hora" => "10:00", "vehicle" => "Tesla Model 3 Long Range", "user" => "Ana Silva", "email" => "ana.silva@email.pt", "estado" => "confirmada"],
    ["id" => 2, "data" => "2026-12-12", "hora" => "15:00", "vehicle" => "BMW X5 xDrive40i", "user" => "João Pereira", "email" => "joao.pereira@email.pt", "estado" => "confirmada"],
    ["id" => 3, "data" => "2026-12-13", "hora" => "11:00", "vehicle" => "Mercedes-Benz C 300", "user" => "Mariana Costa", "email" => "mariana.costa@email.pt", "estado" => "pendente"],
    ["id" => 4, "data" => "2026-12-18", "hora" => "09:00", "vehicle" => "Audi Q4 e-tron", "user" => "Rui Oliveira", "email" => "rui.oliveira@email.pt", "estado" => "pendente"],
];

$filtroData = $_GET["data"] ?? "";

if ($filtroData !== "") {
    $reservas = array_values(array_filter($reservas, fn($r) => $r["data"] === $filtroData));
}

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Test drives - Administração</title>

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
            font-size: .78rem;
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
                    <li><a href="users.php">Utilizadores</a></li>
                    <li><a href="vehicles.php">Veículos</a></li>
                    <li><a href="reservations.php" class="active">Test drives</a></li>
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
                    <h1 class="ah-section-title">Marcações de test drive</h1>
                    <p class="ah-section-sub">Listagem por dia e veículo. Só pode existir uma marcação por dia/hora.</p>
                </div>

                <div class="ah-booking mb-4">
                    <form method="GET" action="reservations.php" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <div class="ah-form-group mb-0">
                                <label for="data">Filtrar por dia</label>
                                <input class="ah-form-control" type="date" id="data" name="data" value="<?php echo htmlspecialchars($filtroData); ?>">
                            </div>
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-ah">Filtrar</button>
                            <a href="reservations.php" class="btn btn-ghost">Limpar</a>
                        </div>
                    </form>
                </div>

                <div class="ah-booking" style="padding:0;overflow:hidden">
                    <div class="table-responsive">
                        <table class="ah-table">
                            <thead>
                                <tr>
                                    <th>Data</th>
                                    <th>Hora</th>
                                    <th>Veículo</th>
                                    <th>Cliente</th>
                                    <th>Email</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($reservas) === 0): ?>
                                    <tr>
                                        <td colspan="6" style="color:var(--ah-muted)">Sem marcações para o filtro escolhido.</td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($reservas as $r): ?>
                                    <tr>
                                        <td style="color:var(--ah-white);font-weight:600"><?php echo htmlspecialchars($r["data"]); ?></td>
                                        <td><?php echo htmlspecialchars($r["hora"]); ?></td>
                                        <td><?php echo htmlspecialchars($r["vehicle"]); ?></td>
                                        <td><?php echo htmlspecialchars($r["user"]); ?></td>
                                        <td><?php echo htmlspecialchars($r["email"]); ?></td>
                                        <td>
                                            <?php if ($r["estado"] === "confirmada"): ?>
                                                <span class="ah-badge new" style="position:static;display:inline-block">Confirmada</span>
                                            <?php else: ?>
                                                <span class="ah-badge electric" style="position:static;display:inline-block">Pendente</span>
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