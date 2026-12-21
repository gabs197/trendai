// Įspėja, jei vartotojas bando išeiti iš formos neišsaugojęs įvestų duomenų

let formChanged = false;
let form = document.querySelector('.form-card form');

if (form) {
    // Bet koks įvedimas ar pasirinkimas pažymi, kad forma pakeista
    form.addEventListener('input', function () {
        formChanged = true;
    });

    form.addEventListener('change', function () {
        formChanged = true;
    });

    // Išsaugant įspėjimo nereikia
    form.addEventListener('submit', function () {
        formChanged = false;
    });
}

// Grįžimo rodyklė: savas, lietuviškas klausimas
document.querySelectorAll('.back-btn').forEach(function (link) {
    link.addEventListener('click', function (event) {
        if (!formChanged) {
            return;
        }

        if (confirm('Įvesti duomenys nebus išsaugoti. Ar tikrai norite išeiti?')) {
            formChanged = false; // kad neiššoktų antras naršyklės langas
        } else {
            event.preventDefault(); // lieka puslapyje
        }
    });
});

// Kortelės uždarymas, puslapio atnaujinimas ar kita nuoroda:
// naršyklė parodo savo standartinį įspėjimą
window.addEventListener('beforeunload', function (event) {
    if (formChanged) {
        event.preventDefault();
        event.returnValue = '';
    }
});