// Main Page (index.php) Rendering and Functionality - Bootstrap Version
// Requires: property-data.js, formatters.js

// Render property HTML for main page
function renderProperty(property) {
    const hasVideoTour = property.propertyVideoTour || property.units.some(u => u.videoTour);

    const unitsTableHTML = property.units.map(unit => `
        <tr>
            <td>${unit.name}</td>
            <td>${unit.bedrooms} bed / ${unit.bathrooms} bath</td>
            <td>${formatCurrency(unit.rent)}/month</td>
            <td>${formatAvailabilityDate(unit.availableDate)}</td>
            ${hasVideoTour ? `
                <td>
                    ${unit.videoTour || property.propertyVideoTour ? `
                        <button class="video-tour-btn btn-sm" onclick="openVideoTour('${unit.videoTour || property.propertyVideoTour}', '${unit.videoTour ? unit.name + ' - ' + property.name : property.name}')">
                            🎥 Video Tour
                        </button>
                    ` : '—'}
                </td>
            ` : ''}
        </tr>
    `).join('');

    const amenitiesHTML = property.amenities.slice(0, 6).map(amenity => `
        <span class="amenity-badge">${amenity}</span>
    `).join('');

    return `
        <div class="col-12">
            <div id="${property.id}-details" class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3 mb-md-0">
                            <img src="${property.image}" alt="${property.name}" class="img-fluid rounded" style="width: 100%; height: 200px; object-fit: cover;" loading="lazy">
                        </div>
                        <div class="col-md-8">
                            <h4 class="card-title">${property.name}</h4>
                            <p class="text-muted mb-2">${property.description}</p>
                            <p class="small text-muted mb-2">${property.address}</p>
                            <p class="small mb-3">${property.squareFootage} sq ft per unit</p>
                            <div class="d-flex flex-wrap gap-2">
                                ${property.slug ? `<a href="listing.php?slug=${property.slug}" class="btn btn-primary btn-sm">View Full Details</a>` : ''}
                                ${property.listingUrl ? `<a href="#" onclick="return trackConversion(conversionTags.bookNow, '${property.listingUrl}')" class="btn btn-success btn-sm">Book Now</a>` : ''}
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive mt-4">
                        <table class="table table-sm table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Unit</th>
                                    <th>Bed/Bath</th>
                                    <th>Rent</th>
                                    <th>Available</th>
                                    ${hasVideoTour ? '<th>Video Tour</th>' : ''}
                                </tr>
                            </thead>
                            <tbody>
                                ${unitsTableHTML}
                            </tbody>
                        </table>
                    </div>

                    <div class="alert alert-info mt-3 mb-3">
                        ${property.id === 'rebecca-street'
                            ? `<strong>All utilities included in rent!</strong> Includes: ${property.utilityBundle.includes.join(', ')} (${formatCurrency(property.utilityBundle.price)}/month value)`
                            : `<strong>Utility Bundle Available:</strong> ${formatCurrency(property.utilityBundle.price)}/month (${property.utilityBundle.includes.join(', ')})`
                        }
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

// Google Maps functionality
let map;

function initMap() {
    try {
        if (!window.google || !window.google.maps) {
            console.error('Google Maps not loaded');
            showMapFallback();
            return;
        }

        const centerPoint = { lat: 30.475, lng: -87.235 };

        map = new google.maps.Map(document.getElementById("map"), {
            zoom: 11,
            center: centerPoint,
            mapId: "DEMO_MAP_ID"
        });

        propertyData.properties.forEach((property) => {
            const lowestRent = Math.min(...property.units.map(u => u.rent));

            const marker = new google.maps.marker.AdvancedMarkerElement({
                position: { lat: property.coordinates.lat, lng: property.coordinates.lng },
                map: map,
                title: property.mapInfo.title,
                content: createMarkerContent(property.mapInfo.type, formatCurrency(lowestRent))
            });

            const infoWindow = new google.maps.InfoWindow({
                content: `
                    <div style="padding: 10px; max-width: 280px;">
                        <h5 style="color: #1a5490; margin: 0 0 8px 0;">${property.mapInfo.title}</h5>
                        <p style="margin: 0 0 8px 0; font-size: 14px;">${property.units[0].bedrooms} bed / ${property.units[0].bathrooms} bath - ${formatCurrency(lowestRent)}/month</p>
                        <p style="margin: 0 0 12px 0; color: #666; font-size: 12px;">${property.address}</p>
                        <a href="#${property.id}-details" class="btn btn-primary btn-sm" onclick="document.getElementById('${property.id}-details').scrollIntoView({behavior: 'smooth'}); return false;">View Details</a>
                    </div>
                `
            });

            marker.addListener("click", () => {
                infoWindow.open({ anchor: marker, map });
            });
        });

        const fallback = document.getElementById('map-fallback');
        if (fallback) fallback.style.display = 'none';

    } catch (error) {
        console.error('Error initializing map:', error);
        showMapFallback();
    }
}

function createMarkerContent(type, price) {
    const markerContainer = document.createElement('div');
    markerContainer.style.display = 'flex';
    markerContainer.style.flexDirection = 'column';
    markerContainer.style.alignItems = 'center';
    markerContainer.style.cursor = 'pointer';

    const priceLabel = document.createElement('div');
    priceLabel.textContent = price;
    priceLabel.style.backgroundColor = 'white';
    priceLabel.style.color = '#1a5490';
    priceLabel.style.padding = '4px 8px';
    priceLabel.style.borderRadius = '12px';
    priceLabel.style.fontSize = '12px';
    priceLabel.style.fontWeight = 'bold';
    priceLabel.style.border = '1px solid #1a5490';
    priceLabel.style.boxShadow = '0 2px 4px rgba(0,0,0,0.2)';
    priceLabel.style.marginBottom = '4px';

    const pin = document.createElement('div');
    pin.style.width = '24px';
    pin.style.height = '24px';
    pin.style.borderRadius = '50%';
    pin.style.border = '3px solid white';
    pin.style.boxShadow = '0 2px 6px rgba(0,0,0,0.3)';

    switch (type) {
        case 'gated': pin.style.backgroundColor = '#1e88e5'; break;
        case 'duplex': pin.style.backgroundColor = '#43a047'; break;
        case 'apartments': pin.style.backgroundColor = '#ffa726'; break;
        case 'single': pin.style.backgroundColor = '#e53935'; break;
        default: pin.style.backgroundColor = '#757575';
    }

    markerContainer.appendChild(priceLabel);
    markerContainer.appendChild(pin);

    return markerContainer;
}

function showMapFallback() {
    const mapElement = document.getElementById('map');
    const fallbackElement = document.getElementById('map-fallback');
    if (mapElement) mapElement.style.display = 'none';
    if (fallbackElement) fallbackElement.style.display = 'flex';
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

function renderFeaturedUnit(unit, property) {
    const images = unit.images && unit.images.length > 0 ? unit.images : [property.image];
    const listingUrl = property.slug ? `listing.php?slug=${property.slug}` : '#';
    const videoTour = unit.videoTour || property.propertyVideoTour;
    const bookingUrl = unit.bookingUrl || property.bookingUrl;
    const uniqueId = `featured-${unit.id}`;

    const amenitiesHTML = property.amenities.slice(0, 4).map(a => `<span class="amenity-badge me-1 mb-1">${a}</span>`).join('');

    const utilityInfo = property.id === 'rebecca-street'
        ? `<span class="badge bg-success">All utilities included!</span>`
        : `<span class="badge bg-info">Utility Bundle: ${formatCurrency(property.utilityBundle.price)}/mo</span>`;

    return `
        <div class="col-md-6 col-lg-4">
            <div class="card featured-card h-100">
                <img src="${images[0]}" class="card-img-top" alt="${property.name} - ${unit.name}" style="height: 220px; object-fit: cover;" loading="lazy">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title">${property.name}</h5>
                    <p class="text-muted small mb-2">${unit.name} - ${property.address}</p>
                    <div class="d-flex gap-2 mb-2">
                        <span class="badge bg-light text-dark">${unit.bedrooms} Bed</span>
                        <span class="badge bg-light text-dark">${unit.bathrooms} Bath</span>
                        <span class="badge bg-light text-dark">${property.squareFootage} sq ft</span>
                    </div>
                    <div class="mb-2">
                        <span class="fs-4 fw-bold text-primary">${formatCurrency(unit.rent)}</span>
                        <span class="text-muted">/month</span>
                    </div>
                    <p class="small text-muted mb-2">Available: ${formatAvailabilityDate(unit.availableDate)}</p>
                    <div class="mb-3">${utilityInfo}</div>
                    <div class="mb-3">${amenitiesHTML}</div>
                    <div class="mt-auto d-flex flex-column gap-2">
                        ${videoTour ? `
                            <button class="video-tour-btn w-100" onclick="openVideoTour('${videoTour}', '${unit.name} - ${property.name}')">
                                🎥 Watch Video Tour
                            </button>
                        ` : ''}
                        <a href="${listingUrl}" class="btn btn-primary w-100">View Details</a>
                        ${bookingUrl ? `<a href="#" onclick="return trackConversion(conversionTags.bookNow, '${bookingUrl}')" class="btn btn-success w-100">Book Now</a>` : ''}
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Bedroom Filter functionality
function filterPropertiesByBedrooms(bedroomCount) {
    if (bedroomCount === 'all') {
        return propertyData.properties;
    }
    const count = parseInt(bedroomCount);
    return propertyData.properties.filter(property => {
        return property.units.some(unit => unit.bedrooms === count);
    });
}

function renderFilteredProperties(bedroomCount) {
    const propertiesContainer = document.getElementById('properties-container');
    const filterResultsInfo = document.getElementById('filter-results');

    if (!propertiesContainer) return;

    const filteredProperties = filterPropertiesByBedrooms(bedroomCount);

    if (filteredProperties.length === 0) {
        propertiesContainer.innerHTML = '<div class="col-12"><p class="text-center text-muted py-5">No properties found with the selected criteria.</p></div>';
        if (filterResultsInfo) {
            filterResultsInfo.textContent = 'No properties match your search';
        }
    } else {
        const propertiesHTML = filteredProperties.map(property => renderProperty(property)).join('');
        propertiesContainer.innerHTML = propertiesHTML;

        if (filterResultsInfo) {
            const totalUnits = filteredProperties.reduce((sum, prop) => {
                if (bedroomCount === 'all') {
                    return sum + prop.units.length;
                } else {
                    const count = parseInt(bedroomCount);
                    return sum + prop.units.filter(unit => unit.bedrooms === count).length;
                }
            }, 0);

            if (bedroomCount === 'all') {
                filterResultsInfo.textContent = `Showing all ${filteredProperties.length} properties with ${totalUnits} total units`;
            } else {
                filterResultsInfo.textContent = `Found ${filteredProperties.length} ${filteredProperties.length === 1 ? 'property' : 'properties'} with ${totalUnits} ${bedroomCount}-bedroom ${totalUnits === 1 ? 'unit' : 'units'}`;
            }
        }
    }

    const propertyDetailsSection = document.getElementById('properties');
    if (propertyDetailsSection) {
        propertyDetailsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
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

    // Set up bedroom filter buttons
    const filterButtons = document.querySelectorAll('.filter-btn');
    filterButtons.forEach(button => {
        button.addEventListener('click', function() {
            filterButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            const bedroomCount = this.getAttribute('data-bedrooms');
            renderFilteredProperties(bedroomCount);
        });
    });

    // Initialize filter results info
    const filterResultsInfo = document.getElementById('filter-results');
    if (filterResultsInfo) {
        const totalUnits = propertyData.properties.reduce((sum, prop) => sum + prop.units.length, 0);
        filterResultsInfo.textContent = `Showing all ${propertyData.properties.length} properties with ${totalUnits} total units`;
    }

    console.log('Main page loaded successfully');
});

// Map initialization
window.initMap = initMap;
