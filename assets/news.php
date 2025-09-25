<?php /* Medical News & Inventions page - Care Group */ ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Medical News & Inventions - Care Group</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/php/E-Project/assets/css/styles.css" rel="stylesheet">
</head>
<body>
  <header id="site-navbar"></header>
  <main class="py-4">
    <div class="container">
      <h1 class="h3 mb-4">Medical News & Inventions</h1>

      <div class="row g-3 mb-3">
        <div class="col-12 col-md-6">
          <input id="newsSearch" class="form-control" type="search" placeholder="Search news by title or topic" aria-label="Search news">
        </div>
      </div>

      <div id="newsList" class="row g-3">
        <!-- News items injected by JS -->
      </div>

      <nav>
        <ul id="newsPagination" class="pagination justify-content-center mt-4"></ul>
      </nav>
    </div>
  </main>
  <footer id="site-footer" class="mt-auto"></footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="/php/E-Project/assets/js/components.js"></script>
  <script src="/php/E-Project/assets/js/news.js"></script>
</body>
</html>
