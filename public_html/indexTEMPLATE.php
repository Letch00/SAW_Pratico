<?php
require __DIR__ . "/../config/validate.php";
$ligacao = new mysqli(
  "localhost",
  "root",
  "",
  "stand_automovel"
);

if ($ligacao->connect_error) {
  die("Erro na ligação à base de dados.");
}

$sql = "SELECT * FROM vehicles";
$resultado = $ligacao->query($sql);

?>

<!-- a filtragem so pode aparecer para quem ta registrado -->
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Autohaus — Premium Car Dealership &amp; Automotive Sales Template</title>
  <meta name="description"
    content="Autohaus is a sleek, modern Bootstrap 5 template for car dealerships: filterable vehicle inventory, a live finance calculator, test-drive booking, and a premium dark showroom design.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="/assets/bootstrap.min.css">
  <link rel="stylesheet" href="/assets/style.css">
</head>

<body>

  <!-- ============ NAVBAR ============ -->
  <header>
    <nav class="ah-nav" aria-label="Primary">
      <div class="container">
        <a class="ah-brand" href="index.html" aria-label="Autohaus home">
          <span class="ah-brand-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none">
              <path
                d="M3 13l2-5.5A2 2 0 0 1 6.9 6h10.2a2 2 0 0 1 1.9 1.5L21 13v5a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-1H6v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5z"
                fill="#fff" />
              <circle cx="7" cy="15" r="1.3" fill="#2f6bff" />
              <circle cx="17" cy="15" r="1.3" fill="#2f6bff" />
            </svg>
          </span>
          Auto<b>haus</b>
        </a>

        <ul class="ah-nav-links ah-nav-desktop" role="list">
          <li><a href="index.html" class="active">Home</a></li>
          <li><a href="inventory.html">Inventory</a></li>
          <li><a href="#finance">Finance</a></li>
          <li><a href="#services">Services</a></li>
          <li><a href="#faq">FAQ</a></li>
        </ul>

        <div class="ah-nav-cta ah-nav-desktop">
          <a href="inventory.html" class="btn btn-ghost btn-sm">Browse inventory</a>
          <a href="/login.php" class="btn btn-ah btn-sm">Iniciar sessão</a>
        </div>

        <button class="ah-burger" aria-label="Open menu" aria-expanded="false" aria-controls="mobileMenu">
          <span></span><span></span><span></span>
        </button>
      </div>
    </nav>

    <div class="ah-overlay" aria-hidden="true"></div>
    <div class="ah-mobile-menu" id="mobileMenu" aria-label="Mobile">
      <a href="index.html">Home</a>
      <a href="inventory.html">Inventory</a>
      <a href="#finance">Finance</a>
      <a href="#services">Services</a>
      <a href="#faq">FAQ</a>
      <hr>
      <a href="inventory.html" class="btn btn-ghost">Browse inventory</a>
      <a href="#book" class="btn btn-ah">Book test drive</a>
    </div>
  </header>


  <!-- ============ HERO ============ -->
  <section class="ah-hero">
    <div class="container">
      <div class="row align-items-center g-5">
        <div class="col-lg-6">
          <h1>Conduza como o <span class="text-blue">Verstappen</span></h1>
          <p class="ah-hero-lead">Hand-inspected new and pre-owned vehicles, transparent pricing, and financing that
            takes minutes — not days. Find your next car at Autohaus.</p>
        </div>

        <div class="col-lg-6">
          <figure class="ah-hero-figure reveal m-0">
            <img src="/assets/images/hero-car.jpg"
              alt="Electric-blue performance sedan photographed three-quarter front inside the Autohaus showroom"
              width="880" height="605" fetchpriority="high">
            <figcaption class="ah-hero-price-tag">
              <span class="l">Featured · 2025 Audi RS e-tron GT</span>
              <span class="n">$104,900</span>
            </figcaption>
          </figure>
        </div>
      </div>

      <!-- Trust stats -->
      <div class="ah-stats reveal" role="list" aria-label="Dealership at a glance">
        <div class="ah-stat" role="listitem">
          <div class="num"><span data-count="480">480</span><span class="suffix">+</span></div>
          <div class="lbl">Veículos em stock</div>
        </div>
        <div class="ah-stat" role="listitem">
          <div class="num"><span data-count="32">32</span></div>
          <div class="lbl">Marcas representadas</div>
        </div>
        <div class="ah-stat" role="listitem">
          <div class="num"><span data-count="21">21</span></div>
          <div class="lbl">Anos em atividade</div>
        </div>
        <div class="ah-stat" role="listitem">
          <div class="num"><span data-count="18500">18500</span><span class="suffix">+</span></div>
          <div class="lbl">Condutores satisfeitos</div>
        </div>
      </div>
    </div>
  </section>

  <!-- ============ INVENTORY ============ -->
  <section class="ah-section" id="inventory">
    <div class="container">
      <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div class="ah-section-head">
          <span class="ah-eyebrow">This week's arrivals</span>
          <h2 class="ah-section-title">Veículos em stock</h2>
        </div>
        <a href="inventory.html" class="btn btn-ghost">Ver todos os veículos</a>
      </div>

      <div class="ah-filter" data-filter-group role="group" aria-label="Filter inventory by type">
        <button class="ah-filter-btn" data-filter="all" aria-pressed="true">All</button>
        <button class="ah-filter-btn" data-filter="New" aria-pressed="false">New</button>
        <button class="ah-filter-btn" data-filter="Used" aria-pressed="false">Used</button>
        <button class="ah-filter-btn" data-filter="Electric" aria-pressed="false">Electric</button>
        <button class="ah-filter-btn" data-filter="SUV" aria-pressed="false">SUV</button>
        <button class="ah-filter-btn" data-filter="Sedan" aria-pressed="false">Sedan</button>
      </div>

      <div class="ah-inv-grid" data-inv-grid>
        <!-- Card 1 -->
        <article class="ah-card reveal" data-category="Used Electric Sedan">
          <div class="ah-card-media" data-lightbox="assets/images/car-01.jpg"
            data-lightbox-alt="2024 Tesla Model 3 Long Range in pearl white, three-quarter front" role="button"
            tabindex="0" aria-label="Enlarge photo of 2024 Tesla Model 3 Long Range">
            <img src="assets/images/car-01.jpg" alt="2024 Tesla Model 3 Long Range in pearl white, three-quarter front"
              width="400" height="300" loading="lazy">
            <span class="ah-badge electric">Electric</span>
            <span class="ah-card-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2">
                <circle cx="11" cy="11" r="7" />
                <path d="M21 21l-4.3-4.3M11 8v6M8 11h6" />
              </svg></span>
          </div>
          <div class="ah-card-body">
            <span class="ah-card-year">2024</span>
            <h3 class="ah-card-title">Tesla Model 3 Long Range</h3>
            <div class="ah-card-price">$42,990 <span class="mo">est. $659/mo · 72 mo</span></div>
            <div class="ah-spec-row">
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M12 20a8 8 0 1 0-8-8" />
                  <path d="M12 12l4-2" />
                </svg>8,120 mi</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M13 2L4 14h6l-1 8 9-12h-6z" />
                </svg>Electric</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="7" cy="7" r="3" />
                  <circle cx="17" cy="17" r="3" />
                  <path d="M7 10v4a3 3 0 0 0 3 3h4" />
                </svg>Automatic</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M5 13l1.5-4A2 2 0 0 1 8.4 8h7.2a2 2 0 0 1 1.9 1.3L19 13v4h-2v-1H7v1H5z" />
                </svg>Sedan</span>
            </div>
            <div class="ah-card-actions">
              <a href="inventory.html" class="btn btn-ghost btn-sm">View</a>
              <a href="#book" class="btn btn-ah btn-sm">Test drive</a>
            </div>
          </div>
        </article>

        <!-- Card 2 -->
        <article class="ah-card reveal reveal-d1" data-category="Used SUV">
          <div class="ah-card-media" data-lightbox="assets/images/car-02.jpg"
            data-lightbox-alt="2023 BMW X5 xDrive40i in metallic grey, three-quarter front" role="button" tabindex="0"
            aria-label="Enlarge photo of 2023 BMW X5">
            <img src="assets/images/car-02.jpg" alt="2023 BMW X5 xDrive40i in metallic grey, three-quarter front" width="400"
              height="300" loading="lazy">
            <span class="ah-badge">Used</span>
            <span class="ah-card-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2">
                <circle cx="11" cy="11" r="7" />
                <path d="M21 21l-4.3-4.3M11 8v6M8 11h6" />
              </svg></span>
          </div>
          <div class="ah-card-body">
            <span class="ah-card-year">2023</span>
            <h3 class="ah-card-title">BMW X5 xDrive40i</h3>
            <div class="ah-card-price">$58,500 <span class="mo">est. $897/mo · 72 mo</span></div>
            <div class="ah-spec-row">
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M12 20a8 8 0 1 0-8-8" />
                  <path d="M12 12l4-2" />
                </svg>19,400 mi</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 3v6h3l-4 12v-6H10z" />
                </svg>Petrol</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="7" cy="7" r="3" />
                  <circle cx="17" cy="17" r="3" />
                  <path d="M7 10v4a3 3 0 0 0 3 3h4" />
                </svg>Automatic</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M4 13l1.6-4.5A2 2 0 0 1 7.5 7h9a2 2 0 0 1 1.9 1.5L20 13v5h-2v-1H6v1H4z" />
                </svg>SUV</span>
            </div>
            <div class="ah-card-actions">
              <a href="inventory.html" class="btn btn-ghost btn-sm">View</a>
              <a href="#book" class="btn btn-ah btn-sm">Test drive</a>
            </div>
          </div>
        </article>

        <!-- Card 3 -->
        <article class="ah-card reveal reveal-d2" data-category="New Electric SUV">
          <div class="ah-card-media" data-lightbox="assets/images/car-03.jpg"
            data-lightbox-alt="2025 Audi Q4 e-tron in Navarra blue, three-quarter front" role="button" tabindex="0"
            aria-label="Enlarge photo of 2025 Audi Q4 e-tron">
            <img src="assets/images/car-03.jpg" alt="2025 Audi Q4 e-tron in Navarra blue, three-quarter front" width="400"
              height="300" loading="lazy">
            <span class="ah-badge new">New</span>
            <span class="ah-card-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2">
                <circle cx="11" cy="11" r="7" />
                <path d="M21 21l-4.3-4.3M11 8v6M8 11h6" />
              </svg></span>
          </div>
          <div class="ah-card-body">
            <span class="ah-card-year">2025</span>
            <h3 class="ah-card-title">Audi Q4 e-tron</h3>
            <div class="ah-card-price">$51,200 <span class="mo">est. $785/mo · 72 mo</span></div>
            <div class="ah-spec-row">
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M12 20a8 8 0 1 0-8-8" />
                  <path d="M12 12l4-2" />
                </svg>320 mi</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M13 2L4 14h6l-1 8 9-12h-6z" />
                </svg>Electric</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="7" cy="7" r="3" />
                  <circle cx="17" cy="17" r="3" />
                  <path d="M7 10v4a3 3 0 0 0 3 3h4" />
                </svg>Automatic</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M4 13l1.6-4.5A2 2 0 0 1 7.5 7h9a2 2 0 0 1 1.9 1.5L20 13v5h-2v-1H6v1H4z" />
                </svg>SUV</span>
            </div>
            <div class="ah-card-actions">
              <a href="inventory.html" class="btn btn-ghost btn-sm">View</a>
              <a href="#book" class="btn btn-ah btn-sm">Test drive</a>
            </div>
          </div>
        </article>

        <!-- Card 4 -->
        <article class="ah-card reveal" data-category="Used Sedan">
          <div class="ah-card-media" data-lightbox="assets/images/car-04.jpg"
            data-lightbox-alt="2022 Mercedes-Benz C 300 in obsidian black, three-quarter front" role="button"
            tabindex="0" aria-label="Enlarge photo of 2022 Mercedes-Benz C 300">
            <img src="assets/images/car-04.jpg" alt="2022 Mercedes-Benz C 300 in obsidian black, three-quarter front" width="400"
              height="300" loading="lazy">
            <span class="ah-badge">Used</span>
            <span class="ah-card-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2">
                <circle cx="11" cy="11" r="7" />
                <path d="M21 21l-4.3-4.3M11 8v6M8 11h6" />
              </svg></span>
          </div>
          <div class="ah-card-body">
            <span class="ah-card-year">2022</span>
            <h3 class="ah-card-title">Mercedes-Benz C 300</h3>
            <div class="ah-card-price">$37,800 <span class="mo">est. $579/mo · 72 mo</span></div>
            <div class="ah-spec-row">
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M12 20a8 8 0 1 0-8-8" />
                  <path d="M12 12l4-2" />
                </svg>28,650 mi</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 3v6h3l-4 12v-6H10z" />
                </svg>Petrol</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="7" cy="7" r="3" />
                  <circle cx="17" cy="17" r="3" />
                  <path d="M7 10v4a3 3 0 0 0 3 3h4" />
                </svg>Automatic</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M5 13l1.5-4A2 2 0 0 1 8.4 8h7.2a2 2 0 0 1 1.9 1.3L19 13v4h-2v-1H7v1H5z" />
                </svg>Sedan</span>
            </div>
            <div class="ah-card-actions">
              <a href="inventory.html" class="btn btn-ghost btn-sm">View</a>
              <a href="#book" class="btn btn-ah btn-sm">Test drive</a>
            </div>
          </div>
        </article>

        <!-- Card 5 -->
        <article class="ah-card reveal reveal-d1" data-category="New Electric SUV">
          <div class="ah-card-media" data-lightbox="assets/images/car-05.jpg"
            data-lightbox-alt="2025 Ford Mustang Mach-E in rapid red, three-quarter front" role="button" tabindex="0"
            aria-label="Enlarge photo of 2025 Ford Mustang Mach-E">
            <img src="assets/images/car-05.jpg" alt="2025 Ford Mustang Mach-E in rapid red, three-quarter front" width="400"
              height="300" loading="lazy">
            <span class="ah-badge new">New</span>
            <span class="ah-card-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2">
                <circle cx="11" cy="11" r="7" />
                <path d="M21 21l-4.3-4.3M11 8v6M8 11h6" />
              </svg></span>
          </div>
          <div class="ah-card-body">
            <span class="ah-card-year">2025</span>
            <h3 class="ah-card-title">Ford Mustang Mach-E</h3>
            <div class="ah-card-price">$46,900 <span class="mo">est. $719/mo · 72 mo</span></div>
            <div class="ah-spec-row">
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M12 20a8 8 0 1 0-8-8" />
                  <path d="M12 12l4-2" />
                </svg>480 mi</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M13 2L4 14h6l-1 8 9-12h-6z" />
                </svg>Electric</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="7" cy="7" r="3" />
                  <circle cx="17" cy="17" r="3" />
                  <path d="M7 10v4a3 3 0 0 0 3 3h4" />
                </svg>Automatic</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M4 13l1.6-4.5A2 2 0 0 1 7.5 7h9a2 2 0 0 1 1.9 1.5L20 13v5h-2v-1H6v1H4z" />
                </svg>SUV</span>
            </div>
            <div class="ah-card-actions">
              <a href="inventory.html" class="btn btn-ghost btn-sm">View</a>
              <a href="#book" class="btn btn-ah btn-sm">Test drive</a>
            </div>
          </div>
        </article>

        <!-- Card 6 -->
        <article class="ah-card reveal reveal-d2" data-category="Used Sedan">
          <div class="ah-card-media" data-lightbox="assets/images/car-06.jpg"
            data-lightbox-alt="2023 Toyota Camry XSE in celestial silver, three-quarter front" role="button"
            tabindex="0" aria-label="Enlarge photo of 2023 Toyota Camry XSE">
            <img src="assets/images/car-06.jpg" alt="2023 Toyota Camry XSE in celestial silver, three-quarter front" width="400"
              height="300" loading="lazy">
            <span class="ah-badge">Used</span>
            <span class="ah-card-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2">
                <circle cx="11" cy="11" r="7" />
                <path d="M21 21l-4.3-4.3M11 8v6M8 11h6" />
              </svg></span>
          </div>
          <div class="ah-card-body">
            <span class="ah-card-year">2023</span>
            <h3 class="ah-card-title">Toyota Camry XSE</h3>
            <div class="ah-card-price">$31,400 <span class="mo">est. $481/mo · 72 mo</span></div>
            <div class="ah-spec-row">
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M12 20a8 8 0 1 0-8-8" />
                  <path d="M12 12l4-2" />
                </svg>22,100 mi</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M13 2L4 14h6l-1 8 9-12h-6z" />
                </svg>Hybrid</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="7" cy="7" r="3" />
                  <circle cx="17" cy="17" r="3" />
                  <path d="M7 10v4a3 3 0 0 0 3 3h4" />
                </svg>Automatic</span>
              <span class="ah-spec"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M5 13l1.5-4A2 2 0 0 1 8.4 8h7.2a2 2 0 0 1 1.9 1.3L19 13v4h-2v-1H7v1H5z" />
                </svg>Sedan</span>
            </div>
            <div class="ah-card-actions">
              <a href="inventory.html" class="btn btn-ghost btn-sm">View</a>
              <a href="#book" class="btn btn-ah btn-sm">Test drive</a>
            </div>
          </div>
        </article>

        <p class="ah-empty" style="display:none">No vehicles match that filter right now. Try another category.</p>
      </div>
    </div>
  </section>


  <!-- ============ WHY BUY FROM US ============ -->
  <section class="ah-section" id="why">
    <div class="container">
      <div class="ah-section-head reveal">
        <span class="ah-eyebrow">The Autohaus difference</span>
        <h2 class="ah-section-title">Why buy from us</h2>
        <p class="ah-section-sub">A dealership built around the way you actually want to buy a car.</p>
      </div>

      <div class="row g-4">
        <div class="col-md-6 col-lg-3">
          <div class="ah-feature reveal">
            <div class="ah-feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z" />
                <path d="M9 12l2 2 4-4" />
              </svg></div>
            <h3>172-point inspection</h3>
            <p>Every certified vehicle is inspected by ASE-master technicians and comes with a free vehicle history
              report.</p>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="ah-feature reveal reveal-d1">
            <div class="ah-feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="6" width="18" height="12" rx="2" />
                <path d="M3 10h18" />
                <circle cx="8" cy="14" r="1.4" />
              </svg></div>
            <h3>Instant financing</h3>
            <p>Get pre-qualified online in under three minutes with a soft credit pull that never affects your score.
            </p>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="ah-feature reveal reveal-d2">
            <div class="ah-feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M4 15l4-8 4 3 4-6 4 5" />
                <path d="M4 19h16" />
              </svg></div>
            <h3>Fair trade-in value</h3>
            <p>Bring your current car for a same-day appraisal and apply the value directly to your next purchase.</p>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="ah-feature reveal reveal-d3">
            <div class="ah-feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z" />
                <path d="M12 8v5" />
                <path d="M12 16h.01" />
              </svg></div>
            <h3>7-day return promise</h3>
            <p>Not the right fit? Return any vehicle within 7 days or 400 miles for a full refund — no questions asked.
            </p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ============ SERVICES ============ -->
  <section class="ah-section bg-charcoal" id="services">
    <div class="container">
      <div class="ah-section-head reveal">
        <span class="ah-eyebrow">Everything under one roof</span>
        <h2 class="ah-section-title">Our services</h2>
        <p class="ah-section-sub">From the first test drive to your 100,000-mile service, we keep you moving.</p>
      </div>

      <div class="row g-4">
        <div class="col-md-6 col-lg-3">
          <div class="ah-service reveal">
            <span class="num">01</span>
            <h3>Sales</h3>
            <p>New and certified pre-owned vehicles across 32 brands, with upfront pricing and no back-office games.</p>
            <ul>
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M20 6L9 17l-5-5" />
                </svg>Home delivery</li>
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M20 6L9 17l-5-5" />
                </svg>Extended test drives</li>
            </ul>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="ah-service reveal reveal-d1">
            <span class="num">02</span>
            <h3>Service Center</h3>
            <p>Factory-trained technicians, genuine parts, and a comfortable lounge with loaner vehicles on request.</p>
            <ul>
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M20 6L9 17l-5-5" />
                </svg>Online booking</li>
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M20 6L9 17l-5-5" />
                </svg>EV-certified bays</li>
            </ul>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="ah-service reveal reveal-d2">
            <span class="num">03</span>
            <h3>Parts</h3>
            <p>OEM and performance parts sourced fast, with fitment help from advisors who actually know cars.</p>
            <ul>
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M20 6L9 17l-5-5" />
                </svg>Next-day ordering</li>
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M20 6L9 17l-5-5" />
                </svg>Accessory fitting</li>
            </ul>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="ah-service reveal reveal-d3">
            <span class="num">04</span>
            <h3>Financing</h3>
            <p>In-house finance desk working with 14 lenders to find the right rate — including first-time and rebuild
              programs.</p>
            <ul>
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M20 6L9 17l-5-5" />
                </svg>Lease &amp; buy</li>
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M20 6L9 17l-5-5" />
                </svg>Gap coverage</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ============ BRANDS ============ -->
  <section class="ah-section" id="brands">
    <div class="container">
      <div class="ah-section-head center reveal">
        <span class="ah-eyebrow center">Brands we stock</span>
        <h2 class="ah-section-title">32 marques, one showroom</h2>
      </div>
      <div class="ah-brands reveal">
        <span class="ah-brand-chip">Tesla</span>
        <span class="ah-brand-chip">BMW</span>
        <span class="ah-brand-chip">Audi</span>
        <span class="ah-brand-chip">Mercedes-Benz</span>
        <span class="ah-brand-chip">Porsche</span>
        <span class="ah-brand-chip">Toyota</span>
        <span class="ah-brand-chip">Ford</span>
        <span class="ah-brand-chip">Volvo</span>
        <span class="ah-brand-chip">Hyundai</span>
        <span class="ah-brand-chip">Kia</span>
        <span class="ah-brand-chip">Lexus</span>
        <span class="ah-brand-chip">Polestar</span>
      </div>
    </div>
  </section>

  <!-- ============ TESTIMONIALS ============ -->
  <section class="ah-section bg-charcoal" id="reviews">
    <div class="container">
      <div class="ah-section-head reveal">
        <span class="ah-eyebrow">4.9 / 5 from 2,300+ reviews</span>
        <h2 class="ah-section-title">Drivers love the experience</h2>
      </div>
      <div class="row g-4">
        <div class="col-md-4">
          <figure class="ah-quote reveal m-0">
            <div class="ah-quote-stars" aria-label="5 out of 5 stars">
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l3 6.5 7 .6-5.3 4.6 1.6 6.8L12 17l-6.9 4 1.6-6.8L1.4 9.1l7-.6z" />
              </svg>
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l3 6.5 7 .6-5.3 4.6 1.6 6.8L12 17l-6.9 4 1.6-6.8L1.4 9.1l7-.6z" />
              </svg>
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l3 6.5 7 .6-5.3 4.6 1.6 6.8L12 17l-6.9 4 1.6-6.8L1.4 9.1l7-.6z" />
              </svg>
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l3 6.5 7 .6-5.3 4.6 1.6 6.8L12 17l-6.9 4 1.6-6.8L1.4 9.1l7-.6z" />
              </svg>
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l3 6.5 7 .6-5.3 4.6 1.6 6.8L12 17l-6.9 4 1.6-6.8L1.4 9.1l7-.6z" />
              </svg>
            </div>
            <blockquote>
              <p>I booked a test drive online at 9pm and drove home in my Q4 e-tron two days later. The finance desk
                beat my bank's rate by a full point. Genuinely the easiest car purchase I've made.</p>
            </blockquote>
            <figcaption class="ah-quote-person">
              <img src="assets/images/person-01.jpg" alt="Portrait of Marcus Feld" width="52" height="52" loading="lazy">
              <span><span class="name d-block">Marcus Feld</span><span class="meta">Audi Q4 e-tron owner</span></span>
            </figcaption>
          </figure>
        </div>
        <div class="col-md-4">
          <figure class="ah-quote reveal reveal-d1 m-0">
            <div class="ah-quote-stars" aria-label="5 out of 5 stars">
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l3 6.5 7 .6-5.3 4.6 1.6 6.8L12 17l-6.9 4 1.6-6.8L1.4 9.1l7-.6z" />
              </svg>
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l3 6.5 7 .6-5.3 4.6 1.6 6.8L12 17l-6.9 4 1.6-6.8L1.4 9.1l7-.6z" />
              </svg>
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l3 6.5 7 .6-5.3 4.6 1.6 6.8L12 17l-6.9 4 1.6-6.8L1.4 9.1l7-.6z" />
              </svg>
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l3 6.5 7 .6-5.3 4.6 1.6 6.8L12 17l-6.9 4 1.6-6.8L1.4 9.1l7-.6z" />
              </svg>
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l3 6.5 7 .6-5.3 4.6 1.6 6.8L12 17l-6.9 4 1.6-6.8L1.4 9.1l7-.6z" />
              </svg>
            </div>
            <blockquote>
              <p>They gave me $2,000 more for my trade-in than the big-box lot down the road, and the whole appraisal
                took twenty minutes. No pressure, no games. I'll be back for my wife's next car.</p>
            </blockquote>
            <figcaption class="ah-quote-person">
              <img src="assets/images/person-02.jpg" alt="Portrait of Priya Nasser" width="52" height="52" loading="lazy">
              <span><span class="name d-block">Priya Nasser</span><span class="meta">BMW X5 owner</span></span>
            </figcaption>
          </figure>
        </div>
        <div class="col-md-4">
          <figure class="ah-quote reveal reveal-d2 m-0">
            <div class="ah-quote-stars" aria-label="5 out of 5 stars">
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l3 6.5 7 .6-5.3 4.6 1.6 6.8L12 17l-6.9 4 1.6-6.8L1.4 9.1l7-.6z" />
              </svg>
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l3 6.5 7 .6-5.3 4.6 1.6 6.8L12 17l-6.9 4 1.6-6.8L1.4 9.1l7-.6z" />
              </svg>
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l3 6.5 7 .6-5.3 4.6 1.6 6.8L12 17l-6.9 4 1.6-6.8L1.4 9.1l7-.6z" />
              </svg>
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l3 6.5 7 .6-5.3 4.6 1.6 6.8L12 17l-6.9 4 1.6-6.8L1.4 9.1l7-.6z" />
              </svg>
              <svg viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l3 6.5 7 .6-5.3 4.6 1.6 6.8L12 17l-6.9 4 1.6-6.8L1.4 9.1l7-.6z" />
              </svg>
            </div>
            <blockquote>
              <p>First-time buyer with thin credit and every other dealer turned me away. Autohaus got me approved on a
                certified Camry with a payment I could actually afford. Their service team is just as good.</p>
            </blockquote>
            <figcaption class="ah-quote-person">
              <img src="assets/images/person-03.jpg" alt="Portrait of Devon Clarke" width="52" height="52" loading="lazy">
              <span><span class="name d-block">Devon Clarke</span><span class="meta">Toyota Camry owner</span></span>
            </figcaption>
          </figure>
        </div>
      </div>
    </div>
  </section>

  <!-- ============ BOOK TEST DRIVE ============ -->
  <section class="ah-section" id="book">
    <div class="container">
      <div class="ah-booking reveal">
        <div class="row g-5">
          <div class="col-lg-7">
            <span class="ah-eyebrow">Experimente</span>
            <h2 class="ah-section-title mb-4">Marcar um test drive</h2>
            <form data-booking-form novalidate>
              <div class="row">
                <div class="col-md-6">
                  <div class="ah-form-group">
                    <label for="b-name">Nome completo</label>
                    <input class="ah-form-control" type="text" id="b-name" name="name" required autocomplete="name"
                      placeholder="Alex Rivera">
                    <span class="ah-error">Insira o nome.</span>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="ah-form-group">
                    <label for="b-email">Email</label>
                    <input class="ah-form-control" type="email" id="b-email" name="email" required autocomplete="email"
                      placeholder="you@email.com">
                    <span class="ah-error">Insira um endereço de email válido.</span>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="ah-form-group">
                    <label for="b-phone">Phone</label>
                    <input class="ah-form-control" type="tel" id="b-phone" name="phone" required autocomplete="tel"
                      placeholder="(512) 555-0182">
                    <span class="ah-error">Insira um número de telefone válido.</span>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="ah-form-group">
                    <label for="b-vehicle">Vehicle of interest</label>
                    <select class="ah-form-control" id="b-vehicle" name="vehicle" required>
                      <option value="">Choose a model</option>
                      <option>Tesla Model 3 Long Range</option>
                      <option>BMW X5 xDrive40i</option>
                      <option>Audi Q4 e-tron</option>
                      <option>Mercedes-Benz C 300</option>
                      <option>Ford Mustang Mach-E</option>
                      <option>Toyota Camry XSE</option>
                      <option>Something else</option>
                    </select>
                    <span class="ah-error">Please pick a vehicle.</span>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="ah-form-group">
                    <label for="b-date">Preferred date</label>
                    <input class="ah-form-control" type="date" id="b-date" name="date" required>
                    <span class="ah-error">Insira uma data válida.</span>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="ah-form-group">
                    <label for="b-time">ALTERAR ISTO PARA METER HORAS CERTAS</label>
                    <select class="ah-form-control" id="b-time" name="time" required>
                      <option value="">ALTERAR ISTO PARA METER HORAS CERTAS</option>
                      <option>Morning (9am – 12pm)</option>
                      <option>Afternoon (12pm – 4pm)</option>
                      <option>Evening (4pm – 7pm)</option>
                    </select>
                    <span class="ah-error">Choose a time.</span>
                  </div>
                </div>
              </div>
              <button class="btn btn-ah btn-lg" type="submit">Confirmar marcação</button>
              <div class="ah-form-success">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
                  <circle cx="12" cy="12" r="10" />
                  <path d="M8 12l3 3 5-6" />
                </svg>
                Thanks! A product specialist will confirm your test drive within one business hour.
              </div>
            </form>
          </div>


        </div>
      </div>
    </div>
  </section>

  <!-- ============ FAQ ============ -->
  <section class="ah-section bg-charcoal" id="faq">
    <div class="container">
      <div class="ah-section-head center reveal">
        <span class="ah-eyebrow center">Good to know</span>
        <h2 class="ah-section-title">Frequently asked questions</h2>
      </div>
      <div class="ah-faq mx-auto reveal" style="max-width:820px" id="faqAccordion">
        <div class="accordion-item">
          <h3 class="accordion-header" id="faq-h1">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-1"
              aria-expanded="false" aria-controls="faq-1">Do I need an appointment to visit the showroom?</button>
          </h3>
          <div id="faq-1" class="accordion-collapse collapse" aria-labelledby="faq-h1" data-bs-parent="#faqAccordion">
            <div class="accordion-body">Walk-ins are always welcome during opening hours. That said, booking a test
              drive online guarantees the exact vehicle is charged, cleaned, and waiting when you arrive, and it lets us
              pair you with a specialist who knows that model inside out.</div>
          </div>
        </div>
        <div class="accordion-item">
          <h3 class="accordion-header" id="faq-h2">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-2"
              aria-expanded="false" aria-controls="faq-2">How does financing work, and will it affect my
              credit?</button>
          </h3>
          <div id="faq-2" class="accordion-collapse collapse" aria-labelledby="faq-h2" data-bs-parent="#faqAccordion">
            <div class="accordion-body">Getting pre-qualified uses a soft credit inquiry that never impacts your score.
              We work with 14 lenders — including credit unions and first-time-buyer programs — to find your rate. A
              hard inquiry only happens once you choose a lender and formally accept an offer.</div>
          </div>
        </div>
        <div class="accordion-item">
          <h3 class="accordion-header" id="faq-h3">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-3"
              aria-expanded="false" aria-controls="faq-3">Can I trade in my current vehicle?</button>
          </h3>
          <div id="faq-3" class="accordion-collapse collapse" aria-labelledby="faq-h3" data-bs-parent="#faqAccordion">
            <div class="accordion-body">Absolutely. Bring your car for a free same-day appraisal, or start online and
              we'll give you a firm written offer. If you buy from us, the trade value comes straight off your new
              vehicle's price — and it can lower the sales tax you owe in most states.</div>
          </div>
        </div>
        <div class="accordion-item">
          <h3 class="accordion-header" id="faq-h4">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-4"
              aria-expanded="false" aria-controls="faq-4">What does "certified" actually mean here?</button>
          </h3>
          <div id="faq-4" class="accordion-collapse collapse" aria-labelledby="faq-h4" data-bs-parent="#faqAccordion">
            <div class="accordion-body">Certified vehicles pass our 172-point mechanical and cosmetic inspection
              performed by ASE-master technicians, include a free vehicle history report, and come with a limited
              powertrain warranty. Anything that doesn't meet the standard is reconditioned first or never listed as
              certified.</div>
          </div>
        </div>
        <div class="accordion-item">
          <h3 class="accordion-header" id="faq-h5">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-5"
              aria-expanded="false" aria-controls="faq-5">Is there really a 7-day return policy?</button>
          </h3>
          <div id="faq-5" class="accordion-collapse collapse" aria-labelledby="faq-h5" data-bs-parent="#faqAccordion">
            <div class="accordion-body">Yes. If the car isn't right for you, return it within 7 days or 400 miles
              (whichever comes first) in the same condition for a full refund. It's our way of making sure you never
              feel rushed into a decision on the showroom floor.</div>
          </div>
        </div>
        <div class="accordion-item">
          <h3 class="accordion-header" id="faq-h6">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-6"
              aria-expanded="false" aria-controls="faq-6">Do you sell and service electric vehicles?</button>
          </h3>
          <div id="faq-6" class="accordion-collapse collapse" aria-labelledby="faq-h6" data-bs-parent="#faqAccordion">
            <div class="accordion-body">We do. A large share of our inventory is electric or hybrid, and our service
              center has EV-certified bays and technicians trained on high-voltage systems. We'll also walk you through
              home charging options and available tax incentives before you buy.</div>
          </div>
        </div>
        <div class="accordion-item">
          <h3 class="accordion-header" id="faq-h7">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-7"
              aria-expanded="false" aria-controls="faq-7">Can I complete the purchase online?</button>
          </h3>
          <div id="faq-7" class="accordion-collapse collapse" aria-labelledby="faq-h7" data-bs-parent="#faqAccordion">
            <div class="accordion-body">You can handle nearly everything remotely — reserve the vehicle, get financing,
              value your trade, and e-sign paperwork. We'll then either deliver the car to your door within 100 miles or
              have it ready for a quick handover at the showroom.</div>
          </div>
        </div>
        <div class="accordion-item">
          <h3 class="accordion-header" id="faq-h8">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-8"
              aria-expanded="false" aria-controls="faq-8">What warranty coverage is available?</button>
          </h3>
          <div id="faq-8" class="accordion-collapse collapse" aria-labelledby="faq-h8" data-bs-parent="#faqAccordion">
            <div class="accordion-body">New cars carry the full manufacturer warranty, and certified pre-owned vehicles
              include a limited powertrain warranty from purchase. We also offer optional extended service contracts and
              gap coverage, which our finance team can price alongside your monthly payment.</div>
          </div>
        </div>
      </div>
    </div>
  </section>


  <!-- ============ FOOTER ============ -->
  <footer class="ah-footer">
    <div class="container">
      <div class="row g-4">
        <div class="col-lg-4">
          <a class="ah-brand mb-3" href="index.html" aria-label="Autohaus home">
            <span class="ah-brand-mark" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none">
                <path
                  d="M3 13l2-5.5A2 2 0 0 1 6.9 6h10.2a2 2 0 0 1 1.9 1.5L21 13v5a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-1H6v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5z"
                  fill="#fff" />
                <circle cx="7" cy="15" r="1.3" fill="#2f6bff" />
                <circle cx="17" cy="15" r="1.3" fill="#2f6bff" />
              </svg>
            </span>
            Auto<b>haus</b>
          </a>
          <p>The modern way to buy, finance, and service your next vehicle. Straight pricing, certified cars, and a team
            that treats you like a driver — not a deal.</p>
          <p class="mb-1"><strong style="color:var(--ah-white)">1420 Grand Avenue, Austin, TX 78701</strong></p>
          <p><a href="tel:+15125550182">(512) 555-0182</a> · <a
              href="mailto:hello@autohaus.example">hello@autohaus.example</a></p>
        </div>

        <div class="col-6 col-lg-2">
          <h5>Explore</h5>
          <a href="inventory.html">Inventory</a><br>
          <a href="#finance">Finance</a><br>
          <a href="#services">Services</a><br>
          <a href="#book">Book test drive</a><br>
          <a href="#faq">FAQ</a>
        </div>

        <div class="col-6 col-lg-3">
          <h5>Showroom hours</h5>
          <ul class="ah-hours">
            <li><span>Mon – Fri</span><span>9:00 – 19:00</span></li>
            <li><span>Saturday</span><span>9:00 – 17:00</span></li>
            <li><span>Sunday</span><span>11:00 – 16:00</span></li>
            <li class="closed"><span>Public holidays</span><span>Closed</span></li>
          </ul>
        </div>

        <div class="col-lg-3">
          <h5>Find us</h5>
          <div class="ah-map">
            <img src="assets/images/map.jpg" alt="Map showing the Autohaus showroom on Grand Avenue in downtown Austin"
              width="400" height="200" loading="lazy">
            <span class="ah-map-pin" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor">
                <path
                  d="M12 2a7 7 0 0 0-7 7c0 5 7 13 7 13s7-8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z" />
              </svg></span>
          </div>
        </div>
      </div>

      <div class="ah-footer-bottom">
        <p class="m-0">&copy; 2026 Autohaus Motors. All rights reserved. Built with Bootstrap 5.</p>
        <div class="ah-social">
          <a href="#" aria-label="Autohaus on Instagram"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="2">
              <rect x="3" y="3" width="18" height="18" rx="5" />
              <circle cx="12" cy="12" r="4" />
              <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none" />
            </svg></a>
          <a href="#" aria-label="Autohaus on Facebook"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="2">
              <path d="M15 3h-3a4 4 0 0 0-4 4v3H5v4h3v7h4v-7h3l1-4h-4V7a1 1 0 0 1 1-1h3z" />
            </svg></a>
          <a href="#" aria-label="Autohaus on YouTube"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
              stroke-width="2">
              <rect x="2" y="5" width="20" height="14" rx="4" />
              <path d="M10 9l5 3-5 3z" fill="currentColor" />
            </svg></a>
          <a href="#" aria-label="Autohaus on X"><svg viewBox="0 0 24 24" fill="currentColor">
              <path d="M18 3h3l-7 8 8 10h-6l-5-6-5 6H3l7-9L3 3h6l4 5z" />
            </svg></a>
        </div>
      </div>
    </div>
  </footer>

  <!-- ============ LIGHTBOX ============ -->
  <div class="ah-lightbox" role="dialog" aria-modal="true" aria-label="Vehicle photo">
    <button class="ah-lightbox-close" aria-label="Close photo"><svg viewBox="0 0 24 24" fill="none"
        stroke="currentColor" stroke-width="2">
        <path d="M6 6l12 12M18 6L6 18" />
      </svg></button>
    <img src="" alt="">
    <span class="ah-lightbox-caption"></span>
  </div>

  <script src="js/vendor/bootstrap.bundle.min.js"></script>
</body>

</html>