// Property Detail Page JavaScript - Bootstrap Version

document.addEventListener('DOMContentLoaded', function() {
    // Get property slug from URL
    const urlParams = new URLSearchParams(window.location.search);
    const slug = urlParams.get('slug') || urlParams.get('id');

    if (!slug) {
        showError('No property specified');
        return;
    }

    // Get property data
    const property = getPropertyBySlug(slug);

    if (!property) {
        showError('Property not found');
        return;
    }

    // Render property detail page
    renderPropertyDetail(property);
});

function renderPropertyDetail(property) {
    const container = document.getElementById('property-detail-container');

    // Hero Section
    const heroHTML = property.heroVideo ? renderHeroVideo(property) : renderHeroCarousel(property);

    // Property Overview
    const overviewHTML = renderPropertyOverview(property);

    // CTA Section
    const ctaHTML = renderCTASection(property);

    // Units Section
    const unitsHTML = renderUnitsSection(property);

    container.innerHTML = `
        ${heroHTML}
        ${overviewHTML}
        ${ctaHTML}
        ${unitsHTML}
    `;
}

function renderHeroVideo(property) {
    return `
        <section class="hero-section with-image position-relative">
            <video class="position-absolute top-0 start-0 w-100 h-100 object-fit-cover" autoplay muted loop playsinline poster="${property.image}">
                <source src="${property.heroVideo}" type="video/mp4">
            </video>
            <div class="hero-overlay"></div>
            <div class="container hero-content text-center py-5">
                <h1 class="display-4 fw-bold mb-2">${property.name}</h1>
                <p class="lead mb-4">${property.location.city}, ${property.location.state}</p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    ${property.bookingUrl ? `<a href="#" onclick="return trackConversion(conversionTags.bookNow, '${property.bookingUrl}')" class="btn btn-primary btn-lg">Book Now</a>` : ''}
                    <button class="btn btn-outline-light btn-lg" onclick="document.getElementById('units-section').scrollIntoView({behavior: 'smooth'})">View Units</button>
                </div>
            </div>
        </section>
    `;
}

function renderHeroCarousel(property) {
    const allImages = [property.image, ...property.units.flatMap(u => u.images || [])].filter((v, i, a) => a.indexOf(v) === i);

    const slidesHTML = allImages.map((img, index) => `
        <div class="carousel-item${index === 0 ? ' active' : ''}">
            <img src="${img}" class="d-block w-100" alt="${property.name}" loading="${index === 0 ? 'eager' : 'lazy'}" style="height: 500px; object-fit: cover;">
        </div>
    `).join('');

    return `
        <section class="hero-section with-image position-relative">
            <div id="propertyHeroCarousel" class="carousel slide hero-carousel" data-bs-ride="carousel" data-bs-interval="5000">
                <div class="carousel-inner">
                    ${slidesHTML}
                </div>
                ${allImages.length > 1 ? `
                    <button class="carousel-control-prev" type="button" data-bs-target="#propertyHeroCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Previous</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#propertyHeroCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Next</span>
                    </button>
                ` : ''}
            </div>
            <div class="hero-overlay"></div>
            <div class="container hero-content text-center py-5">
                <h1 class="display-4 fw-bold mb-2">${property.name}</h1>
                <p class="lead mb-4">${property.location.city}, ${property.location.state}</p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    ${property.bookingUrl ? `<a href="#" onclick="return trackConversion(conversionTags.bookNow, '${property.bookingUrl}')" class="btn btn-primary btn-lg">Book Now</a>` : ''}
                    <button class="btn btn-outline-light btn-lg" onclick="document.getElementById('units-section').scrollIntoView({behavior: 'smooth'})">View Units</button>
                </div>
            </div>
        </section>
    `;
}

function renderPropertyOverview(property) {
    const maxBeds = Math.max(...property.units.map(u => u.bedrooms));
    const maxBaths = Math.max(...property.units.map(u => u.bathrooms));
    const maxSleeps = Math.max(...property.units.map(u => u.sleeps || 0));

    const amenitiesHTML = property.amenities.slice(0, 8).map(amenity => `
        <span class="amenity-badge me-2 mb-2">${amenity}</span>
    `).join('');

    return `
        <section class="py-5">
            <div class="container">
                <div class="row">
                    <div class="col-lg-8">
                        <p class="lead">${property.fullDescription || property.description}</p>
                        ${property.propertyVideoTour ? `
                            <button class="video-tour-btn mt-3" onclick="openVideoTour('${property.propertyVideoTour}', '${property.name} - Property Tour')">
                                <span class="me-2">🎥</span> Watch Property Video Tour
                            </button>
                        ` : ''}
                    </div>
                    <div class="col-lg-4">
                        <div class="card p-4">
                            <h5 class="mb-3">Property Details</h5>
                            <div class="d-flex flex-column gap-2">
                                <div><span class="me-2">🛏️</span> Up to ${maxBeds} ${maxBeds === 1 ? 'Bedroom' : 'Bedrooms'}</div>
                                <div><span class="me-2">🚿</span> Up to ${maxBaths} ${maxBaths === 1 ? 'Bathroom' : 'Bathrooms'}</div>
                                ${maxSleeps ? `<div><span class="me-2">👥</span> Sleeps up to ${maxSleeps}</div>` : ''}
                                ${property.parking ? `<div><span class="me-2">🅿️</span> ${property.parking}</div>` : ''}
                                ${property.petPolicy ? `<div><span class="me-2">🐕</span> ${property.petPolicy}</div>` : ''}
                            </div>
                        </div>
                    </div>
                </div>

                ${property.amenities && property.amenities.length > 0 ? `
                    <div class="mt-4">
                        <h5 class="mb-3">Amenities</h5>
                        <div>${amenitiesHTML}</div>
                    </div>
                ` : ''}
            </div>
        </section>
    `;
}

function renderUnitsSection(property) {
    const unitsHTML = property.units.map((unit, index) => renderUnitCard(unit, index, property)).join('');

    return `
        <section id="units-section" class="py-5 bg-light">
            <div class="container">
                <h2 class="text-center mb-5">Choose Your Unit</h2>
                <div class="row g-4">
                    ${unitsHTML}
                </div>
            </div>
        </section>
    `;
}

function renderUnitCard(unit, index, property) {
    const images = unit.images || [property.image];
    const carouselId = `unitCarousel${index}`;

    const imagesHTML = images.length > 1 ? `
        <div id="${carouselId}" class="carousel slide" data-bs-ride="false">
            <div class="carousel-inner">
                ${images.map((img, i) => `
                    <div class="carousel-item${i === 0 ? ' active' : ''}">
                        <img src="${img}" class="d-block w-100" alt="${unit.name}" loading="lazy" style="height: 200px; object-fit: cover;">
                    </div>
                `).join('')}
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#${carouselId}" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#${carouselId}" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
            </button>
        </div>
    ` : `
        <img src="${images[0]}" class="card-img-top" alt="${unit.name}" loading="lazy" style="height: 200px; object-fit: cover;">
    `;

    return `
        <div class="col-md-6 col-lg-4">
            <div class="card unit-card h-100">
                ${imagesHTML}
                <div class="card-body">
                    <h5 class="card-title">${unit.name}</h5>
                    <div class="d-flex gap-3 mb-2 text-muted small">
                        <span><strong>${unit.bedrooms}</strong> bed</span>
                        <span><strong>${unit.bathrooms}</strong> bath</span>
                        ${unit.sleeps ? `<span>Sleeps <strong>${unit.sleeps}</strong></span>` : ''}
                    </div>
                    <div class="price mb-3">
                        <span class="fs-4 fw-bold">${formatCurrency(unit.rent)}</span>
                        <span class="text-muted">/month</span>
                    </div>
                    <p class="small text-muted mb-3">
                        <strong>Available:</strong> ${formatAvailabilityDate(unit.availableDate)}
                    </p>
                    ${unit.videoTour || property.propertyVideoTour ? `
                        <button class="video-tour-btn w-100 mb-2" onclick="openVideoTour('${unit.videoTour || property.propertyVideoTour}', '${unit.name} - Virtual Tour')">
                            <span class="me-2">🎥</span> Watch Video Tour
                        </button>
                    ` : ''}
                    ${unit.bookingUrl || property.bookingUrl ? `
                        <a href="#" onclick="return trackConversion(conversionTags.bookNow, '${unit.bookingUrl || property.bookingUrl}')" class="btn btn-success w-100">
                            Book This Unit
                        </a>
                    ` : ''}
                </div>
            </div>
        </div>
    `;
}

function renderCTASection(property) {
    return `
        <section class="contact-section py-5">
            <div class="container text-center">
                <h2 class="mb-3">Questions or Ready to Book?</h2>
                <p class="opacity-75 mb-4">Contact us for details, questions, and availability</p>
                <div class="d-flex flex-wrap justify-content-center gap-4">
                    <a href="tel:+1-850-912-9225" onclick="return trackConversion(conversionTags.phoneCall, 'tel:+1-850-912-9225')" class="contact-link">
                        <span class="me-2">📞</span> (850) 912-9225
                    </a>
                    <a href="mailto:rentalspcola@gmail.com" onclick="return trackConversion(conversionTags.emailClick, 'mailto:rentalspcola@gmail.com')" class="contact-link">
                        <span class="me-2">✉️</span> rentalspcola@gmail.com
                    </a>
                </div>
            </div>
        </section>
    `;
}

function showError(message) {
    const container = document.getElementById('property-detail-container');
    container.innerHTML = `
        <div class="container py-5 text-center">
            <div class="alert alert-danger" role="alert">
                <h4 class="alert-heading">Error</h4>
                <p class="mb-0">${message}</p>
            </div>
            <a href="index.php" class="btn btn-primary mt-3">Back to Properties</a>
        </div>
    `;
}
