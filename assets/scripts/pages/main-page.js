// Main Page (index.php) Rendering and Functionality - Bootstrap Version
// Requires: property-data.js, formatters.js

// Render property HTML for main page. `targetDate` (optional YYYY-MM-DD) adds a
// "matches your date" / "close to your date" badge to each unit's availability.
function renderProperty(property, targetDate, bedroomCount) {
    // When a search is active (date and/or a specific bedroom count), show only
    // the units that match; otherwise show every unit in the property.
    const searchActive = targetDate || (bedroomCount && bedroomCount !== 'all');
    const units = searchActive
        ? property.units.filter(u => unitPassesFilter(u, bedroomCount || 'all', targetDate))
        : property.units;

    // Utility line shown on each unit card (property-level, from property-data.json).
    const utilitiesLine = window.MiCasaUnitCard
        ? window.MiCasaUnitCard.utilityNote(property)
        : '';

    const unitsHTML = units.map(unit => {
        const videoUrl = unit.videoTour || property.propertyVideoTour;
        const videoTitle = unit.videoTour ? `${unit.name} - ${property.name}` : property.name;
        const videoBtn = videoUrl
            ? `<button class="unit-btn unit-btn-video" onclick="openVideoTour('${videoUrl}', '${videoTitle}')"><span class="unit-btn-icon">🎥</span>Video tour</button>`
            : '';

        const airbnbBtn = unit.airbnb
            ? `<a href="#" onclick="return ${bookingClick(unit.airbnb, 'airbnb_click', 'airbnb', unit, property)}" class="unit-btn unit-btn-airbnb"><span class="unit-btn-main">View on Airbnb</span><span class="unit-btn-sub">Under 6 months</span></a>`
            : '';
        const applyBtn = unit.bookingUrl
            ? `<a href="#" onclick="return ${bookingClick(unit.bookingUrl, 'apply_click', 'direct_apply', unit, property)}" class="unit-btn unit-btn-apply"><span class="unit-btn-main">Apply now</span><span class="unit-btn-sub">6 months or longer</span></a>`
            : '';

        // Highlight ("matches your search") when a search is active and this unit
        // is a solid match: exact bedroom-only searches highlight all shown units;
        // date searches highlight only units ready by the requested date.
        const matched = searchActive && (!targetDate || availabilityMatch(unit, targetDate) === 'ready');
        const matchInline = matched
            ? `<span class="unit-match-inline"><span class="unit-check"></span>Matches your search</span>`
            : '';
        const matchBar = matched
            ? `<div class="unit-match-bar"><span class="unit-check light"></span>Matches your search</div>`
            : '';

        const hasActions = videoBtn || airbnbBtn || applyBtn || matchInline;
        const actions = hasActions
            ? `<div class="unit-card-actions">${matchInline}<span class="unit-actions-spacer"></span>${videoBtn}${airbnbBtn}${applyBtn}</div>`
            : '';

        const availClass = unit.availableDate ? 'unit-avail has-dot' : 'unit-avail';

        // One shared template (assets/scripts/components/unit-card.js), rendered
        // once inside the header row. CSS places it: a full-width bar spanning
        // the row on phones, an inline pill from md up.
        const detailsCta = window.MiCasaUnitCard
            ? window.MiCasaUnitCard.unitDetailsCta(unit)
            : '';

        // The unit's own photo, leading the row. These rows carried every fact
        // about a unit except what it looks like, which is the first thing
        // anyone actually wants — and the featured cards above already prove
        // the photos are worth showing.
        const thumb = window.MiCasaUnitCard
            ? window.MiCasaUnitCard.unitThumb(unit, property)
            : '';

        // The real monthly cost, where the advertised rent excludes utilities.
        // Empty string at properties that bundle them in — there the rent
        // already IS the all-in figure and a second line would just repeat it.
        const allInLine = window.MiCasaUnitCard
            ? window.MiCasaUnitCard.allInNote(unit, property)
            : '';

        return `
        <div class="unit-card${matched ? ' matched' : ''}">
            <div class="unit-card-head${thumb ? ' has-thumb' : ''}">
                ${thumb}
                <span class="unit-name">${unit.name}</span>
                <span class="unit-specs">${unit.bedrooms} bed / ${unit.bathrooms} bath</span>
                <span class="unit-rent">${formatCurrency(unit.rent)}/mo</span>
                ${allInLine}
                <span class="${availClass}">${unitAvailabilityHTML(unit)}${matched ? '' : availabilityMatchBadge(unit, targetDate)}</span>
                ${detailsCta}
            </div>
            ${utilitiesLine}
            ${actions}
            ${matchBar}
        </div>`;
    }).join('');

    const amenitiesHTML = property.amenities.slice(0, 6).map(amenity => `
        <span class="amenity-badge">${amenity}</span>
    `).join('');

    return `
        <div class="col-12">
            <div id="${property.id}-details" class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3 mb-md-0">
                            <a href="${propertyUrl(property)}">
                                <img src="${property.image}" alt="${property.name}" class="img-fluid rounded" style="width: 100%; height: 200px; object-fit: cover; display: block;" loading="lazy">
                            </a>
                        </div>
                        <div class="col-md-8">
                            <h4 class="card-title">${property.name}</h4>
                            <p class="text-muted mb-2">${property.description}</p>
                            <p class="small text-muted mb-2">${property.address.display}</p>
                            <p class="small mb-3">${property.squareFootage} sq ft per unit</p>
                            <div class="d-flex flex-wrap gap-2">
                                ${(property.pageUrl || property.urlSlug || property.slug) ? `<a href="${propertyUrl(property)}" class="btn btn-primary btn-sm">See all ${property.units.length} monthly rentals here</a>` : ''}
                                ${property.listingUrl ? `<a href="#" onclick="return trackConversion(conversionTags.bookNow, '${property.listingUrl}')" class="btn btn-success btn-sm">Book Now</a>` : ''}
                            </div>
                        </div>
                    </div>

                    <div class="units-list mt-4">
                        ${unitsHTML}
                    </div>

                    <div class="mb-3">
                        <strong>Property Features:</strong>
                        <div class="mt-2">${amenitiesHTML}</div>
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Render universal amenities
function renderUniversalAmenities() {
    const amenitiesHTML = propertyData.universalAmenities.map(amenity => `
        <span class="amenity-badge me-2 mb-2">${getAmenityIcon(amenity)} ${amenity}</span>
    `).join('');

    return `
        <div class="card mt-4">
            <div class="card-body text-center">
                <h4 class="card-title mb-4">All Properties Include</h4>
                <div class="d-flex flex-wrap justify-content-center">
                    ${amenitiesHTML}
                </div>
            </div>
        </div>
    `;
}

// Render social media
function renderSocialMedia() {
    const socialMedia = propertyData.contact.socialMedia;
    if (!socialMedia) return '';

    return `
        ${socialMedia.facebook ? `
            <a href="${socialMedia.facebook}" target="_blank" class="social-link">📘</a>
        ` : ''}
        ${socialMedia.instagram ? `
            <a href="${socialMedia.instagram}" target="_blank" class="social-link">📷</a>
        ` : ''}
    `;
}

// Featured Units functionality
function getFeaturedUnits() {
    const featuredUnits = [];
    propertyData.properties.forEach(property => {
        property.units.forEach(unit => {
            if (unit.featured) {
                featuredUnits.push({ unit, property });
            }
        });
    });
    return featuredUnits;
}

// Canonical URL for a property. Mirrors propertyCanonicalUrl() in lib/jsonld.php:
// a bespoke landing page wins, then the readable path, then the legacy query URL.
function propertyUrl(property) {
    if (property.pageUrl) return property.pageUrl;
    if (property.urlSlug) return encodeURIComponent(property.urlSlug);
    return property.slug ? 'listing.php?slug=' + encodeURIComponent(property.slug) : '#';
}

function renderFeaturedUnit(unit, property) {
    const images = unit.images && unit.images.length > 0 ? unit.images : [property.image];
    // A featured card IS a unit — its photo, price and availability are the
    // unit's — so every link on it goes to that unit's page, not the building.
    const unitUrl = window.MiCasaUnitCard
        ? window.MiCasaUnitCard.unitUrl(unit)
        : (unit.urlPath || `unit.php?unit=${encodeURIComponent(unit.id)}`);
    const videoTour = unit.videoTour || property.propertyVideoTour;
    const bookingUrl = unit.bookingUrl || property.bookingUrl;
    const uniqueId = `featured-${unit.id}`;

    // Rent, the utility bundle and the all-in total, as two lines. Saying the
    // same fact three ways was this card's worst habit.
    const util   = window.MiCasaUnitCard && window.MiCasaUnitCard.utilityInfo(property);
    const extra  = util && !util.included ? util.price : 0;
    const months = (property.screening && property.screening.ratesPricedForMonths) || 6;
    // Both states are stated: silence about utilities on a $1,595 home reads as
    // "not included" to anyone who just looked at a card that says "+ $400".
    const utilNote = extra ? ` + ${formatCurrency(extra)} utilities`
        : (util && util.included ? ', utilities included' : '');
    const priceLine = `${formatCurrency(unit.rent)}<span class="fs-6 fw-normal text-muted">/month${utilNote}</span>`;
    const termLine = (extra ? `${formatCurrency(unit.rent + extra)}/month total · ` : '')
        + `${months}+ month lease`;

    // Garage is per unit — three Palmera homes have one, the fourth does not —
    // so it cannot sit in the property's shared amenity list.
    const features = (unit.garage ? ['Garage parking'] : []).concat(property.amenities);

    return `
        <div class="col-lg-6">
            <div class="card featured-card h-100">
                <a href="${unitUrl}">
                    <img src="${images[0]}" class="card-img-top" alt="${unit.name}" style="height: 220px; object-fit: cover; display: block;" loading="lazy">
                </a>
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title mb-1">${property.shortName || property.name}</h5>
                    <p class="text-muted small mb-2">${unitAddress(unit, property)}</p>
                    <p class="mb-2">${unit.bedrooms} Bed · ${unit.bathrooms} Bath · ${Number(property.squareFootage).toLocaleString('en-US')} sq ft</p>
                    <div class="fs-4 fw-bold text-primary mb-1">${priceLine}</div>
                    <div class="text-muted small mb-2">${termLine}</div>
                    <p class="small text-muted mb-3">${unitAvailabilityHTML(unit)}</p>
                    <div class="mb-3">${features.map(f => `<span class="amenity-badge me-1 mb-1">${f}</span>`).join('')}</div>
                    <div class="mt-auto d-flex flex-column gap-2">
                        ${videoTour ? `
                            <button class="video-tour-btn w-100" onclick="openVideoTour('${videoTour}', '${unit.name} - ${property.name}')">
                                🎥 Watch Video Tour
                            </button>
                        ` : ''}
                        <a href="${unitUrl}" class="btn btn-outline-primary w-100">More Details</a>
                        ${bookingUrl ? `<a href="#" onclick="return trackConversion(conversionTags.bookNow, '${bookingUrl}')" class="btn btn-primary w-100">Book Now</a>` : ''}
                    </div>
                </div>
            </div>
        </div>
    `;
}

// One unit's street address. Mirrors unitAddress() in lib/rental-model.php: the
// property's, with the unit's own house number when it has one. Printing both
// — "1818 W Gadsden · 1810 W Gadsden St" — read like a data error.
function unitAddress(unit, property) {
    const a = property.address || {};
    const tail = [[a.city, a.state].filter(Boolean).join(', '), a.postcode].filter(Boolean).join(' ');
    const street = `${unit.streetNumber || a.number || ''} ${a.street || ''}`.trim();
    return tail ? `${street}, ${tail}` : street;
}

// ─── Filtering (bedrooms + move-in date) ─────────────────────────
// A unit whose availability falls within this many days on EITHER side of the
// requested move-in date is treated as "close to your date" (shown + flagged).
const AVAILABILITY_NEAR_DAYS = 14;

// Classify a unit against a target move-in date:
//   'ready'   - available on or before the requested date (you can move in)
//   'near'    - opens up shortly AFTER the date (within 2 weeks)
//   'no'      - opens up more than 2 weeks after the date
//   'unknown' - no live date (Inquire for availability)
function availabilityMatch(unit, targetDate) {
    if (!unit.availableDate) return 'unknown';
    const target = new Date(targetDate + 'T00:00:00');
    const avail = new Date(unit.availableDate + 'T00:00:00');
    const diffDays = Math.round((avail - target) / 86400000);
    if (diffDays <= 0) return 'ready';
    if (diffDays <= AVAILABILITY_NEAR_DAYS) return 'near';
    return 'no';
}

function availabilityMatchBadge(unit, targetDate) {
    if (!targetDate) return '';
    const m = availabilityMatch(unit, targetDate);
    if (m === 'ready') return ' <span class="badge bg-success fs-6">✓ Available!</span>';
    if (m === 'near') return ' <span class="badge bg-warning text-dark">Close to your date</span>';
    return '';
}

// A unit passes the filter when it matches the bedroom choice AND (no date set,
// or it's available by / close to the requested date).
function unitPassesFilter(unit, bedroomCount, targetDate) {
    if (bedroomCount !== 'all' && unit.bedrooms !== parseInt(bedroomCount)) return false;
    if (!targetDate) return true;
    const m = availabilityMatch(unit, targetDate);
    return m === 'ready' || m === 'near';
}

function filterProperties(bedroomCount, targetDate) {
    return propertyData.properties.filter(property =>
        property.units.some(unit => unitPassesFilter(unit, bedroomCount, targetDate))
    );
}

// Soonest known availability date among a property's bedroom-matching units.
// Used to sort the graceful "nothing ready by your date" fallback (below).
function soonestUnitDate(property, bedroomCount) {
    const dates = property.units
        .filter(u => bedroomCount === 'all' || u.bedrooms === parseInt(bedroomCount))
        .map(u => u.availableDate)
        .filter(Boolean)
        .sort();
    return dates[0] || '9999-12-31';
}

// Smooth-scroll the results into view, offset by the sticky navbar + search bar
// so the section heading isn't hidden beneath them. Without this offset the
// scroll lands under the pinned bars (the "weird offset" seen on mobile).
function scrollResultsIntoView() {
    const section = document.getElementById('properties');
    if (!section) return;
    const navbar = document.querySelector('.navbar');
    const searchBar = document.getElementById('search-bar');
    const offset = (navbar ? navbar.offsetHeight : 0) + (searchBar ? searchBar.offsetHeight : 0) + 8;
    const top = section.getBoundingClientRect().top + window.pageYOffset - offset;
    window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
}

function renderFilteredProperties(bedroomCount, targetDate) {
    const propertiesContainer = document.getElementById('properties-container');
    const filterResultsInfo = document.getElementById('filter-results');

    if (!propertiesContainer) return;

    const filteredProperties = filterProperties(bedroomCount, targetDate);

    if (filteredProperties.length > 0) {
        propertiesContainer.innerHTML = filteredProperties.map(property => renderProperty(property, targetDate, bedroomCount)).join('');

        if (filterResultsInfo) {
            const matchingUnits = filteredProperties.reduce((sum, prop) =>
                sum + prop.units.filter(unit => unitPassesFilter(unit, bedroomCount, targetDate)).length, 0);
            const nearCount = targetDate ? filteredProperties.reduce((sum, prop) =>
                sum + prop.units.filter(u => availabilityMatch(u, targetDate) === 'near').length, 0) : 0;

            let msg;
            if (targetDate) {
                msg = `Found ${matchingUnits} ${matchingUnits === 1 ? 'unit' : 'units'} available around ${formatAvailabilityDate(targetDate)}`;
                if (nearCount > 0) msg += ` — ${nearCount} marked "Close to your date" open up shortly after`;
            } else if (bedroomCount === 'all') {
                msg = `Showing all ${filteredProperties.length} properties with ${matchingUnits} total units`;
            } else {
                msg = `Found ${filteredProperties.length} ${filteredProperties.length === 1 ? 'property' : 'properties'} with ${matchingUnits} ${bedroomCount}-bedroom ${matchingUnits === 1 ? 'unit' : 'units'}`;
            }
            filterResultsInfo.textContent = msg;
        }
        scrollResultsIntoView();
        return;
    }

    // Nothing is ready by / close to the requested date. Rather than a dead-end
    // "No matches", fall back to the bedroom-filtered list (date window relaxed),
    // soonest-available first, with a banner explaining what we showed.
    const fallback = filterProperties(bedroomCount, '')
        .slice()
        .sort((a, b) => soonestUnitDate(a, bedroomCount).localeCompare(soonestUnitDate(b, bedroomCount)));

    if (fallback.length === 0) {
        propertiesContainer.innerHTML = `<div class="col-12"><p class="text-center text-muted py-5">No rentals match your search right now. Contact us — new openings come up often.</p></div>`;
        if (filterResultsInfo) filterResultsInfo.textContent = 'No matches';
        return;
    }

    const soonest = fallback.reduce((min, p) => {
        const d = soonestUnitDate(p, bedroomCount);
        return d < min ? d : min;
    }, '9999-12-31');
    const dateLabel = targetDate ? formatAvailabilityDate(targetDate) : 'your date';
    const soonestNote = (soonest && soonest !== '9999-12-31')
        ? ` The soonest opening is <strong>${formatAvailabilityDate(soonest)}</strong>.` : '';

    const banner = `<div class="col-12"><div class="fallback-note">Nothing is ready right at <strong>${dateLabel}</strong>.${soonestNote} Here are the soonest-available options — contact us to be notified as new dates open up.</div></div>`;
    propertiesContainer.innerHTML = banner + fallback.map(property => renderProperty(property, '', bedroomCount)).join('');
    if (filterResultsInfo) filterResultsInfo.textContent = `Nothing ready by ${dateLabel} — showing soonest available`;
    scrollResultsIntoView();
}

// Initialize main page when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Render featured units
    const featuredContainer = document.getElementById('featured-container');
    if (featuredContainer) {
        const featuredUnits = getFeaturedUnits();
        featuredContainer.innerHTML = featuredUnits.map(({unit, property}) =>
            renderFeaturedUnit(unit, property)
        ).join('');
    }

    // Render properties
    const propertiesContainer = document.getElementById('properties-container');
    if (propertiesContainer) {
        const propertiesHTML = propertyData.properties.map(property => renderProperty(property)).join('');
        propertiesContainer.innerHTML = propertiesHTML;
    }

    // Render universal amenities
    const universalAmenitiesContainer = document.getElementById('universal-amenities-container');
    if (universalAmenitiesContainer) {
        universalAmenitiesContainer.innerHTML = renderUniversalAmenities();
    }

    // Render social media
    const socialMediaContainer = document.getElementById('social-media-container');
    if (socialMediaContainer) {
        socialMediaContainer.innerHTML = renderSocialMedia();
    }

    // Filter state (bedrooms + move-in date)
    let currentBedrooms = 'all';
    let currentDate = '';

    // Set up bedroom filter buttons
    const filterButtons = document.querySelectorAll('.filter-btn');
    filterButtons.forEach(button => {
        button.addEventListener('click', function() {
            filterButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            currentBedrooms = this.getAttribute('data-bedrooms');
            renderFilteredProperties(currentBedrooms, currentDate);
        });
    });

    // Set up move-in date filter
    const dateInput = document.getElementById('availability-date');
    if (dateInput) {
        dateInput.min = new Date().toISOString().slice(0, 10);
        dateInput.addEventListener('change', function() {
            currentDate = this.value;
            renderFilteredProperties(currentBedrooms, currentDate);
        });
    }
    const clearDateBtn = document.getElementById('clear-date');
    if (clearDateBtn) {
        clearDateBtn.addEventListener('click', function() {
            currentDate = '';
            if (dateInput) dateInput.value = '';
            renderFilteredProperties(currentBedrooms, currentDate);
        });
    }

    // Initialize filter results info
    const filterResultsInfo = document.getElementById('filter-results');
    if (filterResultsInfo) {
        const totalUnits = propertyData.properties.reduce((sum, prop) => sum + prop.units.length, 0);
        filterResultsInfo.textContent = `Showing all ${propertyData.properties.length} properties with ${totalUnits} total units`;
    }

    console.log('Main page loaded successfully');
});
