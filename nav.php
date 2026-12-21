<?php
// Bendra viršutinė navigacijos juosta visiems prisijungusio naudotojo puslapiams.
// Prieš require 'nav.php' puslapis gali nustatyti $back_url:
// tada po juosta, kairėje, rodoma grįžimo rodyklė (gilesniuose puslapiuose).

$current_page = basename($_SERVER['PHP_SELF']);

// Viena juostos nuoroda; dabartinis puslapis paryškinamas
function nav_link($file, $text, $current_page) {
    $class = $file === $current_page ? 'nav-link active' : 'nav-link';
    return '<a href="' . $file . '" class="' . $class . '">' . $text . '</a>';
}
?>
<header class="topnav">
    <nav class="nav-links">
        <?php echo nav_link('dashboard.php', 'Pagrindinis', $current_page); ?>
        <?php if (is_admin()): ?>
            <?php echo nav_link('add_trend.php', 'Pridėti tendenciją', $current_page); ?>
        <?php else: ?>
            <!-- „Mano tendencijos“ su išskleidžiamu meniu -->
            <div class="nav-dropdown">
                <a href="my_trends.php"
                   class="nav-link<?php echo in_array($current_page, ['my_trends.php', 'add_trend.php']) ? ' active' : ''; ?>">Mano tendencijos</a>
                <div class="dropdown-menu">
                    <a href="add_trend.php">
                        <span>Pridėti tendenciją</span>
                        <span class="dropdown-plus" aria-hidden="true">+</span>
                    </a>
                </div>
            </div>
        <?php endif; ?>
        <?php echo nav_link('all_trends.php', 'Visos tendencijos', $current_page); ?>
        <?php if (is_admin()): ?>
            <!-- Naudotojų sąrašas ir trynimas – tik administratoriui -->
            <?php echo nav_link('admin_users.php', 'Naudotojai', $current_page); ?>
        <?php endif; ?>
        <?php echo nav_link('profile.php', 'Profilis', $current_page); ?>
    </nav>

    <form action="logout.php" method="post">
        <?php echo csrf_field(); ?>
        <button type="submit" class="nav-link nav-logout">Atsijungti</button>
    </form>
</header>

<?php if (!empty($back_url)): ?>
    <!-- Grįžimo rodyklė puslapio turinyje, kairėje -->
    <div class="page-back">
        <a href="<?php echo htmlspecialchars($back_url, ENT_QUOTES, 'UTF-8'); ?>"
           class="back-btn" aria-label="Grįžti">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="15 5 8 12 15 19"></polyline>
            </svg>
        </a>
    </div>
<?php endif; ?>

<?php
// =========================
// Iššokantys pranešimai (apatiniame dešiniajame kampe)
// $_SESSION['flash']       – sėkmės pranešimas (žalias)
// $_SESSION['flash_error'] – klaidos pranešimas (raudonas)
// Parodomi vieną kartą ir iškart ištrinami iš sesijos.
// =========================
$toasts = [];

if (isset($_SESSION['flash'])) {
    $toasts[] = ['type' => 'success', 'text' => $_SESSION['flash']];
    unset($_SESSION['flash']);
}
if (isset($_SESSION['flash_error'])) {
    $toasts[] = ['type' => 'error', 'text' => $_SESSION['flash_error']];
    unset($_SESSION['flash_error']);
}
?>

<?php if (count($toasts) > 0): ?>
    <div class="toast-area">
        <?php foreach ($toasts as $toast): ?>
            <div class="toast toast-<?php echo $toast['type']; ?>"
                 role="<?php echo $toast['type'] === 'error' ? 'alert' : 'status'; ?>">
                <span class="toast-icon" aria-hidden="true"><?php echo $toast['type'] === 'error' ? '!' : '✓'; ?></span>
                <span class="toast-text"><?php echo htmlspecialchars($toast['text'], ENT_QUOTES, 'UTF-8'); ?></span>
                <button type="button" class="toast-close" aria-label="Uždaryti">✕</button>
            </div>
        <?php endforeach; ?>
    </div>

    <script>
    // Pranešimas dingsta po 5 sekundžių arba paspaudus ✕
    document.querySelectorAll('.toast').forEach(function (toast) {
        function hide() {
            toast.classList.add('toast-hide');
            setTimeout(function () { toast.remove(); }, 300);
        }

        toast.querySelector('.toast-close').addEventListener('click', hide);
        setTimeout(hide, 5000);
    });
    </script>
<?php endif; ?>