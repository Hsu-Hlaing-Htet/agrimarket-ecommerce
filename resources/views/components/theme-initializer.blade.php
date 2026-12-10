<script>
    (() => {
        const root = document.documentElement;
        const themeColor = document.querySelector('meta[name="theme-color"]');
        const lightColor = root.dataset.themeLightColor || '#F7F6EF';
        const darkColor = root.dataset.themeDarkColor || '#122B1E';

        if (root.dataset.themeScope === 'portal') {
            try {
                const savedTheme = localStorage.getItem(root.dataset.themeStorageKey);
                if (savedTheme === 'light' || savedTheme === 'dark') root.dataset.theme = savedTheme;
            } catch {}
        } else {
            root.dataset.theme = 'light';
        }

        themeColor?.setAttribute('content', root.dataset.theme === 'dark' ? darkColor : lightColor);
    })();
</script>
