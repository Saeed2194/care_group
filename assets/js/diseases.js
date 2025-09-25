async function fetchJSON(path){
  const res = await fetch(path);
  if(!res.ok) throw new Error('Failed to load '+path);
  return res.json();
}

function diseaseCard(d){
  return `
    <div class="col-12 col-md-6 col-lg-4">
      <div class="card h-100 shadow-sm" role="button" tabindex="0" data-id="${d.id}">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start">
            <h3 class="h5 mb-1">${d.name}</h3>
            <span class="badge text-bg-light border">${d.category}</span>
          </div>
          <p class="text-muted-small">${d.summary}</p>
          <div class="d-flex gap-2 flex-wrap">
            ${d.symptoms.slice(0,3).map(s=>`<span class='badge rounded-pill text-bg-secondary'>${s}</span>`).join('')}
          </div>
        </div>
      </div>
    </div>`;
}

function matchFilters(d, q, cat, sev){
  const text = (d.name+" "+d.summary+" "+d.symptoms.join(" ")).toLowerCase();
  const okQ = !q || text.includes(q);
  const okC = !cat || d.category === cat;
  const okS = !sev || d.severity === sev;
  return okQ && okC && okS;
}

function renderList(list){
  const wrap = document.getElementById('diseaseList');
  wrap.innerHTML = list.map(diseaseCard).join('');
  // Hook up modal open
  wrap.querySelectorAll('.card').forEach(card=>{
    const id = card.getAttribute('data-id');
    card.addEventListener('click', ()=> openModal(id));
    card.addEventListener('keydown', (e)=>{ if(e.key==='Enter') openModal(id); });
  });
}

let ALL_DISEASES = [];

async function openModal(id){
  const d = ALL_DISEASES.find(x=>String(x.id)===String(id));
  if(!d) return;
  const el = document.getElementById('diseaseDetail');
  el.innerHTML = `
    <h3 class="h5">${d.name}</h3>
    <p>${d.summary}</p>
    <h4 class="h6 mt-3">Symptoms</h4>
    <ul>${d.symptoms.map(s=>`<li>${s}</li>`).join('')}</ul>
    <h4 class="h6 mt-3">Prevention</h4>
    <ul>${d.prevention.map(p=>`<li>${p}</li>`).join('')}</ul>
    <h4 class="h6 mt-3">Treatment</h4>
    <ul>${d.treatment.map(t=>`<li>${t}</li>`).join('')}</ul>
  `;
  const modal = new bootstrap.Modal('#diseaseModal');
  modal.show();
}

async function initDiseases(){
  const [searchInput, catSel, sevSel] = [
    document.getElementById('diseaseSearch'),
    document.getElementById('categoryFilter'),
    document.getElementById('severityFilter')
  ];

  const url = new URL(location.href);
  const qParam = (url.searchParams.get('q')||'').toLowerCase();
  if(searchInput) searchInput.value = qParam;

  ALL_DISEASES = await fetchJSON('/php/E-Project/assets/data/diseases.json');

  const apply = ()=>{
    const q = (searchInput?.value||'').toLowerCase();
    const c = catSel?.value || '';
    const s = sevSel?.value || '';
    const filtered = ALL_DISEASES.filter(d=> matchFilters(d, q, c, s));
    renderList(filtered);
  };

  [searchInput, catSel, sevSel].forEach(el=> el && el.addEventListener('input', apply));

  apply();
}

document.addEventListener('DOMContentLoaded', initDiseases);
