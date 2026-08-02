// Property Detail Page JavaScript - Bootstrap Version

document.addEventListener('DOMContentLoaded', function() {
    // The server stamps the slug onto the container. It is the authority: the
    // Google Ads sitelink routes serve this page from a path with no query
    // string, so reading window.location alone would find nothing and error out
    // on exactly the pages paid traffic lands on. The query string stays as a
    // fallback for the canonical listing.php?slug= URL.
    const urlParams = new URLSearchParams(window.location.search);
    const container = document.getElementById('property-detail-container');
    const slug = (container && container.dataset.slug) || urlParams.get('slug') || urlParams.get('id');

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

    const photos = propertyPhotos(property);

    container.innerHTML = `
        ${renderPropertyHeader(property)}
        ${renderPropertyGallery(property, photos)}
        ${renderPropertyOverview(property)}
        ${renderUnitsSection(property)}
    `;

    // The tiles only exist now, so the viewer is wired up after the write. It
    // gets every photo, not just the ones shown inline.
    if (window.MiCasaUnitGallery && photos.length) {
        window.MiCasaUnitGallery.init({
            photos: photos.map(p => ({ src: p.src, alt: p.alt })),
        });
    }
}

// Photos for the property gallery, taken one per unit in turn rather than all
// of unit A followed by all of unit B — the first handful a visitor sees should
// span the building, not one apartment. Deduplicated, because units that share
// a photo set (1812 and 1818 point at 1810's) would otherwise repeat.
function propertyPhotos(property) {
    const sets = property.units.map(u => ({ unit: u, images: u.images || [] }));
    const depth = Math.max(0, ...sets.map(s => s.images.length));
    const seen = new Set();
    const photos = [];

    for (let i = 0; i < depth; i++) {
        for (const set of sets) {
            const src = set.images[i];
            if (!src || seen.has(src)) continue;
            seen.add(src);
            photos.push({ src, alt: `${set.unit.name} — ${property.name}` });
        }
    }

    // A property whose units carry no photos still has its own.
    if (photos.length === 0 && property.image) {
        photos.push({ src: property.image, alt: property.name });
    }
    return photos;
}

// The page title, address and calls to action, previously overlaid on the hero
// banner. Plain text on the page instead of white-on-photo: it reads at any
// contrast, and the photos speak for themselves in the gallery below.
function renderPropertyHeader(property) {
    const maxBeds = Math.max(...property.units.map(u => u.bedrooms));
    const units = property.units.length;

    return `
        <section class="container pt-4 unitpage-title">
            <div class="d-flex flex-wrap align-items-end justify-content-between gap-3">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="amenity-badge">${units} ${units === 1 ? 'unit' : 'units'}</span>
                        <span class="amenity-badge">Up to ${maxBeds} ${maxBeds === 1 ? 'bedroom' : 'bedrooms'}</span>
                        ${property.utilityBundle && property.utilityBundle.utilitiesIncluded
                            ? '<span class="amenity-badge">All utilities included</span>' : ''}
                    </div>
                    <h1>${property.name}</h1>
                    <p class="text-muted mb-0 mt-2">${property.address.display || `${property.address.city}, ${property.address.state}`}</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    ${property.bookingUrl ? `<a href="#" onclick="return trackConversion(conversionTags.bookNow, '${property.bookingUrl}')" class="btn btn-primary px-4">Book Now</a>` : ''}
                    <button class="btn btn-outline-primary px-4" onclick="document.getElementById('units-section').scrollIntoView({behavior: 'smooth'})">View Units</button>
                </div>
            </div>
        </section>
    `;
}

// The same gallery the unit page uses: one tall tile, two stacked beside it,
// then a row of thumbnails. Only the first few photos are laid out inline — a
// property can carry eighty across its units — and "View all" opens the rest in
// the viewer.
const GALLERY_INLINE_LIMIT = 11;

function renderPropertyGallery(property, photos) {
    if (photos.length === 0) return '';

    const inline = photos.slice(0, GALLERY_INLINE_LIMIT);
    const modifier = inline.length === 1 ? ' unitpage-gallery--solo'
        : (inline.length === 2 ? ' unitpage-gallery--pair' : '');

    // data-index is the position in the FULL list, so the viewer opens on the
    // photo that was clicked even though the page shows a subset.
    const shot = (photo, index, cls = '') => `
        <button type="button" class="unitpage-shot ${cls}" data-full="${photo.src}" data-index="${index}"
                aria-label="Open photo ${index + 1} in gallery">
            <img src="${galleryThumb(photo.src)}" alt="${photo.alt}"
                 ${index === 0 ? 'loading="eager" fetchpriority="high"' : 'loading="lazy" decoding="async"'}>
        </button>
    `;

    const rest = inline.slice(3);

    return `
        <section class="container pt-4">
            <div class="unitpage-gallery${modifier}">
                ${shot(inline[0], 0, 'unitpage-shot--hero')}
                ${inline.slice(1, 3).map((p, i) => shot(p, i + 1)).join('')}
                ${photos.length > 1 ? `
                    <button type="button" class="unitpage-viewall" data-index="0">
                        <span aria-hidden="true">&#9635;</span> View all ${photos.length} photos
                    </button>
                ` : ''}
            </div>
            ${rest.length ? `<div class="unitpage-thumbs">${rest.map((p, i) => shot(p, i + 3)).join('')}</div>` : ''}
        </section>
    `;
}

// Tiles load the 600px variant where one exists; the viewer swaps in the
// full-size file on open. Mirrors the same substitution in unit.php.
function galleryThumb(src) {
    return src.replace(/\.webp$/, '-600.webp');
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

    // The photo links to the unit's own page. Only the slides are wrapped, not
    // the whole carousel — the prev/next buttons have to stay outside the link
    // or paging through the photos would navigate away instead.
    const photoLink = (html) =>
        window.MiCasaUnitCard ? window.MiCasaUnitCard.unitPhotoLink(unit, html) : html;

    const imagesHTML = images.length > 1 ? `
        <div id="${carouselId}" class="carousel slide" data-bs-ride="false">
            <div class="carousel-inner">
                ${images.map((img, i) => `
                    <div class="carousel-item${i === 0 ? ' active' : ''}">
                        ${photoLink(`<img src="${img}" class="d-block w-100" alt="${unit.name}" loading="lazy" style="height: 200px; object-fit: cover;">`)}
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
    ` : photoLink(
        `<img src="${images[0]}" class="card-img-top" alt="${unit.name}" loading="lazy" style="height: 200px; object-fit: cover;">`
    );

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
                        <strong>Availability:</strong> ${unitAvailabilityHTML(unit)}
                    </p>

                    ${window.MiCasaUnitCard ? window.MiCasaUnitCard.unitDetailsCta(unit) : ''}

                    ${property.utilityBundle ? `
                        <p class="small mb-3">
                            ${property.utilityBundle.utilitiesIncluded
                                ? `<span class="text-success">✅ <strong>All utilities included in rent</strong>${property.utilityBundle.includes && property.utilityBundle.includes.length ? ` — ${property.utilityBundle.includes.join(', ')}` : ''}</span>`
                                : (property.utilityBundle.price
                                    ? `💡 <strong>Utility bundle available</strong> — ${formatCurrency(property.utilityBundle.price)}/mo <span class="text-muted">(${(property.utilityBundle.includes || []).join(', ')})</span>`
                                    : '')
                            }
                        </p>
                    ` : ''}

                    <div class="airbnb-box mb-2">
                        <div class="airbnb-box-top">
                            <div class="airbnb-box-icon">🏡</div>
                            <div class="airbnb-box-text">
                                <strong>Stays under 6 months? Book on Airbnb</strong>
                                <span>For a secure, easy booking experience, updated photos and reviews.</span>
                            </div>
                        </div>
                        ${unit.airbnb
                            ? `<a href="#" onclick="return ${bookingClick(unit.airbnb, 'airbnb_click', 'airbnb', unit, property)}" class="btn-airbnb">View on Airbnb <span>↗</span></a>`
                            : `<span class="btn-airbnb disabled" aria-disabled="true">View on Airbnb <span>↗</span></span>`
                        }
                    </div>

                    ${unit.videoTour || property.propertyVideoTour ? `
                        <button class="video-tour-btn w-100 mb-2" onclick="openVideoTour('${unit.videoTour || property.propertyVideoTour}', '${unit.name} - Virtual Tour')">
                            <span class="me-2">🎥</span> Watch Video Tour
                        </button>
                    ` : ''}
                    ${unit.bookingUrl || property.bookingUrl ? `
                        <div class="longterm-box">
                            <div class="longterm-box-top">
                                <div class="longterm-box-icon">📋</div>
                                <div class="longterm-box-text">
                                    <strong>Stays longer than 6 months?</strong>
                                    <span>Contact us for availability, pricing &amp; lease info or Apply Now.</span>
                                </div>
                            </div>
                            <a href="#" onclick="return ${bookingClick(unit.bookingUrl || property.bookingUrl, 'apply_click', 'direct_apply', unit, property)}" class="btn-longterm">Apply Now</a>
                        </div>
                    ` : ''}
                </div>
            </div>
        </div>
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
