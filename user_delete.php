<?php
// Naudotojo paskyros ištrynimas. Naudojama profile.php (naudotojas trina save)
// ir admin_users.php (administratorius trina kitą naudotoją).
//
// $with_data = false (B variantas): asmeniniai duomenys ištrinami, o bendri
//   (tendencijos, rodikliai, įrašai, stadijų vertinimai) lieka be autoriaus (user_id = NULL).
// $with_data = true (šlamšto atveju, tik administratoriui): ištrinama ir viskas,
//   ką naudotojas įvedė, kartu su jo sukurtomis tendencijomis.
//
// Grąžina true, jei pavyko.
function delete_user($pdo, $uid, $with_data = false) {
    $pdo->beginTransaction();

    try {
        if ($with_data) {
            // 1. Naudotojo sukurtos tendencijos su visais jų duomenimis
            $query = $pdo->prepare('SELECT id FROM trends WHERE created_by = ?');
            $query->execute([$uid]);
            $trend_ids = $query->fetchAll(PDO::FETCH_COLUMN);

            foreach ($trend_ids as $tid) {
                $query = $pdo->prepare(
                    'DELETE FROM post_observations
                     WHERE post_id IN (SELECT id FROM tracked_posts WHERE trend_id = ?)'
                );
                $query->execute([$tid]);

                foreach (['tracked_posts', 'trend_observations', 'stage_evaluations',
                          'suitability_evaluations', 'user_trends',
                          'trend_type_links', 'trend_area_links'] as $table) {
                    $query = $pdo->prepare("DELETE FROM $table WHERE trend_id = ?");
                    $query->execute([$tid]);
                }

                $query = $pdo->prepare('DELETE FROM trends WHERE id = ?');
                $query->execute([$tid]);
            }

            // 2. Naudotojo pridėti įrašai kitose tendencijose (su visais jų rodikliais)
            $query = $pdo->prepare(
                'DELETE FROM post_observations
                 WHERE post_id IN (SELECT id FROM tracked_posts WHERE user_id = ?)'
            );
            $query->execute([$uid]);

            // 3. Kiti naudotojo įvesti duomenys
            foreach (['tracked_posts', 'post_observations', 'trend_observations', 'stage_evaluations'] as $table) {
                $query = $pdo->prepare("DELETE FROM $table WHERE user_id = ?");
                $query->execute([$uid]);
            }

        } else {
            // Bendri duomenys lieka, bet be autoriaus
            $query = $pdo->prepare('UPDATE trends SET created_by = NULL WHERE created_by = ?');
            $query->execute([$uid]);

            foreach (['trend_observations', 'tracked_posts', 'post_observations', 'stage_evaluations'] as $table) {
                $query = $pdo->prepare("UPDATE $table SET user_id = NULL WHERE user_id = ?");
                $query->execute([$uid]);
            }
        }

        // Asmeniniai duomenys ištrinami visada
        foreach (['suitability_evaluations', 'brand_profiles', 'user_trends'] as $table) {
            $query = $pdo->prepare("DELETE FROM $table WHERE user_id = ?");
            $query->execute([$uid]);
        }

        // Pati paskyra
        $query = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $query->execute([$uid]);

        $pdo->commit();
        return true;

    } catch (PDOException $e) {
        $pdo->rollBack();
        return false;
    }
}