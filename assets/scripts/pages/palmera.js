// Palmera page — availability + testimonials renderer
// Requires: property-data.php (propertyData) loaded before this script.
// Reviews are read from propertyData (gadsden-community.reviews).

// ─── AVAILABILITY ────────────────────────────────────────────────

// Photos from /assets/images/palmera/ folder — separate from the slider images in property-data.json
const palmeraUnitPhotos = {
  'gadsden-1810': 'assets/images/palmera/5ccb0ee1-9e41-43e6-8238-3f0c934f412a.jpeg',
  'gadsden-1812': 'assets/images/palmera/2bb4128c-eedc-4949-8a66-a3f225a447e6.jpeg',
  'gadsden-1816': 'assets/images/palmera/423958fb-f499-44a1-94a4-c3cef13e887d.jpeg',
  'gadsden-1818': 'assets/images/palmera/6fd9740e-5aef-45ee-9996-26488299e036.jpeg',
};

const garageUnits = new Set(['gadsden-1810', 'gadsden-1816', 'gadsden-1818']);

// Utility line from the property's utilityBundle (referenced in property-data.json).
//
// Palmera keeps its own markup — it does not share the Bootstrap unit card — but
// the sentence must match the rest of the site, so it comes from the same helper
// (utilityInfo() in components/unit-card.js) rather than being phrased again here.
function palmeraUtilityLine(property) {
  const info = window.MiCasaUnitCard && window.MiCasaUnitCard.utilityInfo(property);
  return info ? info.short : '';
}

// Unit card, mirroring the property-detail (Rebecca) cards: availability line,
// Airbnb box, video tour, and long-term "Apply Now" box — in the Palmera style.
function buildAvailabilityCard(unit, property) {
  const photo = palmeraUnitPhotos[unit.id] || unit.images[0];
  const specs = `${unit.bedrooms} Bed · ${unit.bathrooms} Bath · Furnished${garageUnits.has(unit.id) ? ' · Garage' : ''}`;
  const price = '$' + unit.rent.toLocaleString();
  const availDate = unit.availableDate;
  const utility = palmeraUtilityLine(property);
  const videoUrl = unit.videoTour || property.propertyVideoTour;

  const availHTML = availDate
    ? `<span style="color:#0B8266;font-weight:700;">Available ${new Date(availDate + 'T00:00:00').toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' })}</span>`
    : `<span style="color:#7E8B89;font-weight:600;">Inquire for availability</span>`;

  // When availability is unknown ("Inquire for availability"), hide the booking
  // boxes — only the video tour button remains.
  const airbnbBox = (availDate && unit.airbnb) ? `
        <div style="background:rgba(132,210,216,.14);border:1px solid #84D2D8;border-radius:12px;padding:14px;margin-top:14px;">
          <div style="display:flex;align-items:flex-start;gap:10px;">
            <div style="flex:none;width:34px;height:34px;border-radius:50%;background:#FFE4E9;display:flex;align-items:center;justify-content:center;font-size:16px;">🏡</div>
            <div>
              <div style="font-size:13.5px;font-weight:700;color:#1E2A2A;">Shorter stay? We recommend Airbnb</div>
              <div style="font-size:12.5px;color:#56605E;">For convenience — secure booking, updated photos and reviews. Or inquire for details.</div>
            </div>
          </div>
          <a href="${unit.airbnb}" target="_blank" rel="noopener" style="display:block;text-align:center;margin-top:12px;padding:11px;border-radius:10px;font-size:14px;font-weight:700;text-decoration:none;border:1.5px solid #FF385C;color:#FF385C;background:#fff;">View on Airbnb ↗</a>
        </div>` : '';

  const videoBtn = videoUrl ? `
        <button onclick="watchTour()" style="width:100%;margin-top:12px;padding:11px;border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;background:#F4F1E8;border:1.5px solid #E8E3D6;color:#33403F;">🎥 Watch Video Tour</button>` : '';

  const longTermBox = (availDate && unit.bookingUrl) ? `
        <div style="background:rgba(224,122,82,.1);border:1px solid #E07A52;border-radius:12px;padding:14px;margin-top:12px;">
          <div style="display:flex;align-items:flex-start;gap:10px;">
            <div style="flex:none;width:34px;height:34px;border-radius:50%;background:#FBE3D6;display:flex;align-items:center;justify-content:center;font-size:16px;">📋</div>
            <div>
              <div style="font-size:13.5px;font-weight:700;color:#1E2A2A;">Want a lease?</div>
              <div style="font-size:12.5px;color:#56605E;">Priced for 6+ months; shorter terms on inquiry. Same standard tenant screening, incl. a background check, for every lease. Apply Now or contact us.</div>
            </div>
          </div>
          <a href="${unit.bookingUrl}" target="_blank" rel="noopener" class="btn-orange" style="display:block;text-align:center;margin-top:12px;padding:11px;border-radius:10px;font-size:14px;font-weight:700;text-decoration:none;">Apply Now</a>
        </div>` : '';

  return `
    <div style="background:#FFFFFF;border:1px solid #E8E3D6;border-radius:20px;overflow:hidden;display:flex;flex-direction:column;">
      <div style="position:relative;height:170px;overflow:hidden;border-bottom:1px solid #E8E3D6;">
        <div style="position:absolute;inset:0;background:url('${photo}') center/cover no-repeat;transition:transform .55s ease;" onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'"></div>
      </div>
      <div style="padding:22px;display:flex;flex-direction:column;flex:1;">
        <div style="font-family:'Cormorant Garamond',serif;font-size:26px;font-weight:600;color:#1E2A2A;line-height:1;">${unit.name}</div>
        <div style="font-size:13.5px;color:#66706E;margin:8px 0 12px;">${specs}</div>
        <div style="font-size:14px;color:#33403F;font-weight:600;">From <span style="font-family:ui-monospace,monospace;color:#E07A52;">${price}</span>/mo</div>
        ${utility ? `<div style="font-size:12.5px;color:#66706E;margin-top:6px;">${utility}</div>` : ''}
        <div style="font-size:13.5px;margin-top:12px;"><strong style="color:#33403F;">Availability:</strong> ${availHTML}</div>
        ${airbnbBox}
        ${videoBtn}
        ${longTermBox}
      </div>
    </div>`;
}

function renderAvailability() {
  const grid = document.getElementById('palmera-availability-grid');
  if (!grid || typeof propertyData === 'undefined') return;

  const property = propertyData.properties.find(p => p.id === 'gadsden-community');
  if (!property) return;

  // Each unit's availableDate is the live Hospitable date (merged in by
  // property-data.php), or null -> "Inquire for availability".
  grid.innerHTML = property.units.map(u => buildAvailabilityCard(u, property)).join('');

  const minRent = Math.min(...property.units.map(u => u.rent));
  const rentEl = document.getElementById('palmera-min-rent');
  if (rentEl) rentEl.textContent = '$' + minRent.toLocaleString();

  const utilEl = document.getElementById('palmera-util-price');
  if (utilEl && property.utilityBundle) utilEl.textContent = '$' + property.utilityBundle.price.toLocaleString();
}

const REVIEWS_PER_PAGE = 6;

function buildInitials(name) {
  return name.split(' ').map(n => n[0]).join('').slice(0, 2).toUpperCase();
}

function buildStars(rating) {
  const filled = '<span style="width:7px;height:7px;background:#E07A52;transform:rotate(45deg);display:inline-block;flex:none;"></span>';
  const empty  = '<span style="width:7px;height:7px;background:#D7CFBE;transform:rotate(45deg);display:inline-block;flex:none;"></span>';
  return filled.repeat(rating) + empty.repeat(5 - rating);
}

function buildCard(t) {
  const initials = buildInitials(t.name);
  const subtitle = [t.date, t.stayType].filter(Boolean).join(' &nbsp;·&nbsp; ');
  return `
    <div style="background:#FFFFFF;border:1px solid #E8E3D6;border-radius:20px;padding:clamp(22px,3vw,30px);box-shadow:0 1px 0 rgba(0,0,0,.02);display:flex;flex-direction:column;">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px;flex-wrap:wrap;">
        <div style="display:flex;gap:5px;">${buildStars(t.rating)}</div>
        <span style="font-size:12px;color:#9A9F95;font-weight:600;white-space:nowrap;">${subtitle}</span>
      </div>
      <p style="font-family:'Cormorant Garamond',serif;font-size:20px;line-height:1.5;color:#2A3534;font-weight:500;margin:0 0 20px;flex:1;">&ldquo;${t.text}&rdquo;</p>
      <div style="display:flex;align-items:center;gap:11px;margin-top:auto;">
        <div style="width:42px;height:42px;border-radius:50%;background:#84D2D8;display:flex;align-items:center;justify-content:center;font-weight:700;color:#0B8266;font-size:13px;flex:none;">${initials}</div>
        <div>
          <div style="font-size:14.5px;font-weight:700;color:#1E2A2A;">${t.name}</div>
          ${t.meta ? `<div style="font-size:12px;color:#7E8B89;">${t.meta}</div>` : ''}
        </div>
      </div>
    </div>`;
}

function renderTestimonials() {
  const grid = document.getElementById('testimonials-grid');
  const moreBtn = document.getElementById('testimonials-more-btn');
  if (!grid || typeof propertyData === 'undefined') return;

  // Reviews live on the Palmera property in property-data.json (single source of truth).
  const property = propertyData.properties.find(p => p.id === 'gadsden-community');
  const reviews = (property && property.reviews) || [];
  if (reviews.length === 0) return;

  let showing = 0;

  function showMore() {
    const batch = reviews.slice(showing, showing + REVIEWS_PER_PAGE);
    batch.forEach(t => {
      const el = document.createElement('div');
      el.innerHTML = buildCard(t).trim();
      grid.appendChild(el.firstElementChild);
    });
    showing += batch.length;
    if (moreBtn) {
      const remaining = reviews.length - showing;
      if (remaining <= 0) {
        moreBtn.style.display = 'none';
      } else {
        moreBtn.textContent = `Load more reviews (${remaining} remaining)`;
      }
    }
  }

  showMore();
  if (moreBtn) moreBtn.addEventListener('click', showMore);
}

document.addEventListener('DOMContentLoaded', () => {
  renderAvailability();
  renderTestimonials();
});
