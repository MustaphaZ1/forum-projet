</div>
<script>
    const button =
    document.getElementById('theme-toggle');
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
    <script>
    document.getElementById('lien-deconnexion')?.addEventListener('click', async (e) => {
    e.preventDefault();
    const lienHref = e.currentTarget.href; // capturé AVANT le await
    if (typeof effacerClePriveeDechiffree === 'function') {
        await effacerClePriveeDechiffree();
    }
    window.location.href = lienHref;
});
    </script>
</body>
</html>