<?php
require 'auth.php';
require_login();
require 'db.php';
require 'helpers.php';
require 'user_delete.php';

// Puslapis skirtas tik administratoriui
if (!is_admin()) {
    http_response_code(403);
    exit('Prieiga draudžiama.');
}

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $delete_id = filter_var($_POST['user_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $with_data = isset($_POST['with_data']);

    $query = $pdo->prepare('SELECT id, username, role FROM users WHERE id = ?');
    $query->execute([$delete_id]);
    $target = $delete_id ? $query->fetch() : false;

    if (!$target) {
        $message = 'Naudotojas nerastas.';

    } elseif ($target['role'] === 'admin') {
        // Administratorių čia trinti negalima (savo paskyrą – per „Profilis“)
        $message = 'Administratoriaus paskyros čia ištrinti negalima.';

    } elseif (!delete_user($pdo, $target['id'], $with_data)) {
        $message = 'Naudotojo ištrinti nepavyko.';

    } else {
        $_SESSION['flash'] = 'Naudotojas „' . $target['username'] . '“ ištrintas'
            . ($with_data ? ' kartu su jo duomenimis.' : '.');
        header('Location: admin_users.php');
        exit;
    }
}

// Visi naudotojai su jų įvestų duomenų kiekiu (kad būtų matyti, kas galimai šlamštas)
$users = $pdo->query(
    'SELECT u.id, u.username, u.role, u.created_at,
            (SELECT COUNT(*) FROM trends t WHERE t.created_by = u.id) AS trend_count,
            (SELECT COUNT(*) FROM trend_observations o WHERE o.user_id = u.id)
          + (SELECT COUNT(*) FROM post_observations p WHERE p.user_id = u.id) AS data_count
     FROM users u
     ORDER BY u.created_at DESC'
)->fetchAll();
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <title>Naudotojai</title>
</head>
<body>
    <?php require 'nav.php'; ?>

    <h1>Naudotojai</h1>
    <p class="subtitle center-hint">
        Ištrynus naudotoją, jo įvesti duomenys lieka sistemoje be autoriaus.
        Šlamšto atveju pažymėkite „su duomenimis“ – tada ištrinamos ir jo sukurtos tendencijos, rodikliai bei įrašai.
    </p>

    <?php if ($message !== ''): ?>
        <p class="message center-hint"><?php echo e($message); ?></p>
    <?php endif; ?>

    <table class="trend-table">
        <tr>
            <th>Naudotojo vardas</th>
            <th>Rolė</th>
            <th>Užsiregistravo</th>
            <th>Tendencijų</th>
            <th>Įvestų duomenų</th>
            <th></th>
        </tr>
        <?php foreach ($users as $user): ?>
            <tr>
                <td><?php echo e($user['username']); ?></td>
                <td><?php echo $user['role'] === 'admin' ? 'Administratorius' : 'Naudotojas'; ?></td>
                <td><?php echo e(substr($user['created_at'], 0, 10)); ?></td>
                <td><?php echo (int)$user['trend_count']; ?></td>
                <td><?php echo (int)$user['data_count']; ?></td>
                <td>
                    <?php if ($user['role'] !== 'admin'): ?>
                        <form action="admin_users.php" method="post" class="user-delete-form"
                              onsubmit="return confirm(this.with_data.checked
                                  ? 'Ištrinti naudotoją IR visus jo duomenis? Atšaukti negalima.'
                                  : 'Ištrinti naudotoją? Jo duomenys liks be autoriaus.');">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                            <label class="small-text">
                                <input type="checkbox" name="with_data"> su duomenimis
                            </label>
                            <button type="submit" class="delete-btn">
                                <span class="label">Trinti</span>
                                <span class="icon">✕</span>
                            </button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php require 'footer.php'; ?>
</body>
</html>