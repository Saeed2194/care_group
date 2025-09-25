<?php /* Index page - Care Group */ ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Care Group - Health Information & News</title>
  <meta name="description" content="Learn about common diseases, their prevention and cures, and read the latest medical news and inventions.">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/styles.css" rel="stylesheet">
</head>
  <body>
  <header id="site-navbar"></header>

  <main>
    <!-- Hero Section -->
    <section class="hero-landing position-relative text-white">
      <div class="hero-bg" role="img" aria-label="Healthcare professionals"></div>
      <div class="hero-overlay"></div>
      <div class="container position-relative">
        <div class="row align-items-end" style="min-height: 56vh;">
          <div class="col-lg-8 py-5">
            <div class="hero-eyebrow mb-2">Healthcare Clinics Partnership Organizations</div>
            <h1 class="display-4 display-md-3 fw-bold hero-title">Our expertise at your service</h1>
            <p class="lead mb-4 hero-sub">Explore diseases, discover prevention strategies, learn about available treatments, and stay updated with the latest medical news and inventions.</p>
            <div class="input-group input-group-lg hero-search shadow-sm">
              <input id="globalSearch" type="search" class="form-control" placeholder="Search diseases, symptoms, cures..." aria-label="Search">
              <button id="globalSearchBtn" class="btn btn-primary" type="button">Search</button>
            </div>
            <p class="small text-white-50 mt-2">Tip: Try "diabetes", "fever", or "vaccination"</p>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <a class="btn btn-outline-light" href="/php/E-Project/assets/diseases.php">Explore Diseases</a>
              <a class="btn btn-outline-light" href="/php/E-Project/assets/preventions.php">Preventions</a>
              <a class="btn btn-outline-light" href="/php/E-Project/assets/cures.php">Cures</a>
              <a class="btn btn-outline-light" href="/php/E-Project/assets/news.php">Latest News</a>
            </div>
          </div>
        </div>

        <!-- Action Cards Row -->
        <div class="row g-3 hero-cards translate-middle-y">
          <div class="col-12 col-md-4">
            <div class="card border-0 h-100 shadow-sm hero-card">
              <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                  <div class="fw-semibold">Our Service Providers</div>
                  <div class="text-muted-small">Find specialists near you</div>
                </div>
                
              </div>
            </div>
          </div>
          <div class="col-12 col-md-4">
            <div class="card border-0 h-100 shadow-sm hero-card">
              <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                  <div class="fw-semibold">Book an Appointment</div>
                  <div class="text-muted-small">Reserve a time slot</div>
                <a href="/php/E-Project/assets/login.php" class="stretched-link" aria-label="Book an Appointment"></a>
                </div>
                
              </div>
            </div>
          </div>
          <div class="col-12 col-md-4">
            <div class="text-decoration-none">
              <div class="card border-0 h-100 shadow hero-card hero-card-accent">
                <div class="card-body">
                  <div class="d-flex justify-content-between align-items-start">
                    <div>
                      <div class="fw-semibold text-white">Have an Emergency?</div>
                      <div class="text-white-50 small mb-2">Emergency Line</div>
                      <div class="h5 m-0 text-white">1-800-900</div>
                    </div>
                    
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="py-5">
      <div class="container">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <h2 class="h3 mb-0">Featured Diseases</h2>
          <a href="/php/E-Project/assets/diseases.php" class="btn btn-sm btn-outline-secondary">View all</a>
        </div>
        <div id="featuredDiseases" class="row g-3">
          <!-- Cards injected by JS -->
        </div>
      </div>
    </section>

    <section class="py-5 bg-light border-top">
      <div class="container">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <h2 class="h3 mb-0">Latest Medical News</h2>
          <a href="/php/E-Project/assets/news.php" class="btn btn-sm btn-outline-secondary">More news</a>
        </div>
        <div id="latestNews" class="row g-3">
          <!-- News injected by JS -->
        </div>
      </div>
    </section>
  </main>

  <footer id="site-footer" class="mt-auto"></footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assets/js/components.js"></script>
  <script src="assets/js/main.js"></script>
</body>
</html>





