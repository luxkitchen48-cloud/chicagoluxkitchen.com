(function () {
  'use strict';
  var section = document.getElementById('completed-projects');
  var grid = document.getElementById('completed-project-grid');
  if (!section || !grid) return;
  fetch('gallery.php', {headers:{Accept:'application/json'}})
    .then(function (response) { if (!response.ok) throw new Error('Gallery unavailable'); return response.json(); })
    .then(function (projects) {
      if (!Array.isArray(projects) || !projects.length) return;
      projects.forEach(function (project) {
        var id = Number(project.id);
        if (!Number.isSafeInteger(id) || id <= 0 || typeof project.title !== 'string') return;
        var card = document.createElement('article');
        card.className = 'bg-surface-card border border-outline-subtle rounded-xs overflow-hidden';
        var image = document.createElement('img');
        image.src = 'gallery.php?image=' + encodeURIComponent(id);
        image.alt = project.title;
        image.loading = 'lazy';
        image.className = 'w-full aspect-[4/3] object-cover';
        var body = document.createElement('div');
        body.className = 'p-gutter-lg flex flex-col gap-gutter-sm';
        var title = document.createElement('h3');
        title.className = 'font-headline text-headline-sm';
        title.textContent = project.title;
        body.appendChild(title);
        ['location','description'].forEach(function (key) {
          if (typeof project[key] !== 'string' || !project[key].trim()) return;
          var p = document.createElement('p');
          p.className = 'font-body text-body-md text-on-surface-muted';
          p.textContent = project[key];
          body.appendChild(p);
        });
        card.appendChild(image); card.appendChild(body); grid.appendChild(card);
      });
      if (grid.childElementCount) section.hidden = false;
    }).catch(function () { /* Keep the inspiration page usable if the gallery is offline. */ });
})();
