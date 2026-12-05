{{-- Live notifications: every ~20 s ask the server for the sidebar numbers and any new items. No websockets needed. --}}
<div id="live-toasts" aria-live="polite" style="position:fixed;right:16px;bottom:16px;z-index:60;display:flex;flex-direction:column;gap:8px;max-width:320px"></div>
<script>
(function () {
    var url = @json(route('notifications.summary', [], false));
    var box = document.getElementById('live-toasts');
    var after = null, failures = 0, timer = null;

    function draw(badges) {
        document.querySelectorAll('[data-nav-badge]').forEach(function (el) {
            var n = parseInt(badges[el.getAttribute('data-nav-badge')] || 0, 10) || 0;
            el.textContent = n > 99 ? '99+' : String(n);
            el.hidden = n < 1;
        });
    }

    function toast(item) {
        var a = document.createElement(item.url && item.url.charAt(0) === '/' ? 'a' : 'div');
        if (a.tagName === 'A') { a.href = item.url; }
        a.setAttribute('role', 'status');
        a.style.cssText = 'display:block;background:#0f2440;color:#fff;border-left:4px solid #ef4444;border-radius:12px;padding:12px 14px;box-shadow:0 10px 25px rgba(0,0,0,.25);text-decoration:none;font:600 13px/1.35 Inter,system-ui,sans-serif';
        var t = document.createElement('div'); t.textContent = item.title; a.appendChild(t);
        if (item.body) { var b = document.createElement('div'); b.textContent = item.body; b.style.cssText = 'font-weight:400;font-size:12px;color:#cbd5e1;margin-top:3px'; a.appendChild(b); }
        box.appendChild(a);
        setTimeout(function () { if (a.parentNode) { a.parentNode.removeChild(a); } }, 8000);
    }

    function poll() {
        if (document.hidden) { return; }
        fetch(url + (after === null ? '' : '?after=' + after), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (r) { return r.ok ? r.json() : Promise.reject(r.status); })
          .then(function (data) {
              failures = 0;
              draw(data.badges || {});
              (data.latest || []).slice(0, 3).forEach(toast);
              after = data.last_id || 0;
          })
          .catch(function () {
              // Signed out or offline: stop quietly after a few tries instead of hammering the server.
              if (++failures >= 3 && timer) { clearInterval(timer); timer = null; }
          });
    }

    poll();
    timer = setInterval(poll, 20000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { poll(); } });
})();
</script>
