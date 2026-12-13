<?php
$paginaAtual = basename($_SERVER["PHP_SELF"]);
$autenticado = isset($_SESSION["user_id"]);
$eAdmin = $autenticado && ($_SESSION["role"] ?? "") === "admin";
$inicialNav = mb_strtoupper(mb_substr($_SESSION["name"] ?? "U", 0, 1));

// A página que faz require pode já ter definido $navFotoUrl
// Se não definiu, fica vazio e mostra a letra
if (!isset($navFotoUrl)) {
    $navFotoUrl = "";
}
?>

<header>
    <nav class="ah-nav" aria-label="Principal">
        <div class="container">

            <a class="ah-brand" href="/index.php" aria-label="Início">
                <span class="ah-brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M3 13l2-5.5A2 2 0 0 1 6.9 6h10.2a2 2 0 0 1 1.9 1.5L21 13v5a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-1H6v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5z" fill="#fff"/>
                        <circle cx="7" cy="15" r="1.3" fill="#2f6bff"/>
                        <circle cx="17" cy="15" r="1.3" fill="#2f6bff"/>
                    </svg>
                </span>
                <span>Stand<b>Automobel</b></span>
            </a>

            <ul class="ah-nav-links ah-nav-desktop" role="list">

                <?php if ($eAdmin): ?>

                    <li><a href="/index.php" class="<?php echo $paginaAtual === 'index.php' && str_contains($_SERVER['PHP_SELF'], '/admin/') === false ? 'active' : ''; ?>">Início</a></li>
                    <li><a href="/admin/index.php" class="<?php echo $paginaAtual === 'index.php' && str_contains($_SERVER['PHP_SELF'], '/admin/') ? 'active' : ''; ?>">Painel Admin</a></li>
                    <li><a href="/admin/users.php" class="<?php echo $paginaAtual === 'users.php' ? 'active' : ''; ?>">Utilizadores</a></li>
                    <li><a href="/admin/vehicles.php" class="<?php echo $paginaAtual === 'vehicles.php' ? 'active' : ''; ?>">Veículos</a></li>
                    <li><a href="/admin/reservations.php" class="<?php echo $paginaAtual === 'reservations.php' ? 'active' : ''; ?>">Test drives</a></li>

                <?php elseif ($autenticado): ?>

                    <li><a href="/index.php" class="<?php echo $paginaAtual === 'index.php' ? 'active' : ''; ?>">Início</a></li>
                    <li><a href="/vehicles.php" class="<?php echo $paginaAtual === 'vehicles.php' || $paginaAtual === 'detail.php' ? 'active' : ''; ?>">Veículos</a></li>
                    <li><a href="/user/reservations.php" class="<?php echo $paginaAtual === 'reservations.php' ? 'active' : ''; ?>">As minhas reservas</a></li>
                    <li><a href="/user/favorites.php" class="<?php echo $paginaAtual === 'favorites.php' ? 'active' : ''; ?>">Favoritos</a></li>

                <?php else: ?>

                    <li><a href="/index.php" class="<?php echo $paginaAtual === 'index.php' ? 'active' : ''; ?>">Início</a></li>
                    <li><a href="/vehicles.php" class="<?php echo $paginaAtual === 'vehicles.php' || $paginaAtual === 'detail.php' ? 'active' : ''; ?>">Veículos</a></li>

                <?php endif; ?>

            </ul>

            <div class="ah-nav-cta ah-nav-desktop">

                <?php if ($autenticado): ?>

                    <?php if ($eAdmin): ?>
                        <a href="/logout.php" class="btn btn-ah btn-sm">Sair</a>
                    <?php else: ?>
                        <a href="/user/profile.php"
                           aria-label="O meu perfil"
                           title="O meu perfil"
                           style="text-decoration:none;display:inline-flex;align-items:center;padding:0;overflow:hidden;width:40px;height:40px;border-radius:50%;border:2px solid var(--ah-blue-bright, #2f6bff)">
                            <?php if ($navFotoUrl !== ""): ?>
                                <img
                                    src="<?php echo htmlspecialchars($navFotoUrl); ?>"
                                    alt="O meu perfil"
                                    width="40"
                                    height="40"
                                    style="width:40px;height:40px;border-radius:50%;object-fit:cover;display:block"
                                >
                            <?php else: ?>
                                <span style="width:40px;height:40px;display:grid;place-items:center;font-weight:700;color:#fff">
                                    <?php echo htmlspecialchars($inicialNav); ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>

                <?php else: ?>

                    <a href="/register.php" class="btn btn-ghost btn-sm">Registar</a>
                    <a href="/login.php" class="btn btn-ah btn-sm">Iniciar sessão</a>

                <?php endif; ?>

            </div>

        </div>
    </nav>
</header>