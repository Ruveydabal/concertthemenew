
// Wacht totdat de pagina geladen is.
document.addEventListener('DOMContentLoaded', function () {

    // Haalt de opgeslagen wishlist op.
    let wishlist = JSON.parse(
        localStorage.getItem('cwt_wishlist') || '[]'
    );

    const buttons = document.querySelectorAll('.cwt-add-button');
    const containers = document.querySelectorAll('.cwt-wishlist-grid');

    // Slaat de wishlist op in de browser.
    function saveWishlist() {
        localStorage.setItem(
            'cwt_wishlist',
            JSON.stringify(wishlist)
        );
    }

    // Toont de opgeslagen artiesten.
    function showWishlist() {

        containers.forEach(function (container) {

            // Maakt het overzicht eerst leeg.
            container.innerHTML = '';

            // Toont een melding als de wishlist leeg is.
            if (wishlist.length === 0) {
                container.textContent = 'Your wishlist is empty.';
                return;
            }

            // Maakt voor iedere artiest een kaartje.
            wishlist.forEach(function (artist) {

                const card = document.createElement('div');
                card.className = 'cwt-artist-card';

                const name = document.createElement('h2');
                name.textContent = artist.name;

                const country = document.createElement('p');
                country.textContent = 'Country: ' + artist.country;

                // Maakt een verwijderknop.
                const removeButton = document.createElement('button');
                removeButton.className = 'cwt-remove-button';
                removeButton.textContent = 'Remove';

                // Verwijdert de gekozen artiest.
                removeButton.addEventListener('click', function () {

                    wishlist = wishlist.filter(
                        item => item.id !== artist.id
                    );

                    saveWishlist();
                    showWishlist();
                    updateButtons();
                });

                // Plaatst alle onderdelen in het kaartje.
                card.append(name, country, removeButton);
                container.appendChild(card);
            });
        });
    }

    // Controleert welke artiesten al opgeslagen zijn.
    function updateButtons() {

        buttons.forEach(function (button) {

            const exists = wishlist.some(
                item => item.id === button.dataset.id
            );

            button.disabled = exists;

            button.textContent = exists
                ? '✓ Added to Wishlist'
                : '♡ Add to Wishlist';
        });
    }

    // Voegt een artiest toe aan de wishlist.
    buttons.forEach(function (button) {

        button.addEventListener('click', function () {

            const artist = {
                id: button.dataset.id,
                name: button.dataset.name,
                country: button.dataset.country
            };

            // Voorkomt dubbele artiesten.
            if (wishlist.some(item => item.id === artist.id)) {
                return;
            }

            wishlist.push(artist);

            saveWishlist();
            showWishlist();
            updateButtons();
        });
    });

    // Toont de wishlist zodra de pagina opent.
    showWishlist();
    updateButtons();
});
