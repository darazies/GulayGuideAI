const catCfg={
  Leafy:{e:'🌿',l:'Leafy Vegetables',b:'b-leafy'},
  Root:{e:'🥕',l:'Root Vegetables',b:'b-root'},
  Legume:{e:'🥜',l:'Legumes & Pods',b:'b-legume'},
  Fruit:{e:'🍅',l:'Fruit Vegetables',b:'b-fruit'},
  Tuber:{e:'🥔',l:'Tubers & Starches',b:'b-tuber'},
  Cabbage:{e:'🥬',l:'Cabbage Family',b:'b-cabbage'},
  Herb:{e:'🌱',l:'Herbs & Spices',b:'b-herb'}
};

function normalizeCategoryName(name){
  return name.replace('Fruity Vegetables','Fruit Vegetables');
}

let currentView='catalog';
let selectedPlant=null;
let selectedPlantFilterId=null;
let searchQ='';
let activeFilter='All';
let openCats=new Set(['Leafy','Fruit']);
let searchTimeout=null;
let detailTab='info';

// ─── CATALOG FILTERS ──────────────────────
let catalogFilters={
  category:'All',
  season:'All',
  soilType:'All',
  sortBy:'name_asc'
};

// Helper function to escape HTML characters
function escapeHtml(text) {
  if (!text) return '';
  const map = {
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;'
  };
  return String(text).replace(/[&<>"']/g, m => map[m]);
}

/**
 * Compute schedule days from a plant object by scanning timeline and harvesting info.
 * Mirrors server-side logic: looks for numbers in days/weeks or ranges and returns a sensible max.
 */
function computeScheduleDaysFromPlant(plant) {
  const defaultDays = 30;
  const maxCap = 600;

  if (!plant) return defaultDays;

  // Combine timeline array or string and harvesting instructions into a single text
  let timelineText = '';
  if (Array.isArray(plant.timeline)) timelineText = plant.timeline.join(' | ');
  else if (plant.timeline) timelineText = String(plant.timeline);

  if (Array.isArray(plant.harvestingTasks)) timelineText += ' | ' + plant.harvestingTasks.join(' | ');
  else if (plant.harvestingTasks) timelineText += ' | ' + String(plant.harvestingTasks);

  // Find patterns like 'Weeks 1-4', 'Week 21-48', '30 days', '8 weeks', etc.
  const found = [];
  
  // First priority: Match "Weeks X-Y" or "Week X-Y" format (most common in dataset)
  const weekRangeRegex = /weeks?\s+(\d{1,2})(?:\s*-\s*(\d{1,2}))?/gi;
  let match;
  while ((match = weekRangeRegex.exec(timelineText)) !== null) {
    const start = parseInt(match[1], 10);
    const end = match[2] ? parseInt(match[2], 10) : start;
    const maxWeek = Math.max(start, end);
    found.push(maxWeek * 7); // Convert weeks to days
  }
  
  // Fallback: Match patterns like '30 days', '30-60 days', '8 weeks', etc.
  if (found.length === 0) {
    const regex = /(\d{1,4})\s*(?:-\s*(\d{1,4}))?\s*(?:days?|day|weeks?|week)/ig;
    while ((match = regex.exec(timelineText)) !== null) {
      let a = parseInt(match[1], 10) || 0;
      const b = match[2] ? parseInt(match[2], 10) : null;
      const group = match[0].toLowerCase();
      if (group.includes('week')) {
        a *= 7;
      }
      if (b) {
        let bb = parseInt(b, 10);
        if (group.includes('week')) bb *= 7;
        found.push(Math.max(a, bb));
      } else {
        found.push(a);
      }
    }
  }


  if (found.length) {
    const days = Math.min(Math.max(Math.max(...found), 7), maxCap);
    return days;
  }

  // Fallback: look in harvestingTasks for single numbers like '45 days'
  const harvestMatch = /(?:(\d{1,4})\s*days?)/i.exec(timelineText);
  if (harvestMatch) {
    return Math.min(Math.max(parseInt(harvestMatch[1], 10), 7), maxCap);
  }

  return defaultDays;
}

// Function to switch between growth tips tabs
function switchGrowthTab(event, tabName, buttonElement) {
  event.preventDefault();

  // Hide all panels
  const panels = document.querySelectorAll('.tips-panel');
  panels.forEach(panel => panel.classList.remove('active'));

  // Remove active class from all buttons
  const buttons = document.querySelectorAll('.tips-tab-btn');
  buttons.forEach(btn => btn.classList.remove('active'));

  // Show selected panel
  const selectedPanel = document.getElementById(tabName + '-tips-' + selectedPlant.id);
  if (selectedPanel) {
    selectedPanel.classList.add('active');
  }

  // Add active class to clicked button
  buttonElement.classList.add('active');
}

function cats(){return[...new Set(PLANTS.map(p=>p.cat))]}

function getUniqueSoilTypes(){
  const soilTypes=new Set();
  PLANTS.forEach(p=>{
    if(p.soil){
      p.soil.split(',').forEach(s=>{
        const trimmed=s.trim();
        if(trimmed)soilTypes.add(trimmed);
      });
    }
  });
  return Array.from(soilTypes).sort();
}

function getUniqueSeasons(){
  const seasons=new Set();
  PLANTS.forEach(p=>{
    if(p.season){
      p.season.split(';').forEach(s=>{
        const trimmed=s.trim();
        if(trimmed)seasons.add(trimmed);
      });
    }
  });
  return Array.from(seasons).sort();
}

function filtered(){
  let results = PLANTS.filter(p=>{
    if (selectedPlantFilterId && String(p.id) !== String(selectedPlantFilterId)) return false;
    
    // ─── CATALOG FILTERS ──────────────────────
    // Filter by category
    if(catalogFilters.category!=='All'&&p.cat!==catalogFilters.category) return false;
    
    // Filter by season
    if(catalogFilters.season!=='All'){
      const plantSeasons=p.season.split(';').map(s=>s.trim()).filter(Boolean);
      if(!plantSeasons.includes(catalogFilters.season)) return false;
    }
    
    // Filter by soil type
    if(catalogFilters.soilType!=='All'){
      const plantSoilTypes=p.soil.split(',').map(s=>s.trim()).filter(Boolean);
      if(!plantSoilTypes.includes(catalogFilters.soilType)) return false;
    }
    
    // ─── SEARCH ───────────────────────────────
    const q = searchQ.toLowerCase().trim();
    if(q){
      const searchTokens = q.split(/\s+/).filter(Boolean);
      const searchableText = [
        p.local,
        p.english,
        p.cat,
        normalizeCategoryName(p.cat),
        p.scientific || '',
        ...p.nutrients,
        ...p.benefits,
      ].join(' ').toLowerCase();
      const matchesQuery = searchTokens.every(token => searchableText.includes(token));
      if(!matchesQuery) return false;
    }
    
    // ─── ACTIVE FILTER (from stats bar) ────────
    const matchesFilter = activeFilter==='All'||p.cat===activeFilter;
    return matchesFilter;
  });
  
  // ─── SORTING ──────────────────────────────────
  switch(catalogFilters.sortBy){
    case 'name_desc':
      results.sort((a,b)=>b.english.localeCompare(a.english));
      break;
    case 'season_asc':
      results.sort((a,b)=>a.season.localeCompare(b.season));
      break;
    case 'season_desc':
      results.sort((a,b)=>b.season.localeCompare(a.season));
      break;
    case 'category_asc':
      results.sort((a,b)=>a.cat.localeCompare(b.cat));
      break;
    default: // name_asc
      results.sort((a,b)=>a.english.localeCompare(b.english));
      break;
  }
  
  return results;
}

function buildPlantDropdown(){
  const list = activeFilter==='All' ? PLANTS : PLANTS.filter(p=>p.cat===activeFilter);
  return `<select class="category-dropdown" onchange="selectPlant(this.value)">\n    <option value="">🌿 Select Vegetable</option>\n    ${list.map(p=>`<option value="${p.id}"${selectedPlantFilterId && String(selectedPlantFilterId)===String(p.id)?' selected':''}>${p.english} (${p.local})</option>`).join('')}\n  </select>`;
}

function selectPlant(id){
  if(!id){
    searchQ='';
    selectedPlantFilterId=null;
    updateSearchResults();
    return;
  }
  const plant = PLANTS.find(p => String(p.id) === String(id));
  if(!plant) return;
  activeFilter = plant.cat;
  selectedPlantFilterId=plant.id;
  searchQ='';
  selectedPlant = null;
  currentView = 'catalog';
  render();
}

function isPlantAlreadyAdded(plantId) {
  if (!Array.isArray(MY_PLANT_IDS)) {
    return false;
  }
  return MY_PLANT_IDS.some(id => String(id) === String(plantId));
}

function openPlant(id){
  const targetId = String(id);
  selectedPlant = PLANTS.find(p => String(p.id) === targetId);
  if (!selectedPlant) {
    selectedPlant = PLANTS.find(p => p.id == id);
  }
  currentView = 'detail';
  detailTab = 'info';
  render();
}

// Store the plant being added
let pendingAddPlantId = null;

function openPlantDatePickerModal(plantId) {
  // Find the plant to get its name
  const plant = PLANTS.find(p => p.id == plantId);
  if (!plant) return;

  // Set the pending plant ID
  pendingAddPlantId = plantId;

  // Update modal with plant name
  document.getElementById('datePickerPlantName').textContent = plant.english;

  // Set default date to today and disallow earlier dates
  const today = new Date().toISOString().split('T')[0];
  const plantedDateInput = document.getElementById('plantedDateInput');
  plantedDateInput.value = today;
  plantedDateInput.min = today;

  // Update schedule window text in the modal
  try {
    const scheduleSpan = document.getElementById('datePickerScheduleWindow');
    if (scheduleSpan) {
      const days = computeScheduleDaysFromPlant(plant);
      scheduleSpan.textContent = `${days} days until the estimated harvest window`;
    }
  } catch (e) {
    // ignore errors and keep default
  }

  // Show modal
  document.getElementById('plantDatePickerModal').classList.remove('hidden');
  document.body.style.overflow = 'hidden';
}

function closePlantDatePicker(event) {
  // Only close if clicking on overlay, not content
  if (event && event.target.id !== 'plantDatePickerModal') return;
  
  document.getElementById('plantDatePickerModal').classList.add('hidden');
  document.body.style.overflow = 'auto';
  pendingAddPlantId = null;
}

function switchDetailTab(event, tabName, buttonElement) {
  event.preventDefault();
  detailTab = tabName;
  document.querySelectorAll('.detail-tabs .tips-tab-btn').forEach(btn => btn.classList.remove('active'));
  if (buttonElement) buttonElement.classList.add('active');
  render();
}


function validateDateInput() {
  const dateInput = document.getElementById('plantedDateInput');
  const selectedDate = new Date(dateInput.value);
  const today = new Date();

  // Normalize timestamps to ignore time-of-day differences
  selectedDate.setHours(0, 0, 0, 0);
  today.setHours(0, 0, 0, 0);
  
  if (selectedDate < today) {
    showToast('⚠️ Please select today or a future planting date.', 'error');
    dateInput.value = today.toISOString().split('T')[0];
  }
}

function confirmPlantDate() {
  const plantedDate = document.getElementById('plantedDateInput').value;
  
  if (!plantedDate) {
    showToast('⚠️ Please select a planting date.', 'error');
    return;
  }

  if (!pendingAddPlantId) {
    showToast('⚠️ Error: Plant ID not found.', 'error');
    return;
  }

  addToMyPlantsWithDate(pendingAddPlantId, plantedDate);
}

async function addToMyPlants(plantId) {
  // Open the date picker modal instead of directly adding
  openPlantDatePickerModal(plantId);
}

async function addToMyPlantsWithDate(plantId, plantedDate) {
  const actionButton = document.getElementById('confirmPlantDateBtn') ||
    document.querySelector('#plantDatePickerModal button[onclick*="confirmPlantDate"]');
  window.ActionState?.lock(actionButton, 'Adding...');
  try {
    const response = await fetch(`${MY_PLANTS_ADD_URL}/${plantId}`, {
      method: 'POST',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': CSRF_TOKEN,
      },
      body: JSON.stringify({
        planted_date: plantedDate,
      }),
    });

    const payload = await response.json();
    if (!response.ok) {
      throw new Error(payload.message || 'Unable to add plant.');
    }

    // Close the modal
    closePlantDatePicker();
    
    // Show success notification
    showToast('✔ ' + (payload.message || 'Plant added successfully! 🌱'), 'success');
    
    // Optionally redirect to my-plants after a brief delay
    setTimeout(() => {
      window.location.href = '/my-plants';
    }, 1000);
  } catch (error) {
    window.ActionState?.unlock(actionButton);
    showToast('❌ Error: ' + error.message, 'error');
  }
}

function showView(v,btn){
  currentView=v;selectedPlant=null;
  if(v!=='nutrients')nutriFilter=null;
  document.querySelectorAll('.nav-btn').forEach(b=>b.classList.remove('active'));
  if(btn)btn.classList.add('active');
  render();
}

function showToast(message, type = 'success') {
  const toast = document.getElementById('toast');
  const toastMsg = document.getElementById('toastMsg');
  if (!toast || !toastMsg) {
    console.log(message);
    return;
  }
  toastMsg.textContent = message;
  toast.classList.remove('error', 'success');
  toast.classList.add(type);
  toast.classList.add('show');
  setTimeout(() => toast.classList.remove('show'), 3000);
}

function renderPageHeader(title, subtitle) {
  return `<header class="page-header">
    <div class="page-header__title-row">
      <h1>${escapeHtml(title)}</h1>
    </div>
    ${subtitle ? `<p>${escapeHtml(subtitle)}</p>` : ''}
  </header>`;
}

function renderCatalog(){
  const list=filtered();
    return`<div>\n    ${renderPageHeader('Philippine Plant Catalog', 'Browse ' + PLANTS.length + ' plants across ' + cats().length + ' categories')}\n    <div class="page-container">\n    <div class="stats-bar">\n      <div class="stat-card clickable b-all${activeFilter==='All'?' active':''}" onclick="goFilter('All')"><div class="stat-num">${PLANTS.length}</div><div class="stat-label">🌼 All Plants</div></div>\n      ${cats().map(c=>{const cfg=catCfg[c]||{e:'🌱',b:'b-leafy',l:normalizeCategoryName(c)};const isActive=activeFilter===c;return`<div class="stat-card clickable ${cfg.b}${isActive?' active':''}" onclick="goFilter('${c}')"><div class="stat-num">${PLANTS.filter(p=>p.cat===c).length}</div><div class="stat-label">${cfg.e} ${cfg.l}</div></div>`;}).join('')}\n    </div>\n    <div class="search-filter">\n      <div class="search-box">\n        <span class="search-icon"></span>\n        <input type="text" placeholder="Search plants, nutrients, local names..." oninput="onSearch(this.value)" onkeyup="if(event.key==='Escape'){this.value='';searchQ='';updateSearchResults()}">\n      </div>\n      <select class="category-dropdown" onchange="onCatalogFilterChange('category', this.value)"><option value="All">All Categories</option>${cats().map(c=>`<option value="${c}" ${catalogFilters.category===c?'selected':''}>${c}</option>`).join('')}</select>\n      <select class="category-dropdown" onchange="onCatalogFilterChange('season', this.value)"><option value="All">All Seasons</option>${getUniqueSeasons().map(s=>`<option value="${s}" ${catalogFilters.season===s?'selected':''}>${s}</option>`).join('')}</select>\n      <select class="category-dropdown" onchange="onCatalogFilterChange('soilType', this.value)"><option value="All">All Soil Types</option>${getUniqueSoilTypes().map(st=>`<option value="${st}" ${catalogFilters.soilType===st?'selected':''}>${st}</option>`).join('')}</select>\n      <select class="category-dropdown" onchange="onCatalogFilterChange('sortBy', this.value)"><option value="name_asc" ${catalogFilters.sortBy==='name_asc'?'selected':''}>Name (A-Z)</option><option value="name_desc" ${catalogFilters.sortBy==='name_desc'?'selected':''}>Name (Z-A)</option><option value="season_asc" ${catalogFilters.sortBy==='season_asc'?'selected':''}>Season (Early-Late)</option><option value="season_desc" ${catalogFilters.sortBy==='season_desc'?'selected':''}>Season (Late-Early)</option></select>\n      <button class="reset-filter-btn" onclick="resetCatalogFilters()">✕ Reset Filters</button>\n      </div>\n    </div>\n    <div class="count-label">Showing ${list.length} plants</div>\n    ${list.length===0?'<div class="no-results"><p>No plants found. Try a different search.</p></div>':'<div class="plant-grid">'+list.map(p=>{const cfg=catCfg[p.cat]||{e:'🌱',b:'b-leafy',l:normalizeCategoryName(p.cat)};return`<div class="plant-card ${cfg.b}" onclick="openPlant(\'${p.id}\')"><div class="cat-badge ${cfg.b}">${cfg.e} ${cfg.l}</div><div class="plant-name">${p.english}</div><div class="plant-local">${p.local}</div>${p.scientific?`<div style="font-size:11px;color:var(--text-light);font-style:italic;margin-bottom:4px">${p.scientific}</div>`:''}<div class="meta-row"><span>🌱</span><span>${p.season.split(';')[0]}</span></div><div class="meta-row"><span>🍃</span><span>${p.nutrients.slice(0,3).join(', ')}</span></div><button class="view-btn" onclick="openPlant('${p.id}')">View Care Guide →</button></div>`;}).join('')+'</div>'}\n  </div>`;
}

function renderDetail(){
  const p = selectedPlant;
  if (!p) {
    currentView = 'catalog';
    return renderCatalog();
  }
  const cfg = catCfg[p.cat] || {e:'🌱', l:normalizeCategoryName(p.cat)};
  const steps=(arr)=>arr.map((s,i)=>`<div class="step"><div class="snum">${i+1}</div><div class="stext">${s}</div></div>`).join('');
  const backLabel = window.referrerPage === 'my-plants' ? '← Back to My Plants' : (window.referrerPage === 'planting-recommendation' ? '← Back to Planting Recommendation' : '← Back to Catalog');
  const heroStyle = p.image ? `style="background-image:url('${p.image}')"` : '';
  
  // Growth tips section
  const growthTipsSection = `
    <div class="dcard full">
      <div class="growth-tips-container">
        <div class="tips-header">
          <div class="dcard-title"><span>🌱</span> Growth Tips</div>
        </div>
        
        <div class="tips-tabs">
          <button class="tips-tab-btn active" data-tab="indoor" onclick="switchGrowthTab(event, 'indoor', this)">
            <span class="tab-icon">🏠</span>
            <span class="tab-label">Indoor Growth</span>
          </button>
          <button class="tips-tab-btn" data-tab="outdoor" onclick="switchGrowthTab(event, 'outdoor', this)">
            <span class="tab-icon">🌳</span>
            <span class="tab-label">Outdoor Growth</span>
          </button>
        </div>
        
        <div class="tips-content">
          <div class="tips-panel active" id="indoor-tips-${p.id}">
            ${p.indoor_tips ? `<div class="tips-body">${escapeHtml(p.indoor_tips).replace(/\n/g, '<br>')}</div>` : `<div class="tips-empty"><div class="empty-icon">🏠</div><p class="empty-text">No indoor growth tips available yet.</p></div>`}
          </div>
          
          <div class="tips-panel" id="outdoor-tips-${p.id}">
            ${p.outdoor_tips ? `<div class="tips-body">${escapeHtml(p.outdoor_tips).replace(/\n/g, '<br>')}</div>` : `<div class="tips-empty"><div class="empty-icon">🌳</div><p class="empty-text">No outdoor growth tips available yet.</p></div>`}
          </div>
        </div>
      </div>
    </div>
  `;
  
  return`<div>\n    <div class="back-btn" onclick="backToList()">${backLabel}</div>\n    <div class="detail-hero" ${heroStyle}>\n      <div class="hero-badge">${cfg.e} ${cfg.l}</div>\n      <div class="hero-name">${p.english}</div>\n      <div class="hero-local">${p.local}</div>\n      ${p.scientific?`<div style="font-size:12px;color:rgba(255,255,255,0.5);font-style:italic;margin-bottom:0.5rem">${p.scientific}</div>`:''}\n      <div class="quick-stats">\n        <div class="qs"><div class="qs-label">Best Season</div><div class="qs-val">${p.season.split(';')[0]}</div></div>\n        <div class="qs"><div class="qs-label">Spacing</div><div class="qs-val">${p.spacing}</div></div>\n        <div class="qs"><div class="qs-label">Planting Depth</div><div class="qs-val">${p.depth}</div></div>\n      </div>\n      ${isPlantAlreadyAdded(p.id) ? '' : `<button class="view-btn" onclick="addToMyPlants('${p.id}')">Add to My Plants</button>`}\n    </div>\n
    <div class="detail-grid">\n      <div class="dcard"><div class="dcard-title"><span>💧</span> Watering Guide</div><div class="steps">${steps(p.watering)}</div></div>\n      <div class="dcard"><div class="dcard-title"><span>🌼</span> Fertilization Guide</div><div class="steps">${steps(p.fertilization)}</div></div>\n      <div class="dcard"><div class="dcard-title"><span>✔️</span> Pruning Guide</div><div class="steps">${steps(p.pruning)}</div></div>\n      <div class="dcard"><div class="dcard-title"><span>🐛</span> Pest Control</div><div class="steps">${steps(p.pest)}</div></div>\n      <div class="dcard full"><div class="dcard-title"><span>🌼</span> Harvesting Instructions</div><div class="steps">${steps(p.harvesting)}</div></div>\n      ${growthTipsSection}\n      <div class="dcard full"><div class="dcard-title"><span>⏳</span> Planting Timeline</div><div class="tl-list">${p.timeline.map(t=>`<div class="tl-item"><div class="tl-dot"></div><div class="tl-text">${t}</div></div>`).join('')}</div></div>\n      <div class="dcard"><div class="dcard-title"><span>🥗</span> Key Nutrients</div><div class="ntags">${p.nutrients.map(n=>`<span class="ntag">${n}</span>`).join('')}</div></div>\n      <div class="dcard"><div class="dcard-title"><span>❤️</span> Health Benefits</div><div class="benefits">${p.benefits.map(b=>`<div class="bitem"><div class="bdot"></div><div>${b}</div></div>`).join('')}</div></div>\n      <div class="dcard full"><div class="dcard-title"><span>📋</span> Soil & Planting Information</div>\n        ${p.scientific?`<div class="info-row"><div class="info-label">Scientific Name</div><div class="info-val" style="font-style:italic">${p.scientific}</div></div>`:''}\n        <div class="info-row"><div class="info-label">Soil Type</div><div class="info-val">${p.soil}</div></div>\n        <div class="info-row"><div class="info-label">Best Season</div><div class="info-val">${p.season}</div></div>\n        <div class="info-row"><div class="info-label">Plant Spacing</div><div class="info-val">${p.spacing}</div></div>\n        <div class="info-row"><div class="info-label">Planting Depth</div><div class="info-val">${p.depth}</div></div>\n      </div>\n    </div>\n  </div>`;
}

let nutriFilter=null;

function setNutriFilter(f){
  nutriFilter=(nutriFilter===f)?null:f;
  render();
}



function renderNutrition(){
  const allN={};
  PLANTS.forEach(p=>p.nutrients.forEach(n=>{const k=n.trim();if(!allN[k])allN[k]=[];allN[k].push(p)}));

  const vitCPlants=PLANTS.filter(p=>p.nutrients.some(n=>n.includes('Vitamin C')));
  const ironPlants=PLANTS.filter(p=>p.nutrients.some(n=>n.includes('Iron')));
  const fiberPlants=PLANTS.filter(p=>p.nutrients.some(n=>n.includes('Fiber')));

  // Determine which nutrients/plants to show based on active filter
  let displayEntries;
  let filterLabel='';
  if(nutriFilter==='vitc'){
    displayEntries=Object.entries(allN).filter(([n])=>n.includes('Vitamin C')).sort((a,b)=>b[1].length-a[1].length);
    filterLabel='Showing: Rich in Vitamin C';
  } else if(nutriFilter==='iron'){
    displayEntries=Object.entries(allN).filter(([n])=>n.includes('Iron')).sort((a,b)=>b[1].length-a[1].length);
    filterLabel='Showing: High Iron';
  } else if(nutriFilter==='fiber'){
    displayEntries=Object.entries(allN).filter(([n])=>n.includes('Fiber')).sort((a,b)=>b[1].length-a[1].length);
    filterLabel='Showing: High Fiber';
  } else if(nutriFilter==='all'){
    displayEntries=Object.entries(allN).sort((a,b)=>b[1].length-a[1].length);
    filterLabel='Showing: All Nutrients';
  } else {
    displayEntries=Object.entries(allN).sort((a,b)=>b[1].length-a[1].length).slice(0,14);
  }

  return`<div>\n    ${renderPageHeader('Nutritional Overview', 'Key nutrients found across ' + PLANTS.length + ' Philippine vegetables - click a card to filter')}\n    <div class="page-container">\n    <div class="stats-bar">\n      <div class="stat-card clickable${nutriFilter==='all'?' active':''}" onclick="setNutriFilter('all')">\n        <div class="stat-num">${Object.keys(allN).length}</div>\n        <div class="stat-label">Unique Nutrients</div>\n      </div>\n      <div class="stat-card clickable${nutriFilter==='vitc'?' active':''}" onclick="setNutriFilter('vitc')">\n        <div class="stat-num">${vitCPlants.length}</div>\n        <div class="stat-label">Rich in Vit C</div>\n      </div>\n      <div class="stat-card clickable${nutriFilter==='iron'?' active':''}" onclick="setNutriFilter('iron')">\n        <div class="stat-num">${ironPlants.length}</div>\n        <div class="stat-label">High Iron</div>\n      </div>\n      <div class="stat-card clickable${nutriFilter==='fiber'?' active':''}" onclick="setNutriFilter('fiber')">\n        <div class="stat-num">${fiberPlants.length}</div>\n        <div class="stat-label">High Fiber</div>\n      </div>\n    </div>\n    ${filterLabel?`<div style="font-size:13px;color:var(--green-light);font-weight:500;margin-bottom:1rem;display:flex;align-items:center;gap:8px">\n      <span>${filterLabel}</span>\n      <span onclick="setNutriFilter(null)" style="cursor:pointer;font-size:11px;padding:3px 10px;border-radius:12px;background:var(--green-pale);color:var(--green-dark);border:1px solid var(--border)">✕ Clear filter</span>\n    </div>`:''}\n    <div class="nutri-grid">\n      ${displayEntries.length?displayEntries.map(([n,plants])=>`<div class="dcard">\n        <div class="dcard-title"><span>🥗</span>${n}</div>\n        <div style="font-size:12px;color:var(--text-light);margin-bottom:10px">Found in ${plants.length} plants</div>\n        <div class="ntags">${plants.map(p=>`<span class="ntag" onclick="openPlant('${p.id}')" style="cursor:pointer">${p.local}</span>`).join('')}</div>\n      </div>`).join(''):`<div class="no-results">No nutrients found for this filter.</div>`}\n    </div>\n  </div>`;
}

function backToList(){
  if (window.referrerPage === 'my-plants') {
    window.location.href = '/my-plants';
  } else if (window.referrerPage === 'planting-recommendation') {
    window.location.href = '/planting-recommendation';
  } else {
    selectedPlant=null;currentView='catalog';searchQ='';render();
  }
}

function onCatalogFilterChange(filterType, value){
  if(filterType==='category'){
    catalogFilters.category=value;
  }else if(filterType==='season'){
    catalogFilters.season=value;
  }else if(filterType==='soilType'){
    catalogFilters.soilType=value;
  }else if(filterType==='sortBy'){
    catalogFilters.sortBy=value;
  }
  render();
}

function resetCatalogFilters(){
  catalogFilters={
    category:'All',
    season:'All',
    soilType:'All',
    sortBy:'name_asc'
  };
  searchQ='';
  render();
}

function onSearch(v){
  searchQ=v;
  updateSearchResults();
}
function updateSearchResults(){
  const list=filtered();
  const resultsHtml=list.length===0?'<div class="no-results"><p>No plants found. Try a different search.</p></div>':'<div class="plant-grid">'+list.map(p=>{const cfg=catCfg[p.cat]||{e:'🌱',b:'b-leafy',l:normalizeCategoryName(p.cat)};return`<div class="plant-card ${cfg.b}" onclick="openPlant('${p.id}')"><div class="cat-badge ${cfg.b}">${cfg.e} ${cfg.l}</div><div class="plant-name">${p.english}</div><div class="plant-local">${p.local}</div>${p.scientific?`<div style="font-size:11px;color:var(--text-light);font-style:italic;margin-bottom:4px">${p.scientific}</div>`:''}<div class="meta-row"><span>🌱</span><span>${p.season.split(';')[0]}</span></div><div class="meta-row"><span>🍃</span><span>${p.nutrients.slice(0,3).join(', ')}</span></div><button class="view-btn" onclick="openPlant('${p.id}')">View Care Guide →</button></div>`;}).join('')+'</div>';
  const countLabel=document.querySelector('.count-label');
  const resultsContainer=document.querySelector('.plant-grid')||document.querySelector('.no-results');
  if(countLabel) countLabel.textContent=`Showing ${list.length} plants`;
  if(resultsContainer) resultsContainer.parentElement.removeChild(resultsContainer);
  if(countLabel) countLabel.insertAdjacentHTML('afterend',resultsHtml);
  
  const searchInput=document.querySelector('.search-box input');
  if(searchInput) searchInput.value=searchQ;
  
  document.querySelectorAll('.stat-card').forEach(card=>{
    card.classList.remove('active');
    if((activeFilter==='All'&&card.textContent.includes('All Plants'))||(card.querySelector('.stat-label')&&card.querySelector('.stat-label').textContent.includes(activeFilter))){
      card.classList.add('active');
    }
  });
}
function goFilter(cat){
  activeFilter=cat;
  selectedPlantFilterId=null;
  searchQ='';
  currentView='catalog';
  selectedPlant=null;
  document.querySelectorAll('.nav-btn').forEach((b,i)=>{b.classList.toggle('active',i===0)});
  render();
  const ca=document.getElementById('content-area');
  if(ca) ca.scrollTop=0;
}

function legacyCatalogSidebarToggle(){
  // This function is no longer used - sidebar toggle handled by global sidebar.js
  // const sidebar=document.getElementById('sidebar');
  // const btn=document.getElementById('sidebarToggleFab');
  // const collapsed=sidebar.classList.toggle('sidebar-hidden');
  // btn.innerText = collapsed ? '☀️' : '✔';
  // btn.setAttribute('aria-label', collapsed ? 'Open menu' : 'Close menu');
}

function render(){
  const ca=document.getElementById('content-area');
  if(selectedPlant&&currentView==='detail'){
    ca.innerHTML=renderDetail();
  } else if(currentView==='nutrients'){
    ca.innerHTML=renderNutrition();
  } else {
    ca.innerHTML=renderCatalog();
  }
  ca.scrollTop=0;
}

if (window.initialPlantId) {
  const plantId = window.initialPlantId;
  const plant = PLANTS.find(p => String(p.id) === String(plantId));
  if (plant) {
    selectedPlant = plant;
    currentView = 'detail';
  }
}

render();

// Sidebar toggle functionality - handled by global sidebar.js
// function initSidebarToggle() {
//   const toggleBtn = document.getElementById('sidebarToggle') || document.querySelector('#plantInformationApp .btn-toggle');
//   const sidebar = document.getElementById('sidebar');
  
//   if (!toggleBtn || !sidebar) {
//     console.error('Sidebar or toggle button not found');
//     return;
//   }
  
//   toggleBtn.addEventListener('click', function(e) {
//     e.preventDefault();
//     e.stopPropagation();
//     sidebar.classList.toggle('visible');
//   });
  
//   // Close sidebar when clicking on a nav link
//   document.querySelectorAll('#sidebar .nav-link').forEach(link => {
//     link.addEventListener('click', function() {
//       sidebar.classList.remove('visible');
//     });
//   });
  
//   // Close sidebar when clicking outside of it
//   document.addEventListener('click', function(e) {
//     if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target) && sidebar.classList.contains('visible')) {
//       sidebar.classList.remove('visible');
//     }
//   });
// }

// Run when DOM is ready - sidebar toggle handled by global sidebar.js
// if (document.readyState === 'loading') {
//   document.addEventListener('DOMContentLoaded', initSidebarToggle);
// } else {
//   initSidebarToggle();
// }





