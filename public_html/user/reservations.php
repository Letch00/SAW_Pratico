<?php
require __DIR__ . "/../../config/database.php";

session_set_cookie_params([
    "lifetime" => 0,
    "path"     => "/",
    "httponly" => true,
    "samesite" => "Lax"
]);
session_start();

if (!isset($_SESSION["user_id"])) {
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


// O id vem SEMPRE da sessão: cada utente só vê as suas reservas
$idUtilizador = (int) $_SESSION["user_id"];
$nome = $_SESSION["name"] ?? "Cliente";

$reservas = [];
$erro = "";

try {

$ligacao->query("
    UPDATE reservations
    SET status = 'completed'
    WHERE status = 'active'
      AND DATE_ADD(CONCAT(reservation_date, ' ', reservation_time), INTERVAL 1 HOUR) <= NOW()
");

    $stmt = $ligacao->prepare("
        SELECT
            r.id,
            r.reservation_date,
            r.reservation_time,
            r.status,
            v.id AS vehicle_id,
            v.brand,
            v.model,
            v.image
        FROM reservations r
        JOIN vehicles v ON v.id = r.vehicle_id
        WHERE r.user_id = ?
        ORDER BY r.reservation_date DESC, r.reservation_time DESC
    ");
    $stmt->bind_param("i", $idUtilizador);
    $stmt->execute();
    $resultado = $stmt->get_result();

    while ($linha = $resultado->fetch_assoc()) {
        $reservas[] = $linha;
    }

    $stmt->close();

} catch (Exception $e) {
    error_log("Erro reservations.php: " . $e->getMessage());
    $erro = "Não foi possível carregar as reservas. Tente novamente mais tarde.";
}

// Buscar foto e nome do utilizador para o avatar
$navFotoUrl = "";
$navInicial = strtoupper(mb_substr($_SESSION["name"] ?? "C", 0, 1));

$stmtNav = $ligacao->prepare("SELECT name, photo FROM users WHERE id = ?");
$stmtNav->bind_param("i", $idUtilizador); // Nota: em favorites.php a variável chama-se $userId
$stmtNav->execute();
$navUser = $stmtNav->get_result()->fetch_assoc();
$stmtNav->close();

if ($navUser) {
    $navInicial = strtoupper(mb_substr($navUser["name"], 0, 1));
    if (!empty($navUser["photo"]) && is_file(__DIR__ . "/../" . $navUser["photo"])) {
        $navFotoUrl = "../" . $navUser["photo"];
    }
}


$ligacao->close();

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

        <header>
        <nav class="ah-nav" aria-label="Principal">
            <div class="container">
                <a class="ah-brand" href="../index.php" aria-label="Início">
                    <span class="ah-brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M3 13l2-5.5A2 2 0 0 1 6.9 6h10.2a2 2 0 0 1 1.9 1.5L21 13v5a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-1H6v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5z" fill="#fff"/><circle cx="7" cy="15" r="1.3" fill="#2f6bff"/><circle cx="17" cy="15" r="1.3" fill="#2f6bff"/></svg>
                    </span>
                    <span>Stand<b>Automobel</b></span>
                </a>

                <ul class="ah-nav-links ah-nav-desktop" role="list">
                    <li><a href="../index.php">Início</a></li>
                    <li><a href="../vehicles.php">Veículos</a></li>
                    <li><a href="reservations.php" class="active">As minhas reservas</a></li>
                    <li><a href="favorites.php">Favoritos</a></li>
                </ul>

                <div class="ah-nav-cta ah-nav-desktop">
                    <a href="profile.php" aria-label="O meu perfil" title="O meu perfil" style="text-decoration:none;display:inline-flex;align-items:center">
                        <?php if ($navFotoUrl !== ""): ?>
                            <img
                                src="<?php echo htmlspecialchars($navFotoUrl); ?>"
                                alt="O meu perfil"
                                width="40"
                                height="40"
                                style="width:40px;height:40px;border-radius:50%;object-fit:cover;border:2px solid var(--ah-line);display:block"
                            >
                        <?php else: ?>
                            <span class="ah-brand-mark" style="width:40px;height:40px;border-radius:50%;font:700 1.1rem var(--ah-font-display);color:#fff;display:grid;place-items:center">
                                <?php echo htmlspecialchars($navInicial); ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>
        </nav>
    </header>


    <main>
        <section class="ah-section">
            <div class="container">

                <div class="ah-section-head mb-4">
                    <h1 class="ah-section-title">As minhas reservas</h1>
                    <p class="ah-section-sub">Histórico de test drives marcados por <?php echo htmlspecialchars($nome); ?>.</p>
                </div>

                <?php if ($erro != ""): ?>

                    <div class="ah-error show" role="alert">
                        <?php echo htmlspecialchars($erro); ?>
                    </div>

                <?php elseif (count($reservas) === 0): ?>

                    <div class="ah-booking">
                        <p class="mb-3" style="color: var(--ah-muted);">Ainda não tem reservas de test drive.</p>
                        <a href="../vehicles.php" class="btn btn-ah">Ver veículos</a>
                    </div>

                <?php else: ?>

                    <div class="row g-4">
                        <?php foreach ($reservas as $r): ?>
                            <?php
                            $foto = !empty($r["image"]) ? "../assets/images/" . basename($r["image"]) : "";
                            $estado = $r["status"];
                                if ($estado === "cancelled") {
                                    $textoEstado = "Cancelada";
                               } elseif ($estado === "completed" ||
                                    (strtotime($r["reservation_date"] . " " . $r["reservation_time"]) + 3600) <= time()) {
                                    $textoEstado = "Concluída";
                                } else {
                                    $textoEstado = "Agendada";
                                }
                            ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="ah-booking h-100">
                                    <div class="d-flex gap-3 align-items-start mb-3">
                                        <?php if ($foto !== ""): ?>
                                            <img
                                                src="<?php echo htmlspecialchars($foto); ?>"
                                                alt=""
                                                width="88"
                                                height="66"
                                                style="object-fit:cover;border-radius:10px;flex-shrink:0"
                                            >
                                        <?php else: ?>
                                            <div style="width:88px;height:66px;display:flex;align-items:center;justify-content:center;background:var(--ah-surface-2);color:var(--ah-muted);border-radius:10px;flex-shrink:0;font-size:.75rem;text-align:center">Sem imagem</div>
                                        <?php endif; ?>
                                        <div>
                                            <h2 style="font-size:1.15rem;margin:0 0 .35rem">
                                                <?php echo htmlspecialchars($r["brand"] . " " . $r["model"]); ?>
                                            </h2>
                                            <span class="ah-badge <?php echo $estado === "cancelled" ? "" : ($textoEstado === "Agendada" ? "new" : ""); ?>"
                                                  style="position:static;display:inline-block">
                                                <?php echo htmlspecialchars($textoEstado); ?>
                                            </span>
                                            <div class="ah-spec-row" style="margin:0"><?php if (
    $r["status"] === "active" &&
    strtotime($r["reservation_date"] . " " . $r["reservation_time"]) > time()
): ?>

    <form method="POST" action="cancel_reservation.php" class="mt-3">

        <input type="hidden" name="csrf"
            value="<?php echo htmlspecialchars($_SESSION["csrf"] ?? "", ENT_QUOTES, "UTF-8"); ?>">

        <input type="hidden" name="reservation_id"
            value="<?php echo (int) $r["id"]; ?>">

        <button type="submit" class="btn btn-ghost btn-sm w-100"
            onclick="return confirm('Tens a certeza de que pretendes cancelar esta reserva?')">
            Cancelar reserva
        </button>

    </form>

<?php endif; ?></div>
                                        </div>
                                    </div>

                                    <div class="ah-spec-row" style="margin:0">
                                        <span class="ah-spec">Data: <?php echo htmlspecialchars(date("d/m/Y", strtotime($r["reservation_date"]))); ?></span>
                                        <span class="ah-spec">Hora: <?php echo htmlspecialchars(substr($r["reservation_time"], 0, 5)); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                <?php endif; ?>

            </div>
        </section>
    </main>

</body>

</html>