(() => {
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const progress = document.createElement('div');
  progress.className = 'site-progress';
  progress.setAttribute('aria-hidden', 'true');
  document.body.appendChild(progress);
  const header = document.querySelector('header');
  let queued = false;
  const updateScroll = () => {
    const max = document.documentElement.scrollHeight - window.innerHeight;
    progress.style.width = (max > 0 ? Math.min(100, (window.scrollY / max) * 100) : 0) + '%';
    if (header) header.classList.toggle('site-scrolled', window.scrollY > 8);
    queued = false;
  };
  window.addEventListener('scroll', () => {
    if (!queued) { queued = true; window.requestAnimationFrame(updateScroll); }
  }, { passive: true });
  updateScroll();
  const screenMode=window.matchMedia('(min-width: 1024px)');
  const closeMenuOnDesktop = () => {
    if(!screenMode.matches)return;
    const toggle=document.getElementById('mobile-menu-toggle');
    const drawer=document.getElementById('mobile-nav');
    if(toggle&&drawer){toggle.setAttribute('aria-expanded','false');drawer.hidden=true;}
  };
  if(screenMode.addEventListener)screenMode.addEventListener('change',closeMenuOnDesktop);

  if (reduceMotion || !('IntersectionObserver' in window)) return;
  const sections = document.querySelectorAll('main section');
  if (!sections.length) return;
  document.documentElement.classList.add('reveal-ready');
  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.08, rootMargin: '0px 0px -32px 0px' });
  sections.forEach((section) => {
    section.setAttribute('data-reveal', '');
    observer.observe(section);
  });
})();