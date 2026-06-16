<?php
// FIVORA footer include
?>
<footer style="background: #0b7285; color: white; padding: 2rem; margin-top: 3rem;">
    <div style="max-width: 1100px; margin: 0 auto; display: flex; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
        <div>
            <h3 style="margin:0;">FIVORA</h3>
            <p style="margin:0.5rem 0 0; color: rgba(255,255,255,0.9);">Unified healthcare workflows — built for care.</p>
        </div>
        <div style="text-align: right; min-width: 200px;">
            <p style="margin:0;">Contact: support@fivora.health</p>
            <p style="margin:0;">Phone: +1-800-FIVORA</p>
        </div>
    </div>
</footer>
<script>
// minimal JS for header interactions
(function(){
    // highlight active menu
    var path = location.pathname || '/';
    document.querySelectorAll('.navbar-menu a').forEach(function(a){
        if (a.getAttribute('href') === path || (path.indexOf('index.php')>-1 && a.getAttribute('href').indexOf('index.php')>-1)) {
            a.classList.add('active');
        }
    });
})();
</script>
