// Laukuose su klase „num“ skaičiai rašant automatiškai skaidomi tarpais:
// 104600 -> 104 600

function formatWithSpaces(digits) {
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
}

document.querySelectorAll('input.num').forEach(function (input) {
    // Suformatuojame jau esamą reikšmę (pvz., po klaidos pranešimo)
    input.value = formatWithSpaces(input.value.replace(/\D/g, ''));

    input.addEventListener('input', function () {
        // Kiek skaitmenų buvo prieš žymeklį, kad jis neperšoktų į pabaigą
        let digitsBeforeCursor = input.value
            .slice(0, input.selectionStart)
            .replace(/\D/g, '').length;

        // Paliekame tik skaitmenis ir sudedame tarpus
        let digits = input.value.replace(/\D/g, '');
        input.value = formatWithSpaces(digits);

        // Grąžiname žymeklį į tą pačią vietą tarp skaitmenų
        let position = 0;
        let counted = 0;

        while (position < input.value.length && counted < digitsBeforeCursor) {
            if (/\d/.test(input.value[position])) {
                counted++;
            }
            position++;
        }

        input.setSelectionRange(position, position);
    });
});