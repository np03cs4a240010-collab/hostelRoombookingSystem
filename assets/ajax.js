const searchInput = document.getElementById("search");
const resultBox = document.getElementById("result");

let timer = null;

searchInput.addEventListener("keyup", function () {

    clearTimeout(timer);

    timer = setTimeout(() => {

        const type = searchInput.value;
        const minPrice = document.getElementById("min_price")?.value || '';
        const maxPrice = document.getElementById("max_price")?.value || '';
        const status = document.getElementById("status")?.value || '';

        const url = `search.php?type=${encodeURIComponent(type)}
                     &min_price=${minPrice}
                     &max_price=${maxPrice}
                     &status=${status}`;

        fetch(url)
            .then(response => response.text())
            .then(data => {
                resultBox.innerHTML = data;
            })
            .catch(() => {
                resultBox.innerHTML = "<p>Error loading results</p>";
            });

    }, 300); // wait 300ms after typing stops
});
