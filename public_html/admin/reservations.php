<?php
require __DIR__ . "/../../config/database.php";
require __DIR__ . "/../../config/validate.php";

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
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

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

// Mensagem deixada por cancel_reservation.php (lida uma única vez)
$message = $_SESSION["mensagem_admin"] ?? "";
unset($_SESSION["mensagem_admin"]);

$reservations = [];
$error = "";

// Filtro por dia (GET): tem de ser uma data válida AAAA-MM-DD
$dateFilter = lerTexto(INPUT_GET, "data");
$dateObj = DateTime::createFromFormat("Y-m-d", $dateFilter);

if ($dateFilter !== "" && ($dateObj === false || $dateObj->format("Y-m-d") !== $dateFilter)) {
    $dateFilter = "";
    $error = "Data inválida.";
}

try {
    // Marca como concluídas as reservas agendadas cuja hora já passou há mais de 1 hora
    $ligacao->query("
        UPDATE reservations
        SET status = 'concluída'
        WHERE status = 'agendada'
          AND DATE_ADD(CONCAT(reservation_date, ' ', reservation_time), INTERVAL 1 HOUR) <= NOW()
    ");

    $sql = "
        SELECT r.id, r.reservation_date, r.reservation_time, r.status, v.brand, v.model, u.name, u.email
        FROM reservations r
        JOIN vehicles v ON v.id = r.vehicle_id
        JOIN users u ON u.id = r.user_id
    ";

    if ($dateFilter !== "") {
        $sql .= " WHERE r.reservation_date = ?";
    }

    $sql .= " ORDER BY r.reservation_date, r.reservation_time";

    $query = $ligacao->prepare($sql);

    if ($dateFilter !== "") {
        $query->bind_param("s", $dateFilter);
    }

    $query->execute();
    $result = $query->get_result();

    while ($row = $result->fetch_assoc()) {
        $reservations[] = $row;
    }

    $query->close();

} catch (Exception $e) {
    error_log("Erro admin/reservations.php: " . $e->getMessage());
    $error = "Não foi possível carregar as marcações. Tente novamente mais tarde.";
}

$ligacao->close();

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Marcações de test drive - Administração</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">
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
                                fill="#fff" />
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
                    <h1 class="ah-section-title">Marcações de test drive</h1>
                    <p class="ah-section-sub">Listagem por dia e veículo. Só pode existir uma marcação por dia/hora.</p>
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
                <div class="ah-booking mb-4">
                    <form method="GET" action="reservations.php" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <div class="ah-form-group mb-0">
                                <label for="data">Filtrar por dia</label>
                                <input class="ah-form-control" type="date" id="data" name="data"
                                    value="<?php echo htmlspecialchars($dateFilter, ENT_QUOTES, "UTF-8"); ?>">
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
                                    <th>Ações</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (count($reservations) === 0): ?>
                                    <tr>
                                        <td colspan="7" style="color:var(--ah-muted)">
                                            Sem marcações para o filtro escolhido.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($reservations as $r): ?>
                                    <tr>
                                        <td style="color:var(--ah-white);font-weight:600">
                                            <?php echo htmlspecialchars(
                                                date("d/m/Y", strtotime($r["reservation_date"])),
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ); ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars(
                                                substr($r["reservation_time"], 0, 5),
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ); ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars(
                                                $r["brand"] . " " . $r["model"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ); ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($r["name"], ENT_QUOTES, "UTF-8"); ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($r["email"], ENT_QUOTES, "UTF-8"); ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars(ucfirst($r["status"]), ENT_QUOTES, "UTF-8"); ?>
                                        </td>
                                        <td>
                                            <?php if ($r["status"] === "agendada"): ?>
                                                <form method="POST" action="cancel_reservation.php">
                                                    <input type="hidden" name="csrf"
                                                        value="<?php echo htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8"); ?>">
                                                    <input type="hidden" name="reservation_id"
                                                        value="<?php echo (int) $r["id"]; ?>">
                                                    <button type="submit" class="btn btn-ghost btn-sm"
                                                        onclick="return confirm('Cancelar esta reserva?')">
                                                        Cancelar
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span style="color:var(--ah-muted)">
                                                    Sem ações
                                                </span>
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