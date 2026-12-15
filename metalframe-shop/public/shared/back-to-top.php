<button type="button" id="backToTop" class="btn position-fixed bottom-0 end-0 m-3 rounded-circle p-0 shadow d-print-none"
        style="width:46px;height:46px;z-index:1020;background:#efc142;color:#211a0e"
        aria-label="Back to top" title="Back to top" hidden>
  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M5 11l7-7 7 7M12 4v16"/>
  </svg>
</button>
<script>
  (function () {
    const button = document.getElementById('backToTop');
    function update() {
      button.hidden = window.scrollY < Math.min(300, window.innerHeight / 2);
    }
    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('pageshow', update);
    window.addEventListener('resize', update);
    button.addEventListener('click', function () {
      document.body.tabIndex = -1;
      document.body.focus({ preventScroll: true });
      window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
    });
    update();
  })();
</script>
