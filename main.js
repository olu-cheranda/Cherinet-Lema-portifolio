// 1. Mobile menu
const menuBtn = document.getElementById('menuBtn');
const nav = document.getElementById('nav');

menuBtn.addEventListener('click', () => {
  setMenu(!nav.classList.contains('open'));
});

nav.querySelectorAll('a').forEach(link => {
  link.addEventListener('click', () => setMenu(false));
});

function setMenu(open) {
  menuBtn.classList.toggle('open', open);
  nav.classList.toggle('open', open);
  menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  menuBtn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
  document.body.style.overflow = open ? 'hidden' : '';
}

document.addEventListener('keydown', event => {
  if (event.key === 'Escape' && nav.classList.contains('open')) setMenu(false);
});

window.addEventListener('resize', () => {
  if (window.innerWidth > 800 && nav.classList.contains('open')) setMenu(false);
});

// 2. Header changes style after scrolling
const header = document.getElementById('header');
function onScroll() {
  header.classList.toggle('scrolled', window.scrollY > 60);
}
window.addEventListener('scroll', onScroll);
onScroll();

// 3. Homepage hero background rotates every five seconds
const heroSlider = document.getElementById('heroSlider');

if (heroSlider) {
  const slides = [...heroSlider.querySelectorAll('.hero-slide')];
  const dots = [...heroSlider.querySelectorAll('[data-slide]')];
  const duration = Number(heroSlider.dataset.slideDuration) || 5000;
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const slideCounter = heroSlider.querySelector('.hero-slide-current');
  let activeIndex = 0;
  let timer;

  function showSlide(index) {
    if (!slides.length) return;
    activeIndex = (index + slides.length) % slides.length;
    slides.forEach((slide, i) => {
      slide.classList.toggle('is-active', i === activeIndex);
      slide.setAttribute('aria-hidden', i === activeIndex ? 'false' : 'true');
    });
    dots.forEach((dot, i) => {
      if (i === activeIndex) dot.setAttribute('aria-current', 'true');
      else dot.removeAttribute('aria-current');
    });
    if (slideCounter) {
      slideCounter.textContent = String(activeIndex + 1).padStart(2, '0');
    }
  }

  function stopTimer() {
    if (timer) window.clearInterval(timer);
    timer = undefined;
  }

  function startTimer() {
    stopTimer();
    if (slides.length > 1 && !reduceMotion) {
      timer = window.setInterval(() => showSlide(activeIndex + 1), duration);
    }
  }

  dots.forEach(dot => dot.addEventListener('click', () => {
    showSlide(Number(dot.dataset.slide));
    startTimer();
  }));

  heroSlider.addEventListener('keydown', event => {
    if (event.key === 'ArrowRight') {
      event.preventDefault();
      showSlide(activeIndex + 1);
      startTimer();
    }
    if (event.key === 'ArrowLeft') {
      event.preventDefault();
      showSlide(activeIndex - 1);
      startTimer();
    }
  });

  heroSlider.addEventListener('mouseenter', stopTimer);
  heroSlider.addEventListener('mouseleave', startTimer);
  heroSlider.addEventListener('focusin', stopTimer);
  heroSlider.addEventListener('focusout', startTimer);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) stopTimer();
    else startTimer();
  });

  slides.forEach(slide => {
    const match = slide.style.backgroundImage.match(/url\(["']?(.*?)["']?\)/);
    if (match) {
      const preload = new Image();
      preload.src = match[1];
    }
  });

  showSlide(0);
  startTimer();
}

// 4. Elements fade in when they appear on screen
const observer = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.classList.add('visible');
      observer.unobserve(entry.target);
    }
  });
}, { threshold: 0.15 });

document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

// 4b. Animate studio statistics once when they enter view
const counters = [...document.querySelectorAll('[data-count]')];

if (counters.length) {
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function animateCounter(element) {
    const target = Number(element.dataset.count);
    const suffix = element.dataset.countSuffix || '';
    const pad = Number(element.dataset.countPad) || 0;
    if (reduceMotion) {
      element.textContent = String(target).padStart(pad, '0') + suffix;
      return;
    }

    const duration = 900;
    const start = performance.now();
    function tick(now) {
      const progress = Math.min((now - start) / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);
      const value = Math.round(target * eased);
      element.textContent = String(value).padStart(pad, '0') + suffix;
      if (progress < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  }

  const counterObserver = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      animateCounter(entry.target);
      counterObserver.unobserve(entry.target);
    });
  }, { threshold: 0.55 });

  counters.forEach(counter => counterObserver.observe(counter));
}

// 5. Write the atelier intro one character at a time
const typewriters = [...document.querySelectorAll('[data-typewriter]')];

if (typewriters.length) {
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  async function writeText(element, text, delay = 32) {
    element.textContent = '';
    element.classList.add('is-writing');

    for (let i = 0; i < text.length; i++) {
      element.textContent += text[i];
      const pause = /[,.]/.test(text[i]) ? delay * 5 : delay;
      await new Promise(resolve => window.setTimeout(resolve, pause));
    }

    element.classList.remove('is-writing');
  }

  const typewriterObserver = new IntersectionObserver(entries => {
    if (!entries.some(entry => entry.isIntersecting)) return;
    typewriters.forEach(element => typewriterObserver.unobserve(element));

    if (reduceMotion) {
      typewriters.forEach(element => {
        element.textContent = element.dataset.typewriter;
      });
      return;
    }

    (async () => {
      for (const element of typewriters) {
        await writeText(element, element.dataset.typewriter);
      }
    })();
  }, { threshold: 0.35 });

  typewriters.forEach(element => typewriterObserver.observe(element));
}

// 6. Project filter (projects page)
const filterBtns = document.querySelectorAll('.filter-btn');
const filterCards = document.querySelectorAll('.card[data-category]');
const emptyMsg = document.getElementById('emptyMsg');

function applyFilter(cat) {
  let shown = 0;
  filterCards.forEach(card => {
    const match = cat === 'all' || card.dataset.category === cat;
    card.classList.toggle('is-hidden', !match);
    if (match) shown++;
  });
  filterBtns.forEach(b => b.classList.toggle('active', b.dataset.filter === cat));
  if (emptyMsg) emptyMsg.hidden = shown > 0;
}

filterBtns.forEach(btn => btn.addEventListener('click', () => {
  applyFilter(btn.dataset.filter);
  history.replaceState(null, '', btn.dataset.filter === 'all' ? location.pathname : '?cat=' + btn.dataset.filter);
}));

// Open a category directly: projects.php?cat=architecture
if (filterBtns.length) {
  const cat = new URLSearchParams(location.search).get('cat');
  if (cat) applyFilter(cat);
}

// 7. Lightbox (project detail page)
const lbLinks = [...document.querySelectorAll('[data-lightbox]')];

if (lbLinks.length) {
  const box = document.createElement('div');
  box.className = 'lightbox';
  box.innerHTML = `
    <span class="lb-count"></span>
    <button class="lb-close" aria-label="Close">&times;</button>
    <button class="lb-prev" aria-label="Previous">&#8249;</button>
    <img alt="">
    <button class="lb-next" aria-label="Next">&#8250;</button>
    <p class="lb-caption"></p>`;
  document.body.appendChild(box);

  const lbImg = box.querySelector('img');
  const lbCap = box.querySelector('.lb-caption');
  const lbCount = box.querySelector('.lb-count');
  let index = 0;

  function show(i) {
    index = (i + lbLinks.length) % lbLinks.length;
    lbImg.src = lbLinks[index].href;
    lbCap.textContent = lbLinks[index].dataset.caption || '';
    lbCount.textContent = (index + 1) + ' / ' + lbLinks.length;
  }
  function open(i) { show(i); box.classList.add('open'); document.body.style.overflow = 'hidden'; }
  function close() { box.classList.remove('open'); document.body.style.overflow = ''; }

  lbLinks.forEach((link, i) => link.addEventListener('click', e => { e.preventDefault(); open(i); }));
  box.querySelector('.lb-close').addEventListener('click', close);
  box.querySelector('.lb-prev').addEventListener('click', () => show(index - 1));
  box.querySelector('.lb-next').addEventListener('click', () => show(index + 1));
  box.addEventListener('click', e => { if (e.target === box) close(); });

  document.addEventListener('keydown', e => {
    if (!box.classList.contains('open')) return;
    if (e.key === 'Escape') close();
    if (e.key === 'ArrowLeft') show(index - 1);
    if (e.key === 'ArrowRight') show(index + 1);
  });
}