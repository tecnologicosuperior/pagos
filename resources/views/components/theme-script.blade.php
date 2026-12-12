{{-- Applies the theme before first paint to avoid a light flash. Keep in sync with the theme block in resources/js/app.js --}}
<script>
    (() => {
        let stored = null;
        try { stored = localStorage.getItem('PagosTheme'); } catch {}
        if (stored === 'enabled') stored = 'dark';
        const theme = stored === 'dark' || stored === 'light'
            ? stored
            : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-bs-theme', theme);
    })();
</script>