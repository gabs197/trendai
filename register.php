<?php
session_start();
require 'csrf.php';

// Prisijungęs naudotojas registracijos / prisijungimo puslapio nemato – nukreipiamas į pagrindinį
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$message = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $username = trim($_POST['user_name'] ?? '');
    $password = $_POST['psw'] ?? '';
    $password_repeat = $_POST['psw-repeat'] ?? '';

    if ($username === '' || $password === '' || $password_repeat === '') {
        $message = 'Užpildykite visus laukus.';

    } elseif (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
        $message = 'Naudotojo vardas turi būti 3–50 simbolių. Galimos lotyniškos raidės, skaičiai ir apatinis brūkšnys.';

    } elseif (
        mb_strlen($password, 'UTF-8') < 8 ||
        strlen($password) > 72 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[\p{P}\p{S}]/u', $password) ||
        preg_match('/\s/u', $password)
    ) {
        $message = 'Slaptažodis neatitinka reikalavimų.';

    } elseif ($password !== $password_repeat) {
        $message = 'Slaptažodžiai nesutampa.';

    } else {
        require 'db.php';

        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $query = $pdo->prepare(
                'INSERT INTO users (username, password_hash)
                 VALUES (?, ?)'
            );
            $query->execute([$username, $password_hash]);

            // Po registracijos vartotojas iškart prijungiamas
            session_regenerate_id(true);

            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['username'] = $username;
            $_SESSION['role'] = 'user';

            header('Location: dashboard.php');
            exit;

        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) == 1062) {
                $message = 'Šis naudotojo vardas jau užimtas.';
            } else {
                $message = 'Registracija nepavyko. Bandykite dar kartą.';
            }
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
    <title>Registracija</title>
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
        <h1>Registracija</h1>
        <p class="subtitle">Susikurkite paskyrą, kad galėtumėte stebėti tendencijas.</p>

        <form action="register.php" method="post">
            <?php echo csrf_field(); ?>

            <label for="user_name">Naudotojo vardas</label>
            <input type="text" id="user_name" name="user_name"
                   maxlength="50" autocomplete="username"
                   value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>" required>
            <p class="hint">3–50 simbolių: lotyniškos raidės, skaičiai ir apatinis brūkšnys.</p>

            <label for="psw">Slaptažodis</label>
            <input type="password" id="psw" name="psw"
                   autocomplete="new-password" required>
            <p class="hint">Bent 8 simboliai, didžioji ir mažoji raidė, skaičius ir specialusis simbolis, be tarpų.</p>

            <label for="psw-repeat">Pakartokite slaptažodį</label>
            <input type="password" id="psw-repeat" name="psw-repeat"
                   autocomplete="new-password" required>

            <label class="checkbox-label">
                <input type="checkbox" onclick="showPasswords(this.checked)">
                Rodyti slaptažodžius
            </label>

            <?php if ($message !== ''): ?>
                <p class="message"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <button type="submit" class="btn-49 btn-49-colors full-btn">Registruotis</button>
        </form>

        <p class="switch-link">Jau turite paskyrą? <a href="login.php">Prisijunkite</a></p>
    </div>

    <script>
    function showPasswords(show) {
        let type = show ? 'text' : 'password';

        document.getElementById('psw').type = type;
        document.getElementById('psw-repeat').type = type;
    }
    </script>
    <?php require 'footer.php'; ?>
</body>
</html>