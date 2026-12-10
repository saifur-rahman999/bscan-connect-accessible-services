const panel = document.getElementById('filters');
if (panel && window.matchMedia('(max-width: 740px)').matches) {
    panel.open = false;
}
