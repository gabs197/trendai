<?php
// Informaciniai blokai apie sistemą.
// Naudojami dashboard.php ir index.php, kad tekstas būtų vienoje vietoje.
// Funkcijos tik išveda HTML – duomenų bazės nenaudoja.

// „Kaip veikia“ – 4 žingsniai
function info_steps() {
    $steps = [
        ['➕', 'Pridėkite tendenciją', 'Sukurkite naują TikTok tendenciją arba pradėkite sekti jau esančią sistemoje.'],
        ['📅', 'Įveskite duomenis', 'Kelias dienas įveskite TikTok Studio, Google Trends ir stebimų įrašų rodiklius.'],
        ['📈', 'I lygis – stadija', 'Sistema pagal rodiklių kaitą nustato labiausiai tikėtiną gyvavimo ciklo stadiją.'],
        ['🎯', 'II lygis – rekomendacija', 'Įvertinkite tendencijos atitikimą savo PŽ ir gaukite rekomendaciją.'],
    ];
    ?>
    <section class="info-section">
        <h2>Kaip veikia sistema?</h2>
        <div class="info-steps">
            <?php foreach ($steps as $i => $step): ?>
                <div class="info-step">
                    <span class="info-step-nr"><?php echo $i + 1; ?></span>
                    <span class="info-step-icon" aria-hidden="true"><?php echo $step[0]; ?></span>
                    <h3><?php echo $step[1]; ?></h3>
                    <p><?php echo $step[2]; ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
}

// Gyvavimo ciklo stadijų juosta
function info_stages() {
    $stages = [
        ['emergence', 'Atsiradimas', 'Tendencija tik pradeda rodytis, turinio dar nedaug.'],
        ['growth', 'Plitimas', 'Susidomėjimas sparčiai auga, vis daugiau žmonių kuria turinį.'],
        ['peak', 'Pikas', 'Tendencija populiariausia, turinio labai daug.'],
        ['decline', 'Nuosmukis', 'Susidomėjimas mažėja, naujo turinio kuriama mažiau.'],
        ['fade', 'Išnykimas / transformacija', 'Tendencija beveik nebenaudojama arba virsta kita forma.'],
    ];
    ?>
    <section class="info-section">
        <h2>Gyvavimo ciklo stadijos</h2>
        <div class="info-stages">
            <?php foreach ($stages as $stage): ?>
                <div class="info-stage info-stage-<?php echo $stage[0]; ?>">
                    <span class="info-stage-dot" aria-hidden="true"></span>
                    <h3><?php echo $stage[1]; ?></h3>
                    <p><?php echo $stage[2]; ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
}

// Rekomendacijų tipai (II lygio rezultatas)
function info_recommendations() {
    $recs = [
        ['use', 'Naudoti', 'Tendencija tinka PŽ ir yra tinkamoje stadijoje.'],
        ['use-fast', 'Naudoti greitai', 'Tendencija tinka, bet laiko liko nedaug.'],
        ['watch', 'Stebėti', 'Dar per anksti arba atitikimas PŽ tik vidutinis.'],
        ['avoid', 'Vengti', 'Tendencija netinka PŽ, yra rizikinga arba jau per vėlu.'],
    ];
    ?>
    <section class="info-section">
        <h2>Ką rekomenduoja sistema?</h2>
        <div class="info-recs">
            <?php foreach ($recs as $rec): ?>
                <div class="info-rec info-rec-<?php echo $rec[0]; ?>">
                    <h3><?php echo $rec[1]; ?></h3>
                    <p><?php echo $rec[2]; ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
}

// Nuorodos parsisiųsti TikTok Studio programėlę (iš jos imamas populiarumas ir prisotinimas)
function info_apps() {
    ?>
    <section class="info-section info-apps">
        <p>
            Populiarumo ir turinio prisotinimo rodikliams reikės
            <strong>TikTok Studio</strong> programėlės:
        </p>
        <div class="info-apps-links">
            <a href="https://apps.apple.com/us/app/tiktok-studio/id6478151677"
               target="_blank" rel="noopener">
                <img src="img/badge_appstore.png" alt="Parsisiųsti TikTok Studio iš App Store">
            </a>
            <a href="https://play.google.com/store/apps/details?id=com.ss.android.tt.creator"
               target="_blank" rel="noopener">
                <img src="img/badge_googleplay.png" alt="Parsisiųsti TikTok Studio iš Google Play">
            </a>
        </div>
    </section>
    <?php
}