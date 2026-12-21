<?php
session_start();
require 'csrf.php';

// Prisijungęs naudotojas registracijos / prisijungimo puslapio nemato – nukreipiamas į pagrindinį
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$message = '';

// Atėjus po automatinio atjungimo (žr. auth.php)
if (isset($_GET['timeout'])) {
    $message = 'Sesija baigėsi dėl neveiklumo. Prisijunkite iš naujo.';
}
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $username = trim($_POST['user_name'] ?? '');
    $password = $_POST['psw'] ?? '';

    if ($username === '' || $password === '') {
        $message = 'Užpildykite visus laukus.';
    } else {
        require 'db.php';

        $query = $pdo->prepare(
            'SELECT id, username, password_hash, role
             FROM users
             WHERE username = ?'
        );
        $query->execute([$username]);
        $user = $query->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            header('Location: dashboard.php');
            exit;
        } else {
            $message = 'Neteisingas naudotojo vardas arba slaptažodis. Jei dar neturite paskyros, užsiregistruokite.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <title>Prisijungimas</title>
</head>
<body>
    <header>
        <a href="index.php" class="back-btn" aria-label="Grįžti">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="15 5 8 12 15 19"></polyline>
            </svg>
        </a>
    </header>

    <div class="form-card">
        <h1>Prisijungimas</h1>
        <p class="subtitle">Prisijunkite, kad galėtumėte stebėti tendencijas.</p>

        <form action="login.php" method="post">
            <?php echo csrf_field(); ?>

            <label for="user_name">Naudotojo vardas</label>
            <input type="text" id="user_name" name="user_name"
                   maxlength="50" autocomplete="username"
                   value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>" required>

            <label for="psw">Slaptažodis</label>
            <input type="password" id="psw" name="psw"
                   autocomplete="current-password" required>

            <label class="checkbox-label">
                <input type="checkbox" onclick="showPassword(this.checked)">
                Rodyti slaptažodį
            </label>

            <?php if ($message !== ''): ?>
                <p class="message"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <button type="submit" class="btn-49 btn-49-colors full-btn">Prisijungti</button>
        </form>

        <p class="switch-link">Neturite paskyros? <a href="register.php">Registruokitės</a></p>
    </div>

    <script>
    function showPassword(show) {
        document.getElementById('psw').type = show ? 'text' : 'password';
    }
    </script>
    <?php require 'footer.php'; ?>
</body>
</html>