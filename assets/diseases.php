<?php /* Diseases page - Care Group */ ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Diseases - Care Group</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/php/E-Project/assets/css/styles.css" rel="stylesheet">
</head>
<body>
  <header id="site-navbar"></header>
  <main class="py-4">
    <div class="container">
      <h1 class="h3 mb-4">Diseases</h1>

      <div class="row g-3 mb-3">
        <div class="col-12 col-lg-3">
          <input id="diseaseSearch" class="form-control" type="search" placeholder="Search by name or symptom" aria-label="Search diseases">
        </div>
        <div class="col-6 col-lg-3">
          <select id="categoryFilter" class="form-select" aria-label="Filter by category">
            <option value="">All categories</option>
            <option>Infectious</option>
            <option>Chronic</option>
            <option>Genetic</option>
            <option>Autoimmune</option>
          </select>
        </div>
        <div class="col-6 col-lg-3">
          <select id="severityFilter" class="form-select" aria-label="Filter by severity">
            <option value="">Any severity</option>
            <option>Mild</option>
            <option>Moderate</option>
            <option>Severe</option>
          </select>
        </div>
      </div>

      <div id="diseaseList" class="row g-3">
        <!-- Disease cards injected by JS -->
      </div>
    </div>

    <!-- Detail Modal -->
    <div class="modal fade" id="diseaseModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="diseaseModalLabel">Disease Details</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div id="diseaseDetail"></div>
          </div>
        </div>
      </div>
    </div>
  </main>
  <footer id="site-footer"></footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="/php/E-Project/assets/js/components.js"></script>
  <script src="/php/E-Project/assets/js/diseases.js"></script>
</body>
</html>
