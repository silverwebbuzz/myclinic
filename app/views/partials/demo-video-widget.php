<?php
$showWelcomeDemo = !empty($showWelcomeDemo);
/** Sticky "View a Demo Video" widget for the doctor dashboard. */
$demoEmbed = 'https://www.youtube.com/embed/Hwa2GrNYbqs';
?>
<style>
#demoWidget{display:flex;align-items:center;gap:8px;padding:6px 12px;background:#fff;border:1px solid #d1fae5;border-radius:9999px;cursor:pointer;font-size:.8rem;font-weight:600;color:#065f46;white-space:nowrap}
#demoWidget:hover{background:#ecfdf5}
#demoWidget svg{flex:none}
@media (max-width:480px){#demoWidget span{display:none}}
#demoVideoModal2{position:fixed;inset:0;z-index:1000;display:none;align-items:center;justify-content:center;padding:16px;background:rgba(15,23,42,.65)}
</style>
<button type="button" id="demoWidget" aria-label="View a Demo Video">
    <svg width="26" height="18" viewBox="0 0 28 20" aria-hidden="true"><rect width="28" height="20" rx="5" fill="#FF0000"/><path d="M11 5.5v9l8-4.5z" fill="#fff"/></svg>
    <span>View a Demo</span>
</button>
<div id="demoVideoModal2" role="dialog" aria-modal="true" aria-labelledby="demoVideoTitle2">
    <div style="width:100%;max-width:820px;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 25px 50px -12px rgba(0,0,0,.5)">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 16px;background:linear-gradient(90deg,#059669,#0d9488);color:#fff">
            <h2 id="demoVideoTitle2" style="margin:0;font-size:1.05rem;font-weight:600">View a Demo Video</h2>
            <button type="button" data-demo-close aria-label="Close demo video" style="background:rgba(255,255,255,.18);border:0;color:#fff;width:32px;height:32px;border-radius:9999px;font-size:20px;line-height:1;cursor:pointer">&times;</button>
        </div>
        <p id="demoWelcomeSub" hidden style="margin:0;padding:10px 16px;font-size:.9rem;color:#475569;background:#f8fafc">Watch this quick demo to understand how to use your doctor dashboard.</p>
        <div style="position:relative;padding-top:56.25%;background:#000">
            <iframe id="demoVideoFrame2" title="Demo video" data-src="<?= htmlspecialchars($demoEmbed) ?>?autoplay=1&rel=0" src="about:blank" style="position:absolute;inset:0;width:100%;height:100%;border:0"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
        </div>
        <div id="demoWelcomeFoot" hidden style="padding:10px 16px;text-align:right;background:#fff">
            <button type="button" data-demo-close style="border:1px solid #cbd5e1;background:#fff;color:#334155;padding:6px 14px;border-radius:8px;font-size:.85rem;cursor:pointer">Skip / Watch later</button>
        </div>
    </div>
</div>
<script>
(function () {
    var btn = document.getElementById('demoWidget'), modal = document.getElementById('demoVideoModal2');
    var frame = document.getElementById('demoVideoFrame2'), prev = '', timer = null;
    var welcome = <?= $showWelcomeDemo ? 'true' : 'false' ?>;
    if (welcome) {
        document.getElementById('demoVideoTitle2').textContent = 'Welcome to Your Doctor Portal!';
        document.getElementById('demoWelcomeSub').hidden = false;
        document.getElementById('demoWelcomeFoot').hidden = false;
        timer = setTimeout(open, 5000);
    }
    function onKey(e) { if (e.key === 'Escape') close(); }
    function open() {
        frame.src = frame.getAttribute('data-src'); modal.style.display = 'flex';
        prev = document.body.style.overflow; document.body.style.overflow = 'hidden';
        document.addEventListener('keydown', onKey);
    }
    function close() {
        clearTimeout(timer);
        frame.src = 'about:blank'; modal.style.display = 'none';
        document.body.style.overflow = prev; document.removeEventListener('keydown', onKey);
    }
    var mount = document.getElementById('demoWidgetMount');
    if (mount) mount.appendChild(btn); // show in the top bar
    btn.addEventListener('click', open);
    modal.addEventListener('click', function (e) { if (e.target === modal || e.target.closest('[data-demo-close]')) close(); });
    window.addEventListener('pagehide', function () { clearTimeout(timer); document.removeEventListener('keydown', onKey); });
})();
</script>
