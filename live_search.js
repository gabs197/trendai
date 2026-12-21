// Momentinė paieška ir filtrai („Visos tendencijos“, „Mano tendencijos“).
// Pakeitus filtrą ar rašant paieškos lauke, rezultatai atnaujinami be mygtuko
// „Ieškoti“ ir be viso puslapio perkrovimo.
// Jei JavaScript išjungtas, forma veikia kaip anksčiau, su mygtuku.

let searchForm = document.querySelector('.search-form');
let results = document.getElementById('results');

if (searchForm && results) {
    let submitButton = searchForm.querySelector('button[type="submit"]');
    let clearLink = searchForm.querySelector('.clear-filters');
    let textInput = searchForm.querySelector('input[name="q"]');
    let timer = null;

    // Mygtuko „Ieškoti“ nebereikia
    if (submitButton) {
        submitButton.hidden = true;
    }

    function updateResults() {
        let params = new URLSearchParams(new FormData(searchForm));
        let url = searchForm.getAttribute('action') + '?' + params.toString();

        // Paimame tą patį puslapį su naujais filtrais ir pakeičiame tik rezultatų dalį
        fetch(url)
            .then(function (response) { return response.text(); })
            .then(function (html) {
                let page = new DOMParser().parseFromString(html, 'text/html');
                let newResults = page.getElementById('results');

                if (newResults) {
                    results.innerHTML = newResults.innerHTML;
                }

                // Adresas atnaujinamas, kad atnaujinus puslapį filtrai išliktų
                history.replaceState(null, '', url);

                // „Išvalyti“ rodomas tik kai pasirinktas filtras ar įvesta paieška
                if (clearLink) {
                    let active = (textInput && textInput.value.trim() !== '')
                        || searchForm.querySelector('select[name="type"]').value !== '0'
                        || searchForm.querySelector('select[name="area"]').value !== '0';
                    clearLink.hidden = !active;
                }
            });
    }

    // Išskleidžiami sąrašai: iš karto
    searchForm.querySelectorAll('select').forEach(function (select) {
        select.addEventListener('change', updateResults);
    });

    // Paieškos laukas: palaukiame 300 ms po paskutinio paspaudimo, kad nesiųstume užklausos po kiekvienos raidės
    if (textInput) {
        textInput.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(updateResults, 300);
        });
    }

    // Enter paieškos lauke neperkrauna puslapio
    searchForm.addEventListener('submit', function (event) {
        event.preventDefault();
        updateResults();
    });
}