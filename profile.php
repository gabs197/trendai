<?php
require 'auth.php';
require_login();
require 'db.php';
require 'helpers.php';
require 'user_delete.php';

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

$uid = $_SESSION['user_id'];

// =========================
// PŽ profilio laukai
// =========================
$limits = [
    'brand_name' => 100,
    'category' => 100,
    'audience' => 500,
    'brand_values' => 500,
    'tone' => 500,
];

$labels = [
    'brand_name' => 'PŽ pavadinimas',
    'category' => 'Produkto ar paslaugos kategorija',
    'audience' => 'Tikslinė auditorija',
    'brand_values' => 'Vertybės',
    'tone' => 'Komunikacijos tonas',
];

$query = $pdo->prepare(
    'SELECT brand_name, category, audience, brand_values, tone
     FROM brand_profiles
     WHERE user_id = ?'
);
$query->execute([$uid]);
$profile = $query->fetch();

$data = $profile ?: array_fill_keys(array_keys($limits), '');

$brand_message = '';
$account_message = '';
$delete_message = '';
$new_username = $_SESSION['username'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    // Kuri forma pateikta: PŽ profilis ar paskyros duomenys
    $form = $_POST['form'] ?? '';

    // =========================
    // 1. PŽ profilis (tik paprastam naudotojui)
    // =========================
    if ($form === 'brand' && !is_admin()) {
        foreach ($limits as $field => $max) {
            $data[$field] = trim($_POST[$field] ?? '');
        }

        foreach ($limits as $field => $max) {
            if (mb_strlen($data[$field], 'UTF-8') > $max) {
                $brand_message = 'Laukas „' . $labels[$field] . '“ negali būti ilgesnis nei ' . $max . ' simbolių.';
                break;
            }
        }

        // Jei visi laukai išvalyti, profilis tiesiog ištrinamas
        $all_empty = implode('', $data) === '';

        if ($brand_message === '' && $all_empty) {
            $query = $pdo->prepare('DELETE FROM brand_profiles WHERE user_id = ?');
            $query->execute([$uid]);

            $_SESSION['flash'] = 'PŽ profilis ištrintas.';
            header('Location: profile.php');
            exit;
        }

        if ($brand_message === '') {
            $query = $pdo->prepare(
                'INSERT INTO brand_profiles
                    (user_id, brand_name, category, audience, brand_values, tone)
                 VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    brand_name = VALUES(brand_name),
                    category = VALUES(category),
                    audience = VALUES(audience),
                    brand_values = VALUES(brand_values),
                    tone = VALUES(tone)'
            );
            $query->execute([
                $uid,
                $data['brand_name'],
                $data['category'],
                $data['audience'],
                $data['brand_values'],
                $data['tone'],
            ]);

            $_SESSION['flash'] = 'PŽ profilis išsaugotas.';
            header('Location: profile.php');
            exit;
        }
    }

    // =========================
    // 1a. PŽ profilio ištrynimas
    // =========================
    if ($form === 'brand_delete' && !is_admin()) {
        $query = $pdo->prepare('DELETE FROM brand_profiles WHERE user_id = ?');
        $query->execute([$uid]);

        $_SESSION['flash'] = 'PŽ profilis ištrintas.';
        header('Location: profile.php');
        exit;
    }

    // =========================
    // 3. Paskyros ištrynimas
    // Asmeniniai duomenys (paskyra, PŽ profilis, II lygio vertinimai, „Mano tendencijos“) ištrinami.
    // Bendri duomenys (tendencijos, rodikliai, įrašai, stadijų vertinimai) lieka kitiems naudotojams,
    // bet be autoriaus: user_id pakeičiamas į NULL
    // =========================
    // Administratorius savo paskyros trinti negali (tik paprastas naudotojas)
    if ($form === 'delete_account' && !is_admin()) {
        $current = $_POST['delete_psw'] ?? '';

        $query = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $query->execute([$uid]);
        $hash = $query->fetchColumn();

        if ($current === '' || !password_verify($current, $hash)) {
            $delete_message = 'Neteisingas slaptažodis.';

        } else {
            // Ištrynimas aprašytas user_delete.php (bendri duomenys lieka be autoriaus)
            if (!delete_user($pdo, $uid, false)) {
                $delete_message = 'Paskyros ištrinti nepavyko. Bandykite dar kartą.';
            }

            if ($delete_message === '') {
                // Sesija baigiama – naudotojas atjungiamas
                $_SESSION = [];
                session_destroy();
                header('Location: login.php?deleted=1');
                exit;
            }
        }
    }

    // =========================
    // 2. Paskyra: naudotojo vardas ir slaptažodis
    // =========================
    if ($form === 'account') {
        $current = $_POST['current_psw'] ?? '';
        $new_username = trim($_POST['new_username'] ?? '');
        $new_psw = $_POST['new_psw'] ?? '';
        $new_psw_repeat = $_POST['new_psw_repeat'] ?? '';

        $change_name = $new_username !== $_SESSION['username'];
        $change_psw = $new_psw !== '' || $new_psw_repeat !== '';

        // Dabartinis slaptažodis patvirtina, kad keičia pats paskyros savininkas
        $query = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $query->execute([$uid]);
        $hash = $query->fetchColumn();

        if (!$change_name && !$change_psw) {
            $account_message = 'Nieko nepakeitėte.';

        } elseif ($current === '' || !password_verify($current, $hash)) {
            $account_message = 'Neteisingas dabartinis slaptažodis.';

        } elseif ($change_name && !is_valid_username($new_username)) {
            $account_message = 'Naudotojo vardas turi būti 3–50 simbolių. Galimos lotyniškos raidės, skaičiai ir apatinis brūkšnys.';

        } elseif ($change_psw && !is_valid_password($new_psw)) {
            $account_message = 'Naujas slaptažodis neatitinka reikalavimų.';

        } elseif ($change_psw && $new_psw !== $new_psw_repeat) {
            $account_message = 'Nauji slaptažodžiai nesutampa.';

        } else {
            try {
                if ($change_name) {
                    $query = $pdo->prepare('UPDATE users SET username = ? WHERE id = ?');
                    $query->execute([$new_username, $uid]);
                    $_SESSION['username'] = $new_username;
                }

                if ($change_psw) {
                    $query = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                    $query->execute([password_hash($new_psw, PASSWORD_DEFAULT), $uid]);

                    // Po slaptažodžio keitimo sukuriamas naujas sesijos ID
                    session_regenerate_id(true);
                }

                $_SESSION['flash'] = 'Paskyros duomenys atnaujinti.';
                header('Location: profile.php');
                exit;

            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? null) == 1062) {
                    $account_message = 'Šis naudotojo vardas jau užimtas.';
                } else {
                    $account_message = 'Pakeisti nepavyko. Bandykite dar kartą.';
                }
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
    <title>Profilis</title>
</head>
<body>
    <?php require 'nav.php'; ?>

    <div class="cards-row">

        <!-- Paskyros duomenys -->
        <div class="form-card">
            <h1>Paskyra</h1>
            <p class="subtitle">Pakeiskite vartotojo vardą arba slaptažodį.</p>


            <form action="profile.php" method="post">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="form" value="account">

                <label for="new_username">Naudotojo vardas</label>
                <input type="text" id="new_username" name="new_username" maxlength="50"
                       autocomplete="username" value="<?php echo e($new_username); ?>" required>
                <p class="hint">3–50 simbolių: lotyniškos raidės, skaičiai ir apatinis brūkšnys.</p>

                <label for="current_psw">Dabartinis slaptažodis *</label>
                <input type="password" id="current_psw" name="current_psw"
                       autocomplete="current-password" required>
                <p class="hint">Reikalingas bet kokiam pakeitimui patvirtinti.</p>

                <label for="new_psw">Naujas slaptažodis</label>
                <input type="password" id="new_psw" name="new_psw" autocomplete="new-password">
                <p class="hint">Palikite tuščią, jei slaptažodžio nekeičiate. Bent 8 simboliai, didžioji ir mažoji raidė, skaičius ir specialusis simbolis, be tarpų.</p>

                <label for="new_psw_repeat">Pakartokite naują slaptažodį</label>
                <input type="password" id="new_psw_repeat" name="new_psw_repeat" autocomplete="new-password">

                <label class="checkbox-label">
                    <input type="checkbox" onclick="showPasswords(this.checked)">
                    Rodyti slaptažodžius
                </label>

                <?php if ($account_message !== ''): ?>
                    <p class="message"><?php echo e($account_message); ?></p>
                <?php endif; ?>

                <div class="form-actions">
                    <button type="submit" class="btn-49 btn-49-colors">Išsaugoti</button>
                </div>
            </form>

            <!-- Paskyros ištrynimas (atskira forma, patvirtinama slaptažodžiu); administratoriui nerodoma -->
            <?php if (!is_admin()): ?>
            <details class="delete-account" <?php if ($delete_message !== '') echo 'open'; ?>>
                <summary>Ištrinti paskyrą</summary>
                <p class="hint">
                    Bus ištrinta paskyra, PŽ profilis, jūsų tinkamumo vertinimai ir sąrašas „Mano tendencijos“.
                    Jūsų įvesti tendencijų rodikliai ir įrašai liks sistemoje kitiems naudotojams, bet be jūsų vardo.
                    Šio veiksmo atšaukti negalima.
                </p>

                <form action="profile.php" method="post"
                      onsubmit="return confirm('Ar tikrai ištrinti paskyrą? Šio veiksmo atšaukti negalima.');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="form" value="delete_account">

                    <label for="delete_psw">Slaptažodis *</label>
                    <input type="password" id="delete_psw" name="delete_psw"
                           autocomplete="current-password" required>

                    <?php if ($delete_message !== ''): ?>
                        <p class="message"><?php echo e($delete_message); ?></p>
                    <?php endif; ?>

                    <div class="form-actions">
                        <button type="submit" class="danger-btn">Ištrinti paskyrą</button>
                    </div>
                </form>
            </details>
            <?php endif; ?>
        </div>

        <?php if (!is_admin()): ?>
            <!-- PŽ profilis -->
            <div class="form-card">
                <h1>PŽ profilis</h1>
                <p class="subtitle">
                    Ši informacija naudojama vertinant, ar tendencija tinka jūsų PŽ komunikacijai.
                    Ją matote tik jūs.
                </p>


                <form action="profile.php" method="post">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="form" value="brand">

                    <p class="hint">
                        Laukus galite pildyti ne visus. Norėdami pašalinti vieno lauko informaciją,
                        spauskite „Išvalyti“, tada „Išsaugoti“.
                    </p>

                    <div class="label-row">
                        <label for="brand_name">PŽ pavadinimas</label>
                        <button type="button" class="field-clear" data-target="brand_name">✕ Išvalyti</button>
                    </div>
                    <input type="text" id="brand_name" name="brand_name" maxlength="100"
                           autocomplete="off" value="<?php echo e($data['brand_name']); ?>">

                    <div class="label-row">
                        <label for="category">Produkto ar paslaugos kategorija</label>
                        <button type="button" class="field-clear" data-target="category">✕ Išvalyti</button>
                    </div>
                    <input type="text" id="category" name="category" maxlength="100"
                           autocomplete="off" placeholder="Pvz., kavinė, kosmetika, mobilusis ryšys"
                           value="<?php echo e($data['category']); ?>">

                    <div class="label-row">
                        <label for="audience">Tikslinė auditorija</label>
                        <button type="button" class="field-clear" data-target="audience">✕ Išvalyti</button>
                    </div>
                    <textarea id="audience" name="audience" maxlength="500" rows="3"
                              placeholder="Pvz., amžius, interesai, kur ir kaip naudojasi TikTok"><?php echo e($data['audience']); ?></textarea>

                    <div class="label-row">
                        <label for="brand_values">Vertybės</label>
                        <button type="button" class="field-clear" data-target="brand_values">✕ Išvalyti</button>
                    </div>
                    <textarea id="brand_values" name="brand_values" maxlength="500" rows="3"
                              placeholder="Kokias vertybes PŽ deklaruoja ir kurių temų vengia"><?php echo e($data['brand_values']); ?></textarea>

                    <div class="label-row">
                        <label for="tone">Komunikacijos tonas</label>
                        <button type="button" class="field-clear" data-target="tone">✕ Išvalyti</button>
                    </div>
                    <textarea id="tone" name="tone" maxlength="500" rows="3"
                              placeholder="Pvz., formalumas, humoras, kalbos stilius"><?php echo e($data['tone']); ?></textarea>

                    <?php if ($brand_message !== ''): ?>
                        <p class="message"><?php echo e($brand_message); ?></p>
                    <?php endif; ?>

                    <div class="form-actions profile-actions">
                        <?php if ($profile): ?>
                            <!-- Mygtukas priklauso atskirai trynimo formai (atributas form) -->
                            <button type="submit" form="brand-delete-form" class="danger-btn">
                                Ištrinti visą informaciją
                            </button>
                        <?php endif; ?>
                        <button type="submit" class="btn-49 btn-49-colors">Išsaugoti</button>
                    </div>
                </form>

                <?php if ($profile): ?>
                    <!-- Trynimo forma: viena forma negali būti kitos viduje, todėl ji atskira -->
                    <form id="brand-delete-form" action="profile.php" method="post"
                          onsubmit="return confirm('Ištrinti PŽ profilį? Šių duomenų atkurti nepavyks.');">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="form" value="brand_delete">
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>

    <script>
    // „Išvalyti“ ištuština tik vieną lauką; pakeitimas įsigalioja paspaudus „Išsaugoti“.
    // Mygtukas rodomas tik tada, kai lauke kažkas parašyta.
    document.querySelectorAll('.field-clear').forEach(function (button) {
        let field = document.getElementById(button.dataset.target);

        function updateButton() {
            button.hidden = field.value.trim() === '';
        }

        button.addEventListener('click', function () {
            field.value = '';
            updateButton();
            field.focus();
        });

        field.addEventListener('input', updateButton);
        updateButton();
    });

    function showPasswords(show) {
        let type = show ? 'text' : 'password';

        document.getElementById('new_psw').type = type;
        document.getElementById('new_psw_repeat').type = type;
        document.getElementById('current_psw').type = type;
    }
    </script>
    <?php require 'footer.php'; ?>
</body>
</html>