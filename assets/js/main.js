document.addEventListener('DOMContentLoaded', function () {
    const loginForm = document.getElementById('loginForm');

    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            let isValid = true;

            const loginInput = document.getElementById('login_input');
            const password = document.getElementById('password');

            if (loginInput.value.trim().length === 0) {
                alert('Email or username is required');
                isValid = false;
            }

            if (password.value.length === 0) {
                alert('Password is required');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    }

    const addPropertyForm = document.getElementById('addPropertyForm');

    if (addPropertyForm) {
        const fileInput = document.getElementById('property_images');

        if (fileInput) {
            fileInput.addEventListener('change', function () {
                const files = this.files;
                const maxSize = 5 * 1024 * 1024;
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                const maxFiles = 5;

                if (files.length > maxFiles) {
                    alert(`You can only upload up to ${maxFiles} images at once.`);
                    this.value = '';
                    return;
                }

                for (let i = 0; i < files.length; i++) {
                    const file = files[i];

                    if (!allowedTypes.includes(file.type)) {
                        alert(`File "${file.name}" is not a valid image type. Only JPG, PNG, and GIF are allowed.`);
                        this.value = '';
                        return;
                    }

                    if (file.size > maxSize) {
                        alert(`File "${file.name}" is too large. Maximum size is 5MB.`);
                        this.value = '';
                        return;
                    }
                }
            });
        }

        addPropertyForm.addEventListener('submit', function (e) {
            let isValid = true;

            const title = document.getElementById('title');
            const location = document.getElementById('location');
            const price = document.getElementById('price');
            const houseType = document.getElementById('house_type');

            if (title.value.trim().length === 0) {
                alert('Property title is required');
                isValid = false;
            }

            if (location.value.trim().length === 0) {
                alert('Location is required');
                isValid = false;
            }

            if (price.value <= 0) {
                alert('Price must be greater than 0');
                isValid = false;
            }

            if (houseType.value === '') {
                alert('Please select a house type');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    }

    // ========== AJAX SEARCH ==========
    const searchForm = document.getElementById('searchForm');
    const propertiesContainer = document.getElementById('propertiesContainer');
    const loadingIndicator = document.getElementById('loadingIndicator');

    if (!searchForm) return;

    const locationInput = document.getElementById('search_location');
    const houseTypeInput = document.getElementById('search_house_type');
    const minPriceInput = document.getElementById('search_min_price');
    const maxPriceInput = document.getElementById('search_max_price');
    const bedroomsInput = document.getElementById('search_bedrooms');

    let debounceTimer;
    function debounce(callback, delay) {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(callback, delay);
    }

    function performSearch() {
        if (loadingIndicator) loadingIndicator.classList.remove('hidden');

        const searchParams = new URLSearchParams({
            location: locationInput ? locationInput.value : '',
            house_type: houseTypeInput ? houseTypeInput.value : '',
            min_price: minPriceInput ? minPriceInput.value : '',
            max_price: maxPriceInput ? maxPriceInput.value : '',
            bedrooms: bedroomsInput ? bedroomsInput.value : ''
        });

        const searchUrl = (typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + 'search.php?' + searchParams.toString();

        fetch(searchUrl)
            .then(response => response.json())
            .then(data => {
                if (loadingIndicator) loadingIndicator.classList.add('hidden');
                propertiesContainer.innerHTML = '';

                if (data.success && data.properties && data.properties.length > 0) {
                    data.properties.forEach(property => {
                        propertiesContainer.innerHTML += createPropertyCard(property);
                    });
                } else {
                    propertiesContainer.innerHTML = '<p class="text-center" style="grid-column: 1/-1;">No properties found.</p>';
                }
            })
            .catch(error => {
                if (loadingIndicator) loadingIndicator.classList.add('hidden');
                propertiesContainer.innerHTML = '<p class="text-center" style="grid-column: 1/-1; color: red;">Error: ' + error.message + '</p>';
            });
    }

    function createPropertyCard(property) {
        const publicPath = (typeof BASE_PATH !== 'undefined' ? BASE_PATH : '../');
        const projectRoot = publicPath.replace('public/', '');
        const noImageUrl = projectRoot + 'assets/images/no-image.jpg';
        const imagePath = property.image ? projectRoot + property.image : noImageUrl;

        return `
            <div class="property-card">
                <div class="property-image-container">
                    <img src="${imagePath}" alt="${escapeHtml(property.title)}" class="property-image" onerror="this.src='${noImageUrl}'">
                    <span class="property-badge">${capitalizeFirst(property.house_type)}</span>
                </div>
                <div class="property-content">
                    <h3 class="property-title">${escapeHtml(property.title)}</h3>
                    <p class="property-location"><i class="fas fa-map-marker-alt"></i> ${escapeHtml(property.location)}</p>
                    <div class="property-price">${property.price_formatted}</div>
                    <div class="property-details">
                        <div class="detail-item"><i class="fas fa-bed"></i> ${property.bedrooms} Beds</div>
                        <div class="detail-item"><i class="fas fa-bath"></i> ${property.bathrooms} Baths</div>
                        <div class="detail-item"><i class="fas fa-ruler-combined"></i> ${formatNumber(property.area_sqft)} sqft</div>
                    </div>
                    <div class="property-actions">
                        <a href="property_details.php?id=${property.id}" class="btn btn-primary btn-block">
                            <i class="fas fa-eye"></i> View Details
                        </a>
                    </div>
                </div>
            </div>
        `;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function capitalizeFirst(str) {
        if (!str) return '';
        return str.charAt(0).toUpperCase() + str.slice(1);
    }

    function formatNumber(num) {
        if (!num) return '0';
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    }

    if (locationInput) locationInput.addEventListener('input', () => debounce(performSearch, 500));
    if (houseTypeInput) houseTypeInput.addEventListener('change', performSearch);
    if (minPriceInput) minPriceInput.addEventListener('input', () => debounce(performSearch, 500));
    if (maxPriceInput) maxPriceInput.addEventListener('input', () => debounce(performSearch, 500));
    if (bedroomsInput) bedroomsInput.addEventListener('change', performSearch);
});
