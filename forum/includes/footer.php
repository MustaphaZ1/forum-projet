</div>
<script>
    const button = document.getElementById('theme-toggle');
    if(localStorage.getItem('theme')==='dark'){
        document.body.classList.add('dark-mode');
        button.textContent='☀️';
    } else {
        document.body.classList.remove('dark-mode');
        button.textContent='🌙';
    }
    button.addEventListener('click', () => {
        document.body.classList.toggle('dark-mode');
        if(document.body.classList.contains('dark-mode')){
            localStorage.setItem('theme','dark');
            button.textContent='☀️';
        } else {
            localStorage.setItem('theme','light');
            button.textContent='🌙';
        }
    });
</script>
<div class="mb-4"></div>

<!-- Bannière de consentement aux cookies (Bootstrap) -->
<div id="cookie-banner" class="fixed-bottom bg-dark text-white border-top border-secondary p-3 shadow-lg" style="display: none; z-index: 1050;">
    <div class="container d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
        <p class="mb-0 small">
            Ce forum utilise des cookies de mesure d'audience (Google Analytics) pour analyser le trafic et améliorer votre expérience.
        </p>
        <div class="d-flex gap-2 flex-shrink-0">
            <button id="btn-refuse-cookies" class="btn btn-outline-light btn-sm">Refuser</button>
            <button id="btn-accept-cookies" class="btn btn-primary btn-sm">Accepter</button>
        </div>
    </div>
</div>

<script src="js/crypto_e2e.js"></script>
<script>
    document.getElementById('lien-deconnexion')?.addEventListener('click', async (e) => {
        e.preventDefault();
        const lienHref = e.currentTarget.href;
        if (typeof effacerClePriveeDechiffree === 'function') {
            await effacerClePriveeDechiffree();
        }
        window.location.href = lienHref;
    });

    // Gestion de Google Analytics et du consentement
   function loadGoogleAnalytics() {
        if (document.getElementById('ga-script')) return; // Évite un double chargement

        // 1. On informe l'outil que l'utilisateur a donné son accord
        gtag('consent', 'update', {
            'analytics_storage': 'granted'
        });

        // 2. On charge dynamiquement le script avec la bonne URL et votre ID
        const script = document.createElement('script');
        script.id = 'ga-script';
        script.src = 'https://googletagmanager.com';
        script.async = true;
        document.head.appendChild(script);

        // 3. Configuration finale de GA4
        gtag('js', new Date());
        gtag('config', 'G-T5ZJM6CGXE', {
            'cookie_domain': 'forum-resu.infinityfree.me',
            'cookie_flags': 'SameSite=None;Secure'
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        const consent = localStorage.getItem('cookie_consent');
        const banner = document.getElementById('cookie-banner');

        if (consent === 'accepted') {
            loadGoogleAnalytics();
        } else if (!consent && banner) {
            banner.style.display = 'block';
        }

        document.getElementById('btn-accept-cookies')?.addEventListener('click', () => {
            localStorage.setItem('cookie_consent', 'accepted');
            banner.style.display = 'none';
            loadGoogleAnalytics();
        });

        document.getElementById('btn-refuse-cookies')?.addEventListener('click', () => {
            localStorage.setItem('cookie_consent', 'refused');
            banner.style.display = 'none';
        });
    });
</script>
</body>
</html>