// Palmera page — testimonials renderer
// Requires: property-data.php (propertyData) loaded before this script.
// Reviews are read from propertyData (gadsden-community.reviews).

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
  renderTestimonials();
});
