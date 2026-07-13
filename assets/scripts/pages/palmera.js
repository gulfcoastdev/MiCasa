// Palmera page — availability + testimonials renderer
// Requires: property-data.php (propertyData) and palmera-testimonials.js loaded before this script

// ─── AVAILABILITY ────────────────────────────────────────────────

// Photos from /assets/images/palmera/ folder — separate from the slider images in property-data.json
const palmeraUnitPhotos = {
  'gadsden-1810': 'assets/images/palmera/5ccb0ee1-9e41-43e6-8238-3f0c934f412a.jpeg',
  'gadsden-1812': 'assets/images/palmera/2bb4128c-eedc-4949-8a66-a3f225a447e6.jpeg',
  'gadsden-1816': 'assets/images/palmera/423958fb-f499-44a1-94a4-c3cef13e887d.jpeg',
  'gadsden-1818': 'assets/images/palmera/6fd9740e-5aef-45ee-9996-26488299e036.jpeg',
};

const garageUnits = new Set(['gadsden-1810', 'gadsden-1816', 'gadsden-1818']);

function getAvailabilityBadge(availableDate) {
  const today = new Date();
  today.setHours(0, 0, 0, 0);
  const avail = new Date(availableDate + 'T00:00:00');
  const daysOut = Math.round((avail - today) / 86400000);

  if (daysOut <= 0) {
    return { label: 'Available now', bg: '#0B8266', color: '#E6EFEC', waitlist: false };
  }
  const label = avail.toLocaleDateString('en-US', { month: 'short', day: 'numeric', timeZone: 'UTC' });
  if (daysOut <= 90) {
    return { label: 'Available ' + label, bg: '#E07A52', color: '#FFF8EF', waitlist: false };
  }
  return { label: 'Leasing ' + label, bg: '#D8DED4', color: '#7E8B89', waitlist: true };
}

function buildAvailabilityCard(unit, availDate) {
  const photo = palmeraUnitPhotos[unit.id] || unit.images[0];
  const specs = `${unit.bedrooms} Bed · ${unit.bathrooms} Bath · Furnished${garageUnits.has(unit.id) ? ' · Garage' : ''}`;
  const price = '$' + unit.rent.toLocaleString();

  // No known availability date -> Inquire for availability.
  if (!availDate) {
    return `
      <div style="background:#FBFAF4;border:1px solid #E8E3D6;border-radius:20px;overflow:hidden;display:flex;flex-direction:column;">
        <div style="position:relative;height:160px;overflow:hidden;border-bottom:1px solid #E8E3D6;">
          <div style="position:absolute;inset:0;background:url('${photo}') center/cover no-repeat;"></div>
          <span style="position:absolute;top:10px;right:10px;background:#D8DED4;color:#7E8B89;font-size:11px;font-weight:700;letter-spacing:.5px;padding:5px 11px;border-radius:999px;white-space:nowrap;">Inquire</span>
        </div>
        <div style="padding:22px;display:flex;flex-direction:column;flex:1;">
          <div style="font-family:'Cormorant Garamond',serif;font-size:26px;font-weight:600;color:#1E2A2A;line-height:1;">${unit.name}</div>
          <div style="font-size:13.5px;color:#66706E;margin:8px 0 14px;">${specs}</div>
          <div style="font-size:14px;color:#33403F;font-weight:600;margin-bottom:18px;">From <span style="font-family:ui-monospace,monospace;color:#E07A52;">${price}</span>/mo</div>
          <a href="#inquire" class="btn-orange" style="margin-top:auto;text-align:center;padding:12px;border-radius:11px;font-size:14.5px;display:block;">Inquire for availability</a>
        </div>
      </div>`;
  }

  const badge = getAvailabilityBadge(availDate);
  const availMonth = new Date(availDate + 'T00:00:00').toLocaleDateString('en-US', { month: 'long', year: 'numeric', timeZone: 'UTC' });

  if (badge.waitlist) {
    return `
      <div style="background:#FBFAF4;border:1px solid #E8E3D6;border-radius:20px;overflow:hidden;display:flex;flex-direction:column;">
        <div style="position:relative;height:160px;overflow:hidden;border-bottom:1px solid #E8E3D6;filter:saturate(.65);">
          <div style="position:absolute;inset:0;background:url('${photo}') center/cover no-repeat;"></div>
          <span style="position:absolute;top:10px;right:10px;background:${badge.bg};color:${badge.color};font-size:11px;font-weight:700;letter-spacing:.5px;padding:5px 11px;border-radius:999px;white-space:nowrap;">${badge.label}</span>
        </div>
        <div style="padding:22px;display:flex;flex-direction:column;flex:1;">
          <div style="font-family:'Cormorant Garamond',serif;font-size:26px;font-weight:600;color:#66706E;line-height:1;">${unit.name}</div>
          <div style="font-size:13.5px;color:#9A9F95;margin:8px 0 14px;">${specs}</div>
          <div style="font-size:14px;color:#7E8B89;font-weight:600;margin-bottom:18px;">Available ${availMonth}</div>
          <a href="#inquire" style="margin-top:auto;text-align:center;background:#FFFFFF;color:#33403F;border:1px solid #D7CFBE;padding:12px;border-radius:11px;text-decoration:none;font-size:14.5px;font-weight:700;display:block;">Join waitlist</a>
        </div>
      </div>`;
  }

  return `
    <div style="background:#FFFFFF;border:1px solid #E8E3D6;border-radius:20px;overflow:hidden;box-shadow:0 1px 0 rgba(0,0,0,.02);display:flex;flex-direction:column;">
      <div style="position:relative;height:160px;overflow:hidden;border-bottom:1px solid #E8E3D6;">
        <div style="position:absolute;inset:0;background:url('${photo}') center/cover no-repeat;transition:transform .55s ease;" onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'"></div>
        <span style="position:absolute;top:10px;right:10px;background:${badge.bg};color:${badge.color};font-size:11px;font-weight:700;letter-spacing:.5px;padding:5px 11px;border-radius:999px;white-space:nowrap;">${badge.label}</span>
      </div>
      <div style="padding:22px;display:flex;flex-direction:column;flex:1;">
        <div style="font-family:'Cormorant Garamond',serif;font-size:26px;font-weight:600;color:#1E2A2A;line-height:1;">${unit.name}</div>
        <div style="font-size:13.5px;color:#66706E;margin:8px 0 14px;">${specs}</div>
        <div style="font-size:14px;color:#33403F;font-weight:600;margin-bottom:18px;">From <span style="font-family:ui-monospace,monospace;color:#E07A52;">${price}</span>/mo</div>
        <a href="#inquire" class="btn-orange" style="margin-top:auto;text-align:center;padding:12px;border-radius:11px;font-size:14.5px;display:block;">Inquire</a>
      </div>
    </div>`;
}

function renderAvailability() {
  const grid = document.getElementById('palmera-availability-grid');
  if (!grid || typeof propertyData === 'undefined') return;

  const property = propertyData.properties.find(p => p.id === 'gadsden-community');
  if (!property) return;

  // availableDate is the live Hospitable date (merged in by property-data.php),
  // or null -> "Inquire for availability".
  grid.innerHTML = property.units.map(u => buildAvailabilityCard(u, u.availableDate)).join('');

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
  if (!grid) return;

  let showing = 0;

  function showMore() {
    const batch = palmeraTestimonials.slice(showing, showing + REVIEWS_PER_PAGE);
    batch.forEach(t => {
      const el = document.createElement('div');
      el.innerHTML = buildCard(t).trim();
      grid.appendChild(el.firstElementChild);
    });
    showing += batch.length;
    if (moreBtn) {
      const remaining = palmeraTestimonials.length - showing;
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
