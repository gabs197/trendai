<?php
require 'auth.php';
require_login();
require 'db.php';
require 'helpers.php';
require 'stage_rules.php';
require 'suitability_rules.php';

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

$uid = $_SESSION['user_id'];

$id = filter_var($_GET['id'] ?? $_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    http_response_code(404);
    exit('Tendencija nerasta.');
}

$query = $pdo->prepare('SELECT id, name FROM trends WHERE id = ?');
$query->execute([$id]);
$trend = $query->fetch();
if (!$trend) {
    http_response_code(404);
    exit('Tendencija nerasta.');
}

// Naudotojo PŽ profilis (adminas profilio neturi)
$query = $pdo->prepare(
    'SELECT brand_name, category, audience, brand_values, tone FROM brand_profiles WHERE user_id = ?'
);
$query->execute([$uid]);
$brand = $query->fetch();

$brand_labels = [
    'brand_name'   => 'PŽ pavadinimas',
    'category'     => 'Kategorija',
    'audience'     => 'Auditorija',
    'brand_values' => 'Vertybės',
    'tone'         => 'Komunikacijos tonas',
];
$brand_empty = [];
foreach ($brand_labels as $field => $label) {
    if (!$brand || trim((string)$brand[$field]) === '') {
        $brand_empty[] = $label;
    }
}

// Naujausias I lygio vertinimas (stadija)
$query = $pdo->prepare(
    'SELECT evaluated_on, stage_key, period_start, period_end
     FROM stage_evaluations WHERE trend_id = ? ORDER BY evaluated_on DESC LIMIT 1'
);
$query->execute([$id]);
$stage = $query->fetch();

// Sentimento pasiūlymas iš komentarų tono tame pačiame laikotarpyje
$suggestion = $stage ? suggest_sentiment($pdo, $id, $stage['period_start'], $stage['period_end']) : null;

// Naujausias šio naudotojo II lygio vertinimas
$query = $pdo->prepare(
    'SELECT * FROM suitability_evaluations
     WHERE trend_id = ? AND user_id = ? ORDER BY created_at DESC, id DESC LIMIT 1'
);
$query->execute([$id, $uid]);
$last = $query->fetch();

// Pradinės formos reikšmės: paskutinis vertinimas, o sentimentui – sistemos pasiūlymas
$levels = [];
foreach (array_keys($CRITERIA) as $key) {
    $levels[$key] = $last[$key] ?? '';
}
if ($levels['sentiment'] === '' && $suggestion) {
    $levels['sentiment'] = $suggestion['level'];
}

$message = '';
$can_evaluate = $stage && !is_admin();

// Įrašo naują II lygio vertinimą su dabartine stadija
function save_suitability($pdo, $id, $uid, $stage, $levels) {
    $rec = recommend($stage['stage_key'], $levels);

    $query = $pdo->prepare(
        'INSERT INTO suitability_evaluations
            (trend_id, user_id, stage_key, stage_evaluated_on, brand_fit, audience_fit, values_fit,
             tone_fit, authenticity, sentiment, risk, fit_level, recommendation)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $query->execute([
        $id, $uid, $stage['stage_key'], $stage['evaluated_on'],
        $levels['brand_fit'], $levels['audience_fit'], $levels['values_fit'], $levels['tone_fit'],
        $levels['authenticity'], $levels['sentiment'], $levels['risk'],
        $rec['fit'], $rec['key'],
    ]);
}

// „Perskaičiuoti pagal ankstesnius pasirinkimus“: kriterijų lygiai iš paskutinio vertinimo,
// stadija – naujausia
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can_evaluate && $last && ($_POST['action'] ?? '') === 'recalc') {
    check_csrf();

    $old_levels = [];
    foreach (array_keys($CRITERIA) as $key) {
        $old_levels[$key] = $last[$key];
    }
    save_suitability($pdo, $id, $uid, $stage, $old_levels);

    $_SESSION['flash'] = 'Rekomendacija perskaičiuota pagal ankstesnius pasirinkimus.';
    header('Location: suitability.php?id=' . $id . '#result');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can_evaluate) {
    check_csrf();

    foreach (array_keys($CRITERIA) as $key) {
        $value = $_POST[$key] ?? '';
        $levels[$key] = in_array($value, ['low', 'medium', 'high'], true) ? $value : '';
    }

    $missing = array_filter($levels, fn($v) => $v === '');
    if (count($missing) > 0) {
        $message = 'Įvertinkite visus kriterijus.';
    } else {
        save_suitability($pdo, $id, $uid, $stage, $levels);

        // Po išsaugojimo grįžtame į tą patį puslapį (rezultatas rodomas viršuje)
        header('Location: suitability.php?id=' . $id . '#result');
        exit;
    }
}

// Rezultatas rodomas pagal paskutinį išsaugotą vertinimą
$result = $last ? recommend($last['stage_key'], $last) : null;

// Ar pasikeitė pati stadija (tik tada rekomendacija gali būti kita)
$stage_changed = $last && $stage && $last['stage_key'] !== $stage['stage_key'];
// Ar stadija buvo įvertinta iš naujo: kitą dieną ARBA tą pačią dieną, bet su kita stadija
$stage_reevaluated = $last && $stage
    && ($last['stage_evaluated_on'] !== $stage['evaluated_on'] || $stage_changed);

$stage_name = fn($key) => $STAGES[$key]['name'] ?? $key;
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <title>Tinkamumas PŽ – <?php echo e($trend['name']); ?></title>
</head>
<body>
    <?php
    $back_url = 'trend.php?id=' . $trend['id'];
    require 'nav.php';
    ?>

    <h1><?php echo e($trend['name']); ?></h1>
    <p class="level-title">
        <span class="level-badge level-badge-2">II lygis</span>
        Tinkamumas PŽ komunikacijai
    </p>

    <?php if (is_admin()): ?>
        <div class="form-card result-card">
            <p>Administratorius PŽ profilio neturi, todėl tinkamumo vertinti negali.</p>
        </div>

    <?php elseif (!$stage): ?>
        <!-- Be I lygio stadijos rekomendacijos nebus -->
        <div class="form-card result-card">
            <h2>Pirmiausia įvertinkite stadiją</h2>
            <p class="missing-text">Rekomendacijai reikia I lygio vertinimo.</p>
            <div class="eval-actions">
                <a href="evaluate.php?id=<?php echo $trend['id']; ?>"
                   class="btn-49 btn-49-colors link-btn">Įvertinti stadiją</a>
            </div>
        </div>

    <?php else: ?>

        <?php if ($result): ?>
            <!-- Rezultatas: rekomendacija -->
            <div class="form-card result-card" id="result">
                <p class="step-label">Rekomendacija</p>
                <p class="stage-name rec-<?php echo e($result['key']); ?>">
                    <?php echo e($RECOMMENDATIONS[$result['key']]); ?>
                </p>

                <?php if ($result['note']): ?>
                    <p><strong><?php echo e($result['note']); ?></strong></p>
                <?php endif; ?>

                <?php if (count($result['reasons']) > 0): ?>
                    <?php foreach ($result['reasons'] as $line): ?>
                        <p class="missing-text">⛔ <?php echo e($line); ?></p>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>
                        Stadija: <strong><?php echo e($stage_name($last['stage_key'])); ?></strong> ·
                        PŽ tinkamumas: <strong><?php echo e(mb_strtolower($LEVEL_WORDS[$result['fit']], 'UTF-8')); ?></strong>
                    </p>
                <?php endif; ?>

                <?php foreach ($result['warnings'] as $line): ?>
                    <p class="missing-text">⚠ <?php echo e($line); ?></p>
                <?php endforeach; ?>

                <p class="hint">
                    Įvertinta <?php echo e(substr($last['created_at'], 0, 10)); ?>.
                    Rekomendacija padeda priimti sprendimą, bet galutinį sprendimą priimate jūs.
                </p>

                <?php if ($stage_changed): ?>
                    <div class="warning-banner">⚠ Stadija pasikeitė
    (dabar: <?php echo e($stage_name($stage['stage_key'])); ?>) – rekomendacija gali būti kita.</div>
                <?php endif; ?>

                <div class="choice-actions" id="update-actions">
                    <?php if ($stage_reevaluated): ?>
                        <!-- Tie patys kriterijų lygiai, nauja stadija -->
                        <form action="suitability.php" method="post">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo $trend['id']; ?>">
                            <input type="hidden" name="action" value="recalc">
                            <button type="submit" class="btn-49 btn-49-colors">Perskaičiuoti pagal ankstesnius pasirinkimus</button>
                        </form>
                    <?php endif; ?>

                    <button type="button" class="btn-49 btn-49-colors" id="show-form"
                            onclick="document.getElementById('suitability-form').hidden = false;
                                     document.getElementById('update-actions').hidden = true;
                                     document.getElementById('suitability-form').scrollIntoView({behavior: 'smooth'});">
                        ↻ <?php echo $stage_reevaluated ? 'Vertinti iš naujo' : 'Atnaujinti vertinimą'; ?>
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Vertinimo forma (jei vertinimas jau yra – paslėpta, kol paspaudžiamas „Atnaujinti vertinimą“) -->
        <div class="form-card suitability-card" id="suitability-form" <?php if ($last && $message === '') echo 'hidden'; ?>>
            <h2><?php echo $last ? 'Atnaujinkite vertinimą' : 'Įvertinkite tinkamumą'; ?></h2>

            <!-- I lygio stadija, pagal kurią bus pateikta rekomendacija -->
            <div class="stage-box">
                <span class="level-badge">I lygis</span>
                <span>Stadija:</span>
                <span class="stage-box-name"><?php echo e($stage_name($stage['stage_key'])); ?></span>
                <p class="hint">Įvertinta <?php echo e($stage['evaluated_on']); ?></p>
            </div>

            <!-- PŽ profilis, su kuriuo lyginama (paspaudus išsiskleidžia) -->
            <details class="brand-box">
                <summary>Jūsų PŽ profilis<?php if ($brand && trim((string)$brand['brand_name']) !== '') echo ': ' . e($brand['brand_name']); ?></summary>
                <?php if (!$brand): ?>
                    <p>PŽ profilis neužpildytas.</p>
                <?php else: ?>
                    <?php foreach ($brand_labels as $field => $label): ?>
                        <?php if (trim((string)$brand[$field]) !== ''): ?>
                            <p><strong><?php echo e($label); ?>:</strong> <?php echo e($brand[$field]); ?></p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>

            </details>

            <!-- Įspėjimas matomas ir suskleidus profilį -->
            <?php if (count($brand_empty) > 0): ?>
                <p class="brand-warning">
                    ⚠ PŽ profilyje neužpildyta: <?php echo e(implode(', ', $brand_empty)); ?>.
                    Vertinimas gali būti netikslus. <a href="profile.php">Papildyti profilį</a>
                </p>
            <?php endif; ?>

            <form action="suitability.php" method="post">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo $trend['id']; ?>">

                <!-- Žingsnių taškeliai: kiekvienas kriterijus – atskiras žingsnis.
                     Paspaudus taškelį galima grįžti ir pakeisti atsakymą -->
                <div class="progress wizard-only" id="wizard-dots">
                    <?php $step = 0; foreach ($CRITERIA as $key => $criterion): ?>
                        <button type="button" class="dot" data-step="<?php echo $step++; ?>"
                                title="<?php echo e($criterion[0]); ?>"></button>
                    <?php endforeach; ?>
                </div>
                <p class="step-label wizard-only" id="wizard-label"></p>

                <?php foreach ($CRITERIA as $key => $criterion): ?>
                    <fieldset class="criterion">
                        <legend>
                            <?php echo e($criterion[0]); ?> *
                            <?php if ($key === 'risk'): ?>
                                <span class="legend-hint">(aukšta – blogai)</span>
                            <?php endif; ?>
                        </legend>

                        <?php if ($key === 'sentiment'): ?>
                            <p class="hint">
                                <?php if ($suggestion): ?>
                                    Sistemos pasiūlymas pagal <?php echo $suggestion['count']; ?> komentarų tono įvertinimus:
                                    <strong><?php echo e(mb_strtolower($LEVEL_WORDS[$suggestion['level']], 'UTF-8')); ?></strong>.
                                    Jei reikia, pakeiskite.
                                <?php else: ?>
                                    Komentarų tono duomenų nėra, pasirinkite patys.
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>

                        <div class="level-options">
                            <?php foreach (['low', 'medium', 'high'] as $level): ?>
                                <label class="level-option">
                                    <input type="radio" name="<?php echo $key; ?>" value="<?php echo $level; ?>"
                                        <?php if ($levels[$key] === $level) echo 'checked'; ?> required>
                                    <span>
                                        <strong><?php echo e($key === 'risk' ? $RISK_WORDS[$level] : $LEVEL_WORDS[$level]); ?></strong>
                                        <?php echo e($criterion[1][$level]); ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>

                <?php if ($message !== ''): ?>
                    <p class="message"><?php echo e($message); ?></p>
                <?php endif; ?>

                <div class="wizard-buttons">
                    <button type="button" class="btn-49 btn-49-colors wizard-only" id="wizard-back">← Atgal</button>
                    <button type="button" class="btn-49 btn-49-colors wizard-only" id="wizard-next">Toliau →</button>
                    <button type="submit" class="btn-49 btn-49-colors" id="wizard-submit">Gauti rekomendaciją</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <script>
    // Kriterijai rodomi po vieną (kaip duomenų įvedimo žingsniai).
    // Be JavaScript forma veikia kaip anksčiau – visi kriterijai matomi iš karto.
    let form = document.querySelector('.suitability-card form');

    if (form) {
        let steps = Array.from(form.querySelectorAll('.criterion'));
        let dots = Array.from(document.querySelectorAll('#wizard-dots .dot'));
        let label = document.getElementById('wizard-label');
        let back = document.getElementById('wizard-back');
        let next = document.getElementById('wizard-next');
        let submit = document.getElementById('wizard-submit');
        let current = 0;

        form.classList.add('wizard');

        // Paslėptų laukų naršyklė patikrinti negali, todėl tikriname patys
        form.querySelectorAll('input[required]').forEach(input => input.required = false);

        function answered(i) {
            return steps[i].querySelector('input:checked') !== null;
        }

        // Pirmas neatsakytas kriterijus (arba -1, jei atsakyti visi)
        function firstMissing() {
            return steps.findIndex((step, i) => !answered(i));
        }

        function show(i) {
            current = i;
            steps.forEach((step, n) => step.hidden = n !== i);

            dots.forEach((dot, n) => {
                dot.classList.toggle('active', n === i);
                dot.classList.toggle('done', n !== i && answered(n));
            });

            label.textContent = (i + 1) + ' kriterijus iš ' + steps.length;
            // Pirmame žingsnyje „Atgal“ nematomas, bet vieta lieka – „Toliau“ visada dešinėje
            back.style.visibility = i === 0 ? 'hidden' : 'visible';

            let last = i === steps.length - 1;
            next.hidden = last;
            submit.hidden = !last;
        }

        back.addEventListener('click', () => show(current - 1));

        next.addEventListener('click', () => {
            if (!answered(current)) {
                alert('Pasirinkite lygį.');
                return;
            }
            show(current + 1);
        });

        // Paspaudus taškelį – pereinama į tą kriterijų
        dots.forEach((dot, n) => dot.addEventListener('click', () => show(n)));

        // Pasirinkus lygį – automatiškai į kitą kriterijų
        steps.forEach((step, n) => {
            step.querySelectorAll('input').forEach(input => {
                input.addEventListener('change', () => {
                    dots[n].classList.add('done');
                    if (n < steps.length - 1) {
                        setTimeout(() => show(n + 1), 250);
                    }
                });
            });
        });

        form.addEventListener('submit', event => {
            let missing = firstMissing();
            if (missing !== -1) {
                event.preventDefault();
                show(missing);
                alert('Įvertinkite visus kriterijus.');
            }
        });

        show(0);
    }
    </script>
    <?php require 'footer.php'; ?>
</body>
</html>