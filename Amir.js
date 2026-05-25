/* ============================================================
   MERCEDES TOURISM CONNECT — GLOBAL JS
   ============================================================ */

// ── MOBILE MENU ──────────────────────────────────────────
function toggleMenu() {
  const ul = document.querySelector('nav ul');
  if (ul) ul.classList.toggle('active');
}

document.addEventListener('click', function(e) {
  if (!e.target.closest('header')) {
    const ul = document.querySelector('nav ul');
    if (ul) ul.classList.remove('active');
  }
});

// ── ACTIVE NAV LINK ──────────────────────────────────────
(function highlightNav() {
  const links = document.querySelectorAll('nav ul li a');
  const page  = location.pathname.split('/').pop() || 'index.html';
  links.forEach(a => {
    if (a.getAttribute('href') === page) a.classList.add('active');
  });
})();

// ── WEATHER ──────────────────────────────────────────────
async function loadWeather() {
  const el = document.getElementById('weather');
  if (!el) return;
  el.innerHTML = '⏳&nbsp; Loading weather...';
  try {
    const res  = await fetch('api/weather.php');
    const data = await res.json();
    if (data.success) {
      el.innerHTML = `
        <img src="https://openweathermap.org/img/wn/${data.icon}@2x.png" alt="${data.description}"
             style="width:32px;height:32px;vertical-align:middle;margin-right:4px;">
        <strong>${data.temp}°C</strong>
        &nbsp;${data.description}
        &nbsp;|&nbsp;💧 ${data.humidity}%
        &nbsp;|&nbsp;💨 ${data.wind_speed} km/h
        &nbsp;|&nbsp; ${data.city}
      `;
    } else {
      el.innerHTML = '🌤&nbsp; 30°C &nbsp;|&nbsp; Mercedes, Camarines Norte';
    }
  } catch (err) {
    el.innerHTML = '🌤&nbsp; 30°C &nbsp;|&nbsp; Mercedes, Camarines Norte';
  }
}

const destinations = [
  { id:1, name:'Apuao Grande', type:'island', img:'apuao_grande.jpg', desc:'A serene island escape with vibrant coral reefs perfect for snorkeling and diving.', rating:5, tags:['Diving','Coral Reefs','Island'], activities:['Scuba diving','Snorkeling','Kayaking','Fish watching','Swimming','Island trekking'], full:"Apuao Grande Island is a gem in Camarines Norte, featuring rich marine biodiversity. Its coral gardens are home to colorful fish and marine creatures making it a diver's paradise.", address:'Apuao Grande Island, Mercedes, Camarines Norte', lat:14.2750, lng:122.9100 },
  { id:2, name:'Apuao Pequeña', type:'island', img:'apuao_pequena.jpg', desc:'A smaller but equally stunning island with powdery sand and crystal-clear turquoise waters.', rating:4, tags:['Secluded','Swimming','Snorkeling'], activities:['Snorkeling','Swimming','Beach relaxation','Photography','Island hopping','Picnic'], full:"Apuao Pequeña is the quieter sister island of Apuao Grande. Its smaller size gives it an intimate, secluded feel — perfect for travelers who want to escape the crowd and enjoy pristine nature.", address:'Apuao Pequeña Island, Mercedes, Camarines Norte', lat:14.2680, lng:122.9050 },
  { id:3, name:'Canimog Island', type:'island', img:'canimog_island.jpg', desc:'A hidden island paradise with white sand beaches and rich marine life waiting to be explored.', rating:4, tags:['Hidden Gem','Marine Life','Island'], activities:['Snorkeling','Swimming','Beach camping','Photography','Island exploration','Birdwatching'], full:"Canimog Island is one of Mercedes' best-kept secrets. With pristine beaches and crystal-clear waters teeming with marine life, it offers a truly off-the-beaten-path island experience.", address:'Canimog Island, Mercedes, Camarines Norte', lat:14.2900, lng:122.9200 },
  { id:4, name:'Baybay Beach', type:'beach', img:'baybay_beach.jpg', desc:'A beloved local beach with calm waters and a relaxed atmosphere, perfect for family outings.', rating:4, tags:['Family-friendly','Swimming','Local'], activities:['Swimming','Sunset watching','Beach volleyball','Local food stalls','Boating','Picnic'], full:"Baybay Beach is a cherished local destination in Mercedes where families and friends gather to enjoy calm waters and golden sunsets. Its warm and welcoming atmosphere reflects the true spirit of the community.", address:'Baybay Beach, Mercedes, Camarines Norte', lat:14.1100, lng:122.8780 },
  { id:5, name:'Cayucyucan Beach', type:'beach', img:'cayucyucan_beach.jpg', desc:'A scenic beach known for its natural beauty and peaceful shoreline ideal for relaxation.', rating:4, tags:['Peaceful','Scenic','Nature'], activities:['Swimming','Beach walks','Photography','Beachcombing','Picnic','Sunset viewing'], full:"Cayucyucan Beach offers a tranquil retreat along the coastline of Mercedes. Its relatively untouched shores and scenic surroundings make it a wonderful escape for those seeking peace and natural beauty.", address:'Cayucyucan Beach, Mercedes, Camarines Norte', lat:14.1050, lng:122.8700 },
  { id:6, name:'Camp Libis', type:'beach', img:'camp_libis.jpg', desc:'A unique beach camp destination perfect for group trips, outdoor activities, and adventure.', rating:4, tags:['Camping','Adventure','Group'], activities:['Beach camping','Bonfire','Outdoor games','Swimming','Team activities','Nature walks'], full:"Camp Libis is the go-to beach destination for groups and adventure seekers. With its spacious shoreline and camp-friendly environment, it's the perfect setting for team outings, barkada trips, and outdoor adventures.", address:'Camp Libis, Mercedes, Camarines Norte', lat:14.1080, lng:122.8740 },
  { id:7, name:'Tinacub-Tacuban Pebble Beach', type:'beach', img:'tinacubtacuban_beach.jpg', desc:'A unique pebble beach with dramatic coastal scenery and a one-of-a-kind shoreline experience.', rating:4, tags:['Pebble Beach','Unique','Scenic'], activities:['Photography','Beachcombing','Nature walks','Scenic viewing','Stone collecting','Picnic'], full:"Tinacub-Tacuban Pebble Beach stands out from the rest with its distinctive pebble shoreline. The smooth stones and dramatic coastal backdrop create a unique and memorable beach experience unlike any other in Mercedes.", address:'Tinacub-Tacuban, Mercedes, Camarines Norte', lat:14.1030, lng:122.8660 },
  { id:8, name:'Chai Falls', type:'waterfall', img:'chai_falls.jpg', desc:'A refreshing waterfall nestled in the lush forest of Mercedes, perfect for a cool dip.', rating:4, tags:['Trekking','Nature','Waterfall'], activities:['Trekking','Swimming','Nature photography','Picnic','Guided tours','Birdwatching'], full:"Chai Falls is a hidden gem tucked within the forested hills of Mercedes. Its cool, refreshing waters and serene natural surroundings make it a wonderful destination for nature lovers and adventure seekers alike.", address:'Chai Falls, Mercedes, Camarines Norte', lat:14.0950, lng:122.8600 },
  { id:9, name:'Colasi Falls', type:'waterfall', img:'colasi_falls.jpg', desc:'A majestic cascade surrounded by tropical rainforest, offering a scenic trek and refreshing swim.', rating:5, tags:['Majestic','Trekking','Swimming'], activities:['Trekking','Swimming','Photography','Nature walks','Picnic','Guided hike'], full:"Colasi Falls is one of the most impressive waterfalls in the Mercedes area. The trek through lush tropical forest leads to a breathtaking cascade that rewards every visitor with a truly magical natural experience.", address:'Colasi Falls, Mercedes, Camarines Norte', lat:14.0900, lng:122.8550 },
  { id:10, name:'Hinipaan Falls', type:'waterfall', img:'hinipaan_falls.jpg', desc:'A scenic waterfall with crystal-clear pools ideal for swimming and nature photography.', rating:4, tags:['Crystal Clear','Swimming','Nature'], activities:['Swimming','Photography','Trekking','Nature walks','Picnic','Relaxation'], full:"Hinipaan Falls features sparkling crystal-clear waters that cascade into natural pools perfect for a refreshing swim. The lush greenery surrounding the falls makes it a picturesque and peaceful retreat.", address:'Hinipaan Falls, Mercedes, Camarines Norte', lat:14.0870, lng:122.8520 },
  { id:11, name:'Mount Colasi', type:'mountain', img:'mount_colasi.jpg', desc:'A challenging and rewarding mountain hike offering panoramic views of Mercedes and the coast.', rating:5, tags:['Hiking','Panoramic View','Adventure'], activities:['Mountain hiking','Sunrise watching','Photography','Birdwatching','Camping','Guided climb'], full:"Mount Colasi is the premier hiking destination in Mercedes. The challenging trail rewards climbers with sweeping panoramic views of the coastline, the bay, and the surrounding islands on clear days.", address:'Mount Colasi, Mercedes, Camarines Norte', lat:14.1200, lng:122.8900 },
  { id:12, name:'Mount Namao', type:'mountain', img:'mount_namao.jpg', desc:'A scenic mountain destination with lush trails and spectacular views of the Camarines Norte landscape.', rating:4, tags:['Scenic','Hiking','Nature'], activities:['Hiking','Sunrise watching','Photography','Nature walks','Birdwatching','Picnic'], full:"Mount Namao offers a beautiful hiking experience through verdant trails and diverse wildlife. The summit provides a stunning vantage point overlooking the lush landscape of Camarines Norte.", address:'Mount Namao, Mercedes, Camarines Norte', lat:14.1250, lng:122.8950 },
  { id:13, name:'Mount Balagbag', type:'mountain', img:'mount_balagbag.jpg', desc:'A majestic peak offering a thrilling hike and breathtaking views of the surrounding mountains and sea.', rating:4, tags:['Majestic','Hiking','Sunrise'], activities:['Mountain hiking','Sunrise watching','Photography','Camping','Birdwatching','Guided climb'], full:"Mount Balagbag stands tall as one of the prominent peaks in the Mercedes area. Its trails wind through diverse ecosystems, and the summit view of both mountains and sea makes every step of the climb worthwhile.", address:'Mount Balagbag, Mercedes, Camarines Norte', lat:14.1300, lng:122.9000 },
];
// ── ACCOMMODATIONS DATA ──────────────────────────────────
const accommodations = [
  { id:7, name:"The Lei's", type:'homestay', img:'the_leis.jpg', desc:'A cozy and welcoming homestay offering a genuine local experience in the heart of Mercedes.', price:900, amenities:['Private Room','Home-cooked Meals','Family Atmosphere','Fan','Garden View','Parking'], full:"The Lei's is a warm and homey retreat that gives guests an authentic taste of local Filipino hospitality. Perfect for travelers who want to feel right at home while exploring the beauty of Mercedes.", address:"The Lei's Homestay, Mercedes, Camarines Norte", lat:14.1125, lng:122.8765 },
  { id:8, name:'Pook Mirasol', type:'homestay', img:'pook_mirasol.jpg', desc:'A charming hillside homestay with scenic views and a peaceful countryside atmosphere.', price:850, amenities:['Scenic View','Home-cooked Meals','Fan Rooms','Garden','Parking','Wi-Fi Lobby'], full:"Pook Mirasol is a delightful countryside homestay set amidst lush greenery and fresh air. Its serene hillside location and warm local hospitality make it the perfect base for exploring nature around Mercedes.", address:'Pook Mirasol, Mercedes, Camarines Norte', lat:14.1140, lng:122.8780 },
  { id:9, name:'Palms Farm Resort', type:'resort', img:'palms_farm.jpg', desc:'A lush farm resort surrounded by palm trees offering a relaxing rural escape with modern comforts.', price:3000, amenities:['Swimming Pool','Farm Experience','Air-conditioned Rooms','Restaurant','Function Hall','Parking'], full:"Palms Farm Resort blends nature and comfort in one beautiful setting. Surrounded by swaying palms and wide open spaces, it offers a refreshing escape from city life — ideal for families, groups, and nature lovers.", address:'Palms Farm Resort, Mercedes, Camarines Norte', lat:14.1060, lng:122.8700 },
  { id:10, name:'Tinacubtacuban Resort', type:'resort', img:'tinacubtacuban.jpg', desc:'A scenic coastal resort near the famous pebble beach with stunning sea views and relaxing vibes.', price:2800, amenities:['Beachfront Access','Sea View Rooms','Swimming Pool','Restaurant','Bonfire Area','Parking'], full:"Tinacubtacuban Resort sits near the iconic pebble beach of Mercedes, offering guests front-row access to one of the most unique shorelines in Camarines Norte. A perfect mix of nature, adventure, and relaxation.", address:'Tinacubtacuban Resort, Mercedes, Camarines Norte', lat:14.1035, lng:122.8665 },
  { id:11, name:'Hotel Moko', type:'inn', img:'hotel_moko.jpg', desc:'A comfortable and conveniently located hotel offering clean rooms and friendly service.', price:1500, amenities:['Air-conditioned Rooms','Free Wi-Fi','Daily Housekeeping','Breakfast Available','Parking','Front Desk 24/7'], full:"Hotel Moko is a reliable and comfortable choice for travelers visiting Mercedes. With clean, well-maintained rooms and attentive staff, it provides everything you need for a pleasant and hassle-free stay.", address:'Hotel Moko, Mercedes, Camarines Norte', lat:14.1115, lng:122.8755 },
  { id:12, name:'Pambuhan Glamping', type:'inn', img:'pambuhan_glamping.jpg', desc:'Unique glamping experience surrounded by nature — the perfect blend of camping and luxury comfort.', price:2200, amenities:['Glamping Tents','Bonfire Area','Nature Surroundings','Breakfast Included','Outdoor Shower','Guided Nature Walk'], full:"Pambuhan Glamping offers a one-of-a-kind outdoor experience where nature meets comfort. Wake up to the sounds of the forest and enjoy cozy, well-equipped glamping tents that make roughing it feel anything but rough.", address:'Pambuhan Glamping, Mercedes, Camarines Norte', lat:14.1100, lng:122.8745 },
];

// ── DISPLAY HELPERS ──────────────────────────────────────
function renderDestinationCard(item) {
  return `
    <div class="dest-card" onclick="openDestModal(${item.id})">
      <div class="card-img">
        <img src="${item.img}" alt="${item.name}" loading="lazy">
        <span class="card-badge">${item.type.charAt(0).toUpperCase() + item.type.slice(1)}</span>
      </div>
      <div class="card-body">
        <h3>${item.name}</h3>
        <p>${item.desc}</p>
      </div>
      <div class="card-footer">
        <span class="rating">${'★'.repeat(item.rating)}${'☆'.repeat(5 - item.rating)}</span>
        <a href="#">View Details →</a>
      </div>
    </div>`;
}

// ── Currency Converter ────────────────────────────────────
async function convertCurrency() {
  const amount  = parseFloat(document.getElementById('currAmount').value);
  const to      = document.getElementById('currTo').value;
  const output  = document.getElementById('currOutput');
  const convEl  = document.getElementById('currConverted');
  const rateEl  = document.getElementById('currRate');
  const noteEl  = document.getElementById('currNote');

  if (!amount || amount <= 0) {
    noteEl.textContent = '⚠️ Please enter a valid amount.';
    return;
  }

  noteEl.textContent = 'Fetching rates…';
  output.style.display = 'none';

  try {
    const res  = await fetch(`api/currency.php?amount=${amount}&to=${to}`);
    const data = await res.json();

    if (!data.success) throw new Error(data.error || 'Conversion failed');

    convEl.textContent = `${data.symbol}${data.converted.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${data.to}`;
    rateEl.textContent = `₱1 = ${data.rate} ${data.to}  ·  ₱${amount.toLocaleString()} PHP`;
    output.style.display = 'block';
    noteEl.textContent   = data.note
      ? `ℹ️ ${data.note}`
      : `Rates as of ${data.updated}`;

  } catch (err) {
    noteEl.textContent = `❌ Error: ${err.message}`;
  }

}

document.addEventListener('DOMContentLoaded', () => {
  const input = document.getElementById('currAmount');
  if (input) input.addEventListener('keydown', e => { if (e.key === 'Enter') convertCurrency(); });
});


function renderAccomCard(item) {
  return `
    <div class="accom-card" onclick="openAccomModal(${item.id})">
      <div class="card-img">
        <img src="${item.img}" alt="${item.name}" loading="lazy">
        <span class="card-type">${item.type}</span>
      </div>
      <div class="card-body">
        <h3>${item.name}</h3>
        <p>${item.desc}</p>
        <div class="card-price">₱${item.price.toLocaleString()}<span>/night</span></div>
        <button class="btn btn-navy" onclick="event.stopPropagation(); openBooking('${item.id}')">Book Now</button>
      </div>
    </div>`;
}

function display(data, containerId, renderer) {
  const c = document.getElementById(containerId);
  if (!c) return;
  c.innerHTML = data.length
    ? data.map(renderer).join('')
    : '<p style="text-align:center;color:var(--text-muted);padding:40px 0;">No items found.</p>';
}

function buildAddressBox(address) {
  return `
    <div style="background:#f4f6f8;border-radius:10px;padding:20px 24px;font-size:0.9rem;color:#444;line-height:1.7;">
      <div style="font-size:1.5rem;margin-bottom:8px;">📍</div>
      <strong style="color:#1a2e4a;">Location</strong><br>
      ${address || 'Mercedes, Camarines Norte, Philippines'}
    </div>`;
}

// ── DESTINATION MODAL ────────────────────────────────────
function openDestModal(id) {
  const item = destinations.find(d => d.id === id);
  if (!item) return;
  const modal = document.getElementById('destModal');
  if (!modal) return;

  modal.querySelector('.modal-header img').src = item.img;
  modal.querySelector('.modal-header-info h2').textContent = item.name;
  modal.querySelector('.modal-header-info span').textContent = item.type.charAt(0).toUpperCase() + item.type.slice(1);
  modal.querySelector('.modal-full-desc').textContent = item.full;

  const tags = modal.querySelector('.modal-tags');
  if (tags) tags.innerHTML = item.tags.map(t => `<span class="modal-tag">${t}</span>`).join('');

  const acts = modal.querySelector('.activities-list');
  if (acts) acts.innerHTML = item.activities.map(a => `<div class="activity-item">${a}</div>`).join('');

  modal.querySelector('.modal-map').innerHTML = buildAddressBox(item.address);
  const subjectEl = modal.querySelector('.modal-inq-subject');
  if (subjectEl) subjectEl.value = `Inquiry about ${item.name}`;

  const form = modal.querySelector('form');
  if (form) {
    form.dataset.destinationId   = item.id;
    form.dataset.destinationName = item.name;
  }

  modal.classList.add('open');
  document.body.style.overflow = 'hidden';
}

// ── ACCOMMODATION MODAL (details only, no booking form) ──
function openAccomModal(id) {
  const item = accommodations.find(a => a.id === id || a.id === Number(id));
  if (!item) return;
  const modal = document.getElementById('accomModal');
  if (!modal) return;

  modal.querySelector('.modal-header img').src = item.img;
  modal.querySelector('.modal-header-info h2').textContent = item.name;
  modal.querySelector('.modal-header-info span').textContent = `${item.type} · ₱${item.price.toLocaleString()}/night`;
  modal.querySelector('.modal-full-desc').textContent = item.full;

  const ams = modal.querySelector('.activities-list');
  if (ams) ams.innerHTML = item.amenities.map(a => `<div class="activity-item">${a}</div>`).join('');

modal.querySelector('.modal-map').innerHTML = buildAddressBox(item.address);

  modal.classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeModal(id) {
  const m = document.getElementById(id);
  if (m) m.classList.remove('open');
  document.body.style.overflow = '';
}

function openBooking(id) {
  const accom = accommodations.find(a => a.id === id || a.id === Number(id));
  if (!accom) { window.location.href = 'contact.html'; return; }
  window.location.href = `contact.html?inquiry=${encodeURIComponent(accom.name)}&accom_id=${accom.id}&accom_name=${encodeURIComponent(accom.name)}`;
}

// ── FILTER ───────────────────────────────────────────────
function filterDest(type, btn) {
  document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
  const data = type === 'all' ? destinations : destinations.filter(d => d.type === type);
  display(data, 'destinationsContainer', renderDestinationCard);
}

function filterAccom(type, btn) {
  document.querySelectorAll('.accom-filter-btn').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
  const data = type === 'all' ? accommodations : accommodations.filter(a => a.type === type);
  display(data, 'accommodationContainer', renderAccomCard);
}

// ── FAQ TOGGLE ───────────────────────────────────────────
function toggleFaq(el) {
  const item = el.closest('.faq-item');
  const wasOpen = item.classList.contains('open');
  document.querySelectorAll('.faq-item').forEach(i => i.classList.remove('open'));
  if (!wasOpen) item.classList.add('open');
}

// ── INQUIRY → api/inquiry.php ────────────────────────────
async function submitInquiryToDB(form) {
  const successMsg = form.querySelector('.success-msg');
  const submitBtn  = form.querySelector('[type="submit"]');

  const nameEl    = form.querySelector('input[placeholder*="Name"]');
  const emailEl   = form.querySelector('input[type="email"]');
  const subjectEl = form.querySelector('.modal-inq-subject');
  const msgEl     = form.querySelector('textarea');
  const destinationId = form.dataset.destinationId || '';

  const body = new FormData();
  body.append('subject',        subjectEl?.value.trim() || '');
  body.append('sender_name',    nameEl?.value.trim()    || '');
  body.append('sender_email',   emailEl?.value.trim()   || '');
  body.append('message',        msgEl?.value.trim()     || '');
  body.append('destination_id', destinationId);

  if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Sending...'; }

  try {
    const res  = await fetch('api/inquiry.php', { method: 'POST', body });
    const data = await res.json();
    if (data.success) {
      form.reset();
      if (successMsg) {
        successMsg.textContent   = "✅ Inquiry sent! We'll get back to you soon.";
        successMsg.style.color   = '';
        successMsg.style.display = 'block';
        setTimeout(() => successMsg.style.display = 'none', 5000);
      }
    } else {
      if (successMsg) {
        successMsg.textContent   = '❌ ' + (data.message || 'Something went wrong.');
        successMsg.style.color   = '#c0392b';
        successMsg.style.display = 'block';
        setTimeout(() => successMsg.style.display = 'none', 6000);
      }
    }
  } catch (err) {
    if (successMsg) {
      successMsg.textContent   = '❌ Network error. Please try again.';
      successMsg.style.color   = '#c0392b';
      successMsg.style.display = 'block';
    }
  } finally {
    if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Send Inquiry'; }
  }
}

// ── GLOBAL FORM SUBMIT ───────────────────────────────────
document.addEventListener('submit', function(e) {
  const form = e.target;

  // Skip booking forms — they have their own handler
  if (form.closest('#accomModal')) return;
  if (form.querySelector('[name="accommodation_id"]')) return;
  if (form.querySelector('[name="checkin_date"]')) return;

  e.preventDefault();
  submitInquiryToDB(form);
});

// ── SCROLL REVEAL ────────────────────────────────────────
(function setupScrollReveal() {
  const style = document.createElement('style');
  style.textContent = `
    .reveal { opacity:0; transform:translateY(28px); transition:opacity 0.55s ease, transform 0.55s ease; }
    .reveal.visible { opacity:1; transform:none; }
  `;
  document.head.appendChild(style);

  const obs = new IntersectionObserver(entries => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); obs.unobserve(e.target); }});
  }, { threshold: 0.12 });

  document.querySelectorAll('.dest-card, .accom-card, .stat-item, .team-card, .sdg-card, .section-header')
    .forEach(el => { el.classList.add('reveal'); obs.observe(el); });
})();

// ── INIT ─────────────────────────────────────────────────
loadWeather();