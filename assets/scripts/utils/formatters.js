// Utility Functions for Formatting Data

// Build the onclick expression for a booking button. Fires the Google Ads
// conversion (via trackConversion) AND a named GA4 event so Airbnb vs Apply Now
// clicks can be reported separately in GA4, tagged with the unit/property/price.
// `platform` is 'airbnb' or 'direct_apply'; `eventName` is the GA4 event name.
function bookingClick(url, eventName, platform, unit, property) {
    const params = {
        unit_id: unit.id,
        unit_name: unit.name,
        property_name: property.name,
        price: unit.rent,
        booking_platform: platform
    };
    // Serialize as a single-quoted JS object literal so it's safe inside an
    // onclick="..." attribute (double quotes would collide with JSON's).
    const literal = '{' + Object.keys(params).map(function (k) {
        const v = params[k];
        return k + ':' + (typeof v === 'number'
            ? v
            : "'" + String(v == null ? '' : v).replace(/'/g, "\\'") + "'");
    }).join(', ') + '}';
    return "trackConversion(conversionTags.bookNow, '" + url + "', '" + eventName + "', " + literal + ")";
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(amount);
}

function formatAvailabilityDate(dateString) {
    // Parse plain YYYY-MM-DD as LOCAL midnight, not UTC, to avoid an off-by-one
    // day when rendering in a timezone behind UTC.
    const date = /^\d{4}-\d{2}-\d{2}$/.test(dateString)
        ? new Date(dateString + 'T00:00:00')
        : new Date(dateString);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
}

// Availability label from a unit's live Hospitable fields (availableDate / availableNow,
// injected server-side by property-data.php). No date known -> "Inquire for availability".
function unitAvailabilityHTML(unit) {
    if (!unit || !unit.availableDate) {
        return '<span class="text-muted">Inquire for availability</span>';
    }
    const text = unit.availableNow ? 'Available now' : 'Available ' + formatAvailabilityDate(unit.availableDate);
    return '<span class="text-success fw-semibold">' + text + '</span>';
}

function getAmenityIcon(amenity) {
    if (amenity.toLowerCase().includes('internet') || amenity.toLowerCase().includes('wifi')) return '📶';
    if (amenity.toLowerCase().includes('tv')) return '📺';
    if (amenity.toLowerCase().includes('landscap')) return '🌿';
    if (amenity.toLowerCase().includes('pest')) return '🐛';
    return '🏡';
}

// Convert any YouTube URL format to embed format
function getYouTubeEmbedUrl(url) {
    if (!url) return null;

    // Already an embed URL
    if (url.includes('youtube.com/embed/')) {
        return url;
    }

    let videoId = null;

    // Extract video ID from various YouTube URL formats
    // Format: https://youtu.be/VIDEO_ID
    if (url.includes('youtu.be/')) {
        videoId = url.split('youtu.be/')[1].split('?')[0];
    }
    // Format: https://www.youtube.com/watch?v=VIDEO_ID
    else if (url.includes('youtube.com/watch')) {
        const urlParams = new URLSearchParams(url.split('?')[1]);
        videoId = urlParams.get('v');
    }
    // Format: https://www.youtube.com/v/VIDEO_ID
    else if (url.includes('youtube.com/v/')) {
        videoId = url.split('youtube.com/v/')[1].split('?')[0];
    }

    // Return embed URL if we found a video ID
    return videoId ? `https://www.youtube.com/embed/${videoId}` : url;
}

// Make functions globally accessible
window.formatCurrency = formatCurrency;
window.formatAvailabilityDate = formatAvailabilityDate;
window.getAmenityIcon = getAmenityIcon;
window.getYouTubeEmbedUrl = getYouTubeEmbedUrl;
