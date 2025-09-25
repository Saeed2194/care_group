async function fetchJSON(path){
  const res = await fetch(path);
  if(!res.ok) throw new Error('Failed to load '+path);
  return res.json();
}

function newsCard(n){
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

function renderPage(items, page, perPage){
  const start = (page-1)*perPage;
  return items.slice(start, start+perPage);
}

function renderPagination(total, page, perPage){
  const pages = Math.ceil(total/perPage);
  const ul = document.getElementById('newsPagination');
  let html = '';
  for(let p=1;p<=pages;p++){
    html += `<li class="page-item ${p===page?'active':''}"><a class="page-link" href="#" data-page="${p}">${p}</a></li>`;
  }
  ul.innerHTML = html;
  ul.querySelectorAll('a').forEach(a=>{
    a.addEventListener('click', (e)=>{
      e.preventDefault();
      const pg = parseInt(a.getAttribute('data-page'),10);
      setPage(pg);
    });
  });
}

let ALL_NEWS = [];
let CURRENT_PAGE = 1;
const PER_PAGE = 9;

function setPage(page){
  CURRENT_PAGE = page;
  const listEl = document.getElementById('newsList');
  const items = renderPage(ALL_NEWS, CURRENT_PAGE, PER_PAGE);
  listEl.innerHTML = items.map(newsCard).join('');
  renderPagination(ALL_NEWS.length, CURRENT_PAGE, PER_PAGE);
}

function applyFilter(){
  const q = (document.getElementById('newsSearch')?.value||'').toLowerCase();
  const filtered = ALL_NEWS_ALL.filter(n=> (n.title+" "+n.summary+" "+(n.type||'')).toLowerCase().includes(q));
  ALL_NEWS = filtered;
  setPage(1);
}

let ALL_NEWS_ALL = [];

async function initNews(){
  ALL_NEWS_ALL = await fetchJSON('/php/E-Project/assets/data/news.json');
  ALL_NEWS = ALL_NEWS_ALL.slice();
  setPage(1);
  const input = document.getElementById('newsSearch');
  if(input) input.addEventListener('input', applyFilter);
}

document.addEventListener('DOMContentLoaded', initNews);
