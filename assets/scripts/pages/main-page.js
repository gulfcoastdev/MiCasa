// Main Page (index.php) Rendering and Functionality - Bootstrap Version
// Requires: property-data.js, formatters.js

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

// Canonical URL for a property. Mirrors propertyCanonicalUrl() in lib/jsonld.php:
// a bespoke landing page wins, then the readable path, then the legacy query URL.
function propertyUrl(property) {
    if (property.pageUrl) return property.pageUrl;
    if (property.urlSlug) return encodeURIComponent(property.urlSlug);
    return property.slug ? 'listing.php?slug=' + encodeURIComponent(property.slug) : '#';
}

// ─── Filtering (bedrooms + move-in date) ─────────────────────────
//
// The cards are server-rendered once (components/building-card.php). Filtering
// shows and hides them; it never rebuilds them. That is the whole reason this
// file no longer contains a copy of the markup.

// A unit whose availability falls within this many days AFTER the requested
// move-in date is treated as "close to your date" — shown, and flagged.
const AVAILABILITY_NEAR_DAYS = 14;

// 'ready' | 'near' | 'no' | 'unknown', from the row's own data-available.
function availabilityMatch(available, targetDate) {
    if (!available) return 'unknown';
    const days = Math.round(
        (new Date(available + 'T00:00:00') - new Date(targetDate + 'T00:00:00')) / 86400000);
    if (days <= 0) return 'ready';
    return days <= AVAILABILITY_NEAR_DAYS ? 'near' : 'no';
}

function unitPasses(row, beds, targetDate) {
    if (beds !== 'all' && row.dataset.bedrooms !== beds) return false;
    if (!targetDate) return true;
    const m = availabilityMatch(row.dataset.available, targetDate);
    return m === 'ready' || m === 'near';
}

// Smooth-scroll the results into view, offset by the sticky navbar + search bar
// so the section heading isn't hidden beneath them.
function scrollResultsIntoView() {
    const section = document.getElementById('properties');
    if (!section) return;
    const navbar = document.querySelector('.navbar');
    const searchBar = document.getElementById('search-bar');
    const offset = (navbar ? navbar.offsetHeight : 0) + (searchBar ? searchBar.offsetHeight : 0) + 8;
    const top = section.getBoundingClientRect().top + window.pageYOffset - offset;
    window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
}

// Show the rows that pass, hide the rest, and hide any building left with none.
// Returns how many rows are showing.
function showMatching(beds, targetDate) {
    let shown = 0;
    document.querySelectorAll('[data-unit]').forEach(row => {
        const passes = unitPasses(row, beds, targetDate);
        row.hidden = !passes;
        if (passes) shown++;

        // A row "matches" when the search was specific about a date and this one
        // is ready by it — or when the search was bedrooms only, in which case
        // every row still showing matches by definition.
        const state = targetDate ? availabilityMatch(row.dataset.available, targetDate) : 'ready';
        const matched = passes && (beds !== 'all' || targetDate) && state === 'ready';
        row.classList.toggle('matched', matched);
        row.querySelector('.unit-match-inline').hidden = !matched;
        row.querySelector('.unit-match-bar').hidden = !matched;

        const badge = row.querySelector('.unit-match-badge');
        badge.hidden = !(passes && targetDate && state === 'near');
        badge.innerHTML = badge.hidden ? '' : ' <span class="badge bg-warning text-dark">Close to your date</span>';
    });

    document.querySelectorAll('[data-building]').forEach(building => {
        building.hidden = !building.querySelector('[data-unit]:not([hidden])');
    });
    return shown;
}

function renderFilteredProperties(beds, targetDate) {
    const info  = document.getElementById('filter-results');
    const empty = document.getElementById('filter-empty');
    if (!document.querySelector('[data-unit]')) return;

    let shown = showMatching(beds, targetDate);
    let relaxed = false;

    // Nothing is ready by the requested date. Rather than a dead-end "No
    // matches", drop the date and show what the bedroom choice alone allows.
    if (shown === 0 && targetDate) {
        shown = showMatching(beds, '');
        relaxed = true;
    }

    empty.hidden = shown > 0;

    if (info) {
        const buildings = document.querySelectorAll('[data-building]:not([hidden])').length;
        if (shown === 0) {
            info.textContent = 'No matches';
        } else if (relaxed) {
            info.textContent = `Nothing ready by ${formatAvailabilityDate(targetDate)} — showing soonest available`;
        } else if (targetDate) {
            info.textContent = `Found ${shown} ${shown === 1 ? 'unit' : 'units'} available around ${formatAvailabilityDate(targetDate)}`;
        } else if (beds === 'all') {
            info.textContent = `Showing all ${buildings} properties with ${shown} total units`;
        } else {
            info.textContent = `Found ${buildings} ${buildings === 1 ? 'property' : 'properties'} with ${shown} ${beds}-bedroom ${shown === 1 ? 'unit' : 'units'}`;
        }
    }
    scrollResultsIntoView();
}

// Initialize main page when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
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

    // The opening count, read off the cards already on the page.
    const filterResultsInfo = document.getElementById('filter-results');
    if (filterResultsInfo) {
        const units = document.querySelectorAll('[data-unit]').length;
        const buildings = document.querySelectorAll('[data-building]').length;
        filterResultsInfo.textContent = `Showing all ${buildings} properties with ${units} total units`;
    }

    console.log('Main page loaded successfully');
});
