<?php
require 'auth.php';
require_login();
require 'db.php';
require 'helpers.php';

date_default_timezone_set('Europe/Vilnius');

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

$tone_options = [
    'positive' => 'Teigiamas',
    'neutral' => 'Neutralus',
    'mixed' => 'Mišrus',
    'negative' => 'Neigiamas',
];

// Trys režimai:
// 1) „pending“: 2 žingsnis po add_trend.php, 1 žingsnio duomenys dar sesijoje;
// 2) „post_id“: vėlesnės dienos duomenys jau stebimam įrašui (iš post.php);
// 3) „trend_id“: naujas stebimas įrašas esamai tendencijai, be tendencijos rodiklių (iš trend.php).
$is_pending = isset($_GET['pending']) || isset($_POST['pending']);
$new_trend_id = filter_var($_GET['trend_id'] ?? $_POST['trend_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$is_new_post = !$is_pending && $new_trend_id !== false;
$pending = null;
$post = null;
$posts = [];

if ($is_pending) {
    $pending = $_SESSION['pending'] ?? null;

    if (!$pending) {
        // Sesijoje nieko nėra (pvz., jau išsaugota ar išeita iš formos)
        header('Location: ' . list_page());
        exit;
    }

    $trend_name = $pending['name'];
    $observed_on = $pending['observed_on'];

    // Esamos tendencijos jau stebimi įrašai pasirinkimui
    if ($pending['trend_id']) {
        $query = $pdo->prepare('SELECT id, url, label FROM tracked_posts WHERE trend_id = ? ORDER BY created_at');
        $query->execute([$pending['trend_id']]);
        $posts = $query->fetchAll();
    }

    $back_url = 'add_trend.php?resume=1'
        . ($pending['trend_id'] ? '&trend_id=' . $pending['trend_id'] : '');

} elseif ($is_new_post) {
    $query = $pdo->prepare('SELECT id, name FROM trends WHERE id = ?');
    $query->execute([$new_trend_id]);
    $new_trend = $query->fetch();

    if (!$new_trend) {
        http_response_code(404);
        exit('Tendencija nerasta.');
    }

    $trend_name = $new_trend['name'];
    $observed_on = date('Y-m-d');
    $back_url = 'trend.php?id=' . $new_trend['id'];

} else {
    $post_id = filter_var($_GET['post_id'] ?? $_POST['post_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($post_id === false) {
        http_response_code(404);
        exit('Įrašas nerastas.');
    }

    $query = $pdo->prepare(
        'SELECT p.id, p.url, p.label, p.trend_id, t.name AS trend_name
         FROM tracked_posts p
         JOIN trends t ON t.id = p.trend_id
         WHERE p.id = ?'
    );
    $query->execute([$post_id]);
    $post = $query->fetch();

    if (!$post) {
        http_response_code(404);
        exit('Įrašas nerastas.');
    }

    $trend_name = $post['trend_name'];
    $observed_on = date('Y-m-d');
    $back_url = 'post.php?id=' . $post['id'];
}

$message = '';

$post_choice = 'new';
$url = '';
$views = '';
$likes = '';
$comments = '';
$shares = '';
$saves = '';
$comment_tone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    // 2 žingsnyje data iš 1 žingsnio; vėlesnių dienų režime ją galima keisti
    if (!$is_pending) {
        $observed_on = $_POST['observed_on'] ?? '';
    }

    $post_choice = $_POST['post_choice'] ?? 'new';
    $url = trim($_POST['url'] ?? '');
    // Tarpai tarp tūkstančių pašalinami prieš tikrinimą
    $views = clean_number($_POST['views'] ?? '');
    $likes = clean_number($_POST['likes'] ?? '');
    $comments = clean_number($_POST['comments'] ?? '');
    $shares = clean_number($_POST['shares'] ?? '');
    $saves = clean_number($_POST['saves'] ?? '');
    $comment_tone = $_POST['comment_tone'] ?? '';

    $count_rule = ['options' => ['min_range' => 0, 'max_range' => 4294967295]];
    $date = DateTime::createFromFormat('Y-m-d', $observed_on);
    $has_metrics = !($views === '' && $likes === '' && $comments === '' && $shares === ''
        && $saves === '' && $comment_tone === '');

    // 2 žingsnyje: pasirinktas esamas įrašas turi priklausyti šiai tendencijai
    $existing_post = null;

    if ($is_pending && $post_choice !== 'new' && $pending['trend_id']) {
        $chosen_id = filter_var($post_choice, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($chosen_id !== false) {
            $query = $pdo->prepare('SELECT id FROM tracked_posts WHERE id = ? AND trend_id = ?');
            $query->execute([$chosen_id, $pending['trend_id']]);
            $existing_post = $query->fetch();
        }
    }

    // Ar 2 žingsnyje nurodytas koks nors įrašas?
    $has_post = $is_new_post ? $url !== '' : (!$is_pending || $existing_post || $url !== '');

    // Jei kuriama nauja tendencija, dar kartą tikriname, ar jos niekas nesukūrė per tą laiką
    $name_taken = false;

    if ($is_pending && !$pending['trend_id']) {
        $query = $pdo->prepare('SELECT id FROM trends WHERE name = ?');
        $query->execute([$pending['name']]);
        $name_taken = (bool)$query->fetch();
    }

    if (!$date || $date->format('Y-m-d') !== $observed_on) {
        $message = 'Įveskite teisingą fiksavimo datą.';

    } elseif ($observed_on > date('Y-m-d')) {
        $message = 'Fiksavimo data negali būti ateityje.';

    } elseif ($is_pending && $post_choice !== 'new' && !$existing_post) {
        $message = 'Pasirinkite įrašą iš sąrašo.';

    } elseif ($is_new_post && $url === '') {
        $message = 'Įveskite TikTok įrašo nuorodą.';

    } elseif ((($is_pending && $post_choice === 'new') || $is_new_post) && $url !== '' && !is_valid_tiktok_url($url)) {
       $message = 'Įveskite teisingą TikTok įrašo nuorodą, pvz., https://www.tiktok.com/@vardas/video/... arba https://vm.tiktok.com/...';

    } elseif ($views !== '' && filter_var($views, FILTER_VALIDATE_INT, $count_rule) === false) {
        $message = 'Peržiūrų skaičius turi būti neneigiamas sveikasis skaičius.';

    } elseif ($likes !== '' && filter_var($likes, FILTER_VALIDATE_INT, $count_rule) === false) {
        $message = 'Patiktukų skaičius turi būti neneigiamas sveikasis skaičius.';

    } elseif ($comments !== '' && filter_var($comments, FILTER_VALIDATE_INT, $count_rule) === false) {
        $message = 'Komentarų skaičius turi būti neneigiamas sveikasis skaičius.';

    } elseif ($shares !== '' && filter_var($shares, FILTER_VALIDATE_INT, $count_rule) === false) {
        $message = 'Pasidalijimų skaičius turi būti neneigiamas sveikasis skaičius.';

    } elseif ($saves !== '' && filter_var($saves, FILTER_VALIDATE_INT, $count_rule) === false) {
        $message = 'Išsaugojimų skaičius turi būti neneigiamas sveikasis skaičius.';

    } elseif ($comment_tone !== '' && !isset($tone_options[$comment_tone])) {
        $message = 'Pasirinkite komentarų toną iš sąrašo.';

    } elseif ($has_metrics && !$has_post) {
        $message = 'Norėdami įvesti įrašo rodiklius, nurodykite įrašo nuorodą.';

    } elseif ($has_post && ($views === '' || $comments === '' || $likes === '')) {
        // Peržiūros, komentarai ir patiktukai privalomi: iš jų skaičiuojamas įsitraukimas
        $message = 'Įveskite įrašo peržiūrų, komentarų ir patiktukų skaičių.';

    } elseif ($name_taken) {
        $message = 'Tokia tendencija jau buvo sukurta. Ją galite pasirinkti skiltyje „Visos tendencijos“.';

    } else {
        // Trumpą nuorodą (vm.tiktok.com/...) pakeičiame pilna, kad matytųsi kūrėjas
        if ($url !== '') {
            $url = resolve_tiktok_url($url);
        }

        $pdo->beginTransaction();

        try {
            if ($is_pending) {
                // 1. Tendencija: esama arba nauja
                if ($pending['trend_id']) {
                    $trend_id = $pending['trend_id'];
                } else {
                    $query = $pdo->prepare('INSERT INTO trends (name, created_by) VALUES (?, ?)');
                    $query->execute([$pending['name'], $_SESSION['user_id']]);
                    $trend_id = $pdo->lastInsertId();

                    // Naujos tendencijos tipai ir sritys iš 1 žingsnio
                    save_trend_tags($pdo, $trend_id, $pending['types'] ?? [], $pending['areas'] ?? []);
                }

                // 2. Tendencijos rodikliai iš 1 žingsnio
                $query = $pdo->prepare(
                    'INSERT INTO trend_observations
                        (trend_id, user_id, observed_on, popularity, saturation, google_trend)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $query->execute([
                    $trend_id,
                    $_SESSION['user_id'],
                    $pending['observed_on'],
                    $pending['popularity'] === '' ? null : (int)$pending['popularity'],
                    $pending['saturation'] === '' ? null : (int)$pending['saturation'],
                    $pending['google_trend'] === '' ? null : $pending['google_trend'],
                ]);

                // 3. Įrašas: esamas, naujas arba jokio
                $post_id = null;

                if ($existing_post) {
                    $post_id = $existing_post['id'];

                } elseif ($url !== '') {
                    // Jei tokia nuoroda šiai tendencijai jau yra, naudojame ją
                    $query = $pdo->prepare('SELECT id FROM tracked_posts WHERE trend_id = ? AND url = ?');
                    $query->execute([$trend_id, $url]);
                    $found = $query->fetch();

                    if ($found) {
                        $post_id = $found['id'];
                    } else {
                        $query = $pdo->prepare(
                            'INSERT INTO tracked_posts (trend_id, user_id, url) VALUES (?, ?, ?)'
                        );
                        $query->execute([$trend_id, $_SESSION['user_id'], $url]);
                        $post_id = $pdo->lastInsertId();
                    }
                }
            } elseif ($is_new_post) {
                // Naujas įrašas esamai tendencijai (tendencijos rodikliai neįvedami)
                $trend_id = $new_trend['id'];

                $query = $pdo->prepare('SELECT id FROM tracked_posts WHERE trend_id = ? AND url = ?');
                $query->execute([$trend_id, $url]);
                $found = $query->fetch();

                if ($found) {
                    $post_id = $found['id'];
                } else {
                    $query = $pdo->prepare('INSERT INTO tracked_posts (trend_id, user_id, url) VALUES (?, ?, ?)');
                    $query->execute([$trend_id, $_SESSION['user_id'], $url]);
                    $post_id = $pdo->lastInsertId();
                }
            } else {
                $trend_id = $post['trend_id'];
                $post_id = $post['id'];
            }

            // 4. Įrašo rodikliai (tik jei yra įrašas)
            if ($post_id) {
                $query = $pdo->prepare(
                    'INSERT INTO post_observations
                        (post_id, user_id, observed_on, views, likes, comments, shares, saves, comment_tone)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $query->execute([
                    $post_id,
                    $_SESSION['user_id'],
                    $observed_on,
                    $views === '' ? null : (int)$views,
                    $likes === '' ? null : (int)$likes,
                    $comments === '' ? null : (int)$comments,
                    $shares === '' ? null : (int)$shares,
                    $saves === '' ? null : (int)$saves,
                    $comment_tone === '' ? null : $comment_tone,
                ]);
            }

            // 5. Vartotojas stebi tendenciją
            $query = $pdo->prepare(
                'INSERT IGNORE INTO user_trends (user_id, trend_id) VALUES (?, ?)'
            );
            $query->execute([$_SESSION['user_id'], $trend_id]);

            $pdo->commit();

            // Jei duomenys pridėti per „Įvertinti iš naujo“ – iškart vertinama stadija.
            // Žymė sesijoje (ne adrese), kad vertinimo nebūtų galima paleisti vien nuoroda
            if ($is_pending && !empty($pending['then_evaluate'])) {
                unset($_SESSION['pending']);
                $_SESSION['evaluate_after_add'] = $trend_id;
                header('Location: evaluate.php?id=' . $trend_id);
                exit;
            }

            unset($_SESSION['pending']);

            // 2 žingsnis grįžta į tendenciją, vėlesnių dienų duomenys į įrašo puslapį
            if ($is_pending || $is_new_post) {
                header('Location: trend.php?id=' . $trend_id);
            } else {
                header('Location: post.php?id=' . $post_id);
            }
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();

            if (($e->errorInfo[1] ?? null) == 1062) {
                $message = 'Šio įrašo šios dienos duomenis jau įvedėte.';
            } else {
                $message = 'Duomenų išsaugoti nepavyko.';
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
    <title>Įrašo rodikliai</title>
</head>
<body>
    <?php require 'nav.php'; ?>

    <div class="form-card">
        <?php if ($is_pending): ?>
            <div class="progress">
                <span class="dot done"></span>
                <span class="dot active"></span>
            </div>
            <p class="step-label">2 žingsnis iš 2</p>
        <?php endif; ?>

        <h1><?php echo $is_new_post ? 'Naujas stebimas įrašas' : 'Įrašo rodikliai'; ?></h1>
        <p class="subtitle">
            „<?php echo e($trend_name); ?>“
            <?php if ($post): ?>
                ·
                <a href="<?php echo e($post['url']); ?>" target="_blank" rel="noopener noreferrer">
                    <?php echo e(post_label($post['url'], $post['label'])); ?> ↗
                </a>
            <?php endif; ?>
        </p>

        <form action="add_post.php" method="post">
            <?php echo csrf_field(); ?>

            <?php if ($is_pending): ?>
                <input type="hidden" name="pending" value="1">
                <p class="hint">Fiksavimo data: <strong><?php echo e($observed_on); ?></strong> (iš 1 žingsnio)</p>

                <?php if (count($posts) > 0): ?>
                    <label for="post_choice">TikTok įrašas</label>
                    <select id="post_choice" name="post_choice" onchange="toggleUrl()">
                        <option value="new">+ Naujas įrašas</option>
                        <?php foreach ($posts as $i => $item): ?>
                            <option value="<?php echo $item['id']; ?>" data-url="<?php echo e($item['url']); ?>"
                                <?php if ($post_choice == $item['id']) echo 'selected'; ?>>
                                <?php echo ($i + 1) . '. ' . e(post_label($item['url'], $item['label'])); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Pasirinkus esamą įrašą – nuoroda jį atidaryti TikTok -->
                    <p class="post-open" id="post-open" hidden>
                        <a href="#" id="post-open-link" target="_blank" rel="noopener noreferrer">Atidaryti įrašą TikTok ↗</a>
                    </p>
                <?php else: ?>
                    <input type="hidden" name="post_choice" value="new">
                <?php endif; ?>

                <div id="url-field">
                    <div class="label-row">
                        <label for="url">TikTok įrašo nuoroda</label>
                        <a href="<?php echo e(tiktok_search_url($trend_name)); ?>"
                           target="_blank" rel="noopener noreferrer" class="label-link">Ieškoti TikTok ↗</a>
                    </div>
                    <input type="url" id="url" name="url" maxlength="500" autocomplete="off"
                           placeholder="https://www.tiktok.com/@.../video/..."
                           value="<?php echo e($url); ?>">
                </div>
            <?php elseif ($is_new_post): ?>
                <input type="hidden" name="trend_id" value="<?php echo $new_trend['id']; ?>">

                <div class="label-row">
                    <label for="url">TikTok įrašo nuoroda *</label>
                    <a href="<?php echo e(tiktok_search_url($trend_name)); ?>"
                       target="_blank" rel="noopener noreferrer" class="label-link">Ieškoti TikTok ↗</a>
                </div>
                <input type="url" id="url" name="url" maxlength="500" autocomplete="off" required
                       placeholder="https://www.tiktok.com/@.../video/..."
                       value="<?php echo e($url); ?>">

                <label for="observed_on">Fiksavimo data *</label>
                <input type="date" id="observed_on" name="observed_on"
                       max="<?php echo date('Y-m-d'); ?>"
                       value="<?php echo e($observed_on); ?>" required>
            <?php else: ?>
                <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">

                <label for="observed_on">Fiksavimo data *</label>
                <input type="date" id="observed_on" name="observed_on"
                       max="<?php echo date('Y-m-d'); ?>"
                       value="<?php echo e($observed_on); ?>" required>
            <?php endif; ?>

            <!-- Tvarka kaip TikTok: peržiūros ir komentarai, patiktukai ir išsaugojimai -->
            <div class="field-row">
                <div>
                    <label for="views">Peržiūros *</label>
                    <input type="text" inputmode="numeric" class="num" id="views" name="views"
                           autocomplete="off" value="<?php echo e($views); ?>"
                           <?php if (!$is_pending) echo 'required'; ?>>
                </div>
                <div>
                    <label for="comments">Komentarai *</label>
                    <input type="text" inputmode="numeric" class="num" id="comments" name="comments"
                           autocomplete="off" value="<?php echo e($comments); ?>"
                           <?php if (!$is_pending) echo 'required'; ?>>
                </div>
            </div>

            <div class="field-row">
                <div>
                    <label for="likes">Patiktukai *</label>
                    <input type="text" inputmode="numeric" class="num" id="likes" name="likes"
                           autocomplete="off" value="<?php echo e($likes); ?>"
                           <?php if (!$is_pending) echo 'required'; ?>>
                </div>
                <div>
                    <label for="saves">Išsaugojimai</label>
                    <input type="text" inputmode="numeric" class="num" id="saves" name="saves"
                           autocomplete="off" value="<?php echo e($saves); ?>">
                </div>
            </div>

            <div class="field-row">
                <div>
                    <label for="shares">Pasidalijimai</label>
                    <input type="text" inputmode="numeric" class="num" id="shares" name="shares"
                           autocomplete="off" value="<?php echo e($shares); ?>">
                </div>
                <div>
                    <label for="comment_tone">Komentarų tonas</label>
                    <select id="comment_tone" name="comment_tone">
                        <option value="">Duomenų nėra</option>
                        <?php foreach ($tone_options as $value => $label): ?>
                            <option value="<?php echo $value; ?>"
                                <?php if ($comment_tone === $value) echo 'selected'; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <p class="hint">
                Skaičius įveskite pilnus, pvz., 1 200 000, o ne 1.2M. Tuščias laukas reiškia, kad duomenų nėra.
                <?php if ($is_pending): ?>
                    Jei įrašo neturite, palikite nuorodą ir rodiklius tuščius: bus išsaugoti tik 1 žingsnio duomenys.
                    Nurodžius įrašą, žvaigždute pažymėti laukai privalomi.
                <?php endif; ?>
            </p>

            <?php if ($message !== ''): ?>
                <p class="message"><?php echo e($message); ?></p>
            <?php endif; ?>

            <div class="form-actions">
                <button type="submit" class="btn-49 btn-49-colors">Išsaugoti</button>
            </div>
        </form>
    </div>

    <script>
    // Nuorodos laukas rodomas tik pasirinkus „Naujas įrašas“
    function toggleUrl() {
        let field = document.getElementById('url-field');
        if (!field) {
            return;
        }

        let select = document.getElementById('post_choice');
        let isNew = !select || select.value === 'new';

        field.style.display = isNew ? 'block' : 'none';

        // Esamo įrašo nuoroda (paimama iš pasirinkto sąrašo punkto)
        let open = document.getElementById('post-open');
        if (open && select) {
            open.hidden = isNew;
            if (!isNew) {
                document.getElementById('post-open-link').href = select.selectedOptions[0].dataset.url;
            }
        }
    }

    // 2 žingsnyje įrašas neprivalomas: peržiūros, komentarai ir patiktukai
    // tampa privalomi tik tada, kai nurodomas įrašas (nauja nuoroda arba esamas įrašas)
    function toggleRequired() {
        let urlInput = document.getElementById('url');
        let select = document.getElementById('post_choice');
        if (!urlInput || !document.getElementById('url-field')) {
            return;
        }

        let hasPost = (select && select.value !== 'new') || urlInput.value.trim() !== '';

        ['views', 'comments', 'likes'].forEach(function (id) {
            document.getElementById(id).required = hasPost;
        });
    }

    if (document.getElementById('url-field')) {
        document.getElementById('url').addEventListener('input', toggleRequired);
        let select = document.getElementById('post_choice');
        if (select) {
            select.addEventListener('change', toggleRequired);
        }
    }

    toggleUrl();
    toggleRequired();
    </script>
    <script src="number_format.js"></script>
    <script src="unsaved.js"></script>
    <?php require 'footer.php'; ?>
</body>
</html>