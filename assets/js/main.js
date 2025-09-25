// Home page interactions: search, featured diseases, latest news
async function fetchJSON(path){
  const res = await fetch(path);
  if(!res.ok) throw new Error('Failed to load '+path);
  return res.json();
}

function createDiseaseCard(d){
  return `
    <div class="col-12 col-md-6 col-lg-4">
      <div class="card h-100 shadow-sm">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start">
            <h3 class="h5">${d.name}</h3>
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

function createNewsCard(n){
  return `
    <div class="col-12 col-md-6 col-lg-4">
      <div class="card h-100 shadow-sm">
        <div class="card-body d-flex flex-column">
          <span class="badge align-self-start text-bg-dark mb-2">${n.type || 'News'}</span>
          <h3 class="h5">${n.title}</h3>
          <p class="text-muted-small mb-2">${n.summary}</p>
          <div class="mt-auto d-flex justify-content-between align-items-center">
            <span class="text-muted-small">${new Date(n.date).toLocaleDateString()}</span>
            
          </div>
        </div>
      </div>
    </div>`;
}

async function initHome(){
  const diseaseWrap = document.getElementById('featuredDiseases');
  const newsWrap = document.getElementById('latestNews');
  try{
    const [diseases, news] = await Promise.all([
      fetchJSON('/php/E-Project/assets/data/diseases.json'),
      fetchJSON('/php/E-Project/assets/data/news.json')
    ]);
    if(diseaseWrap){
      diseaseWrap.innerHTML = diseases.slice(0,6).map(createDiseaseCard).join('');
    }
    if(newsWrap){
      newsWrap.innerHTML = news.slice(0,6).map(createNewsCard).join('');
    }
  }catch(e){
    console.error(e);
  }

  const input = document.getElementById('globalSearch');
  const btn = document.getElementById('globalSearchBtn');
  if(input && btn){
    const go = ()=>{
      const q = input.value.trim();
      if(q) location.href = `/php/E-Project/assets/diseases.php?q=${encodeURIComponent(q)}`;
    };
    btn.addEventListener('click', go);
    input.addEventListener('keydown', (e)=>{ if(e.key==='Enter') go(); });
  }
}

document.addEventListener('DOMContentLoaded', initHome);
