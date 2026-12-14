(() => {
  const { idle, csrf } = document.currentScript.dataset;
  let lastActivity = Date.now();
  let timer;

  function schedule(seconds) {
    clearTimeout(timer);
    timer = setTimeout(() => check(false), (seconds + 1) * 1000);
  }

  async function check(active) {
    try {
      const options = active ? { method: 'POST', body: new URLSearchParams({ csrf }) } : {};
      const response = await fetch('customer-session.php', options);
      if (response.status === 401 || response.status === 403) {
        location.replace('login.php');
        return;
      }
      if (!response.ok) throw new Error();
      schedule(await response.json());
    } catch {
      schedule(15);
    }
  }

  // Keep a long crop or address edit active without sending a request per keystroke.
  function activity(event) {
    if (!event.isTrusted || Date.now() - lastActivity < 30000) return;
    lastActivity = Date.now();
    check(true);
  }
  for (const event of ['pointerdown', 'keydown', 'input', 'wheel']) {
    document.addEventListener(event, activity, { passive: true });
  }
  window.addEventListener('pageshow', event => {
    if (event.persisted) location.reload();
  });
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) check(false);
  });
  schedule(Number(idle));
})();
