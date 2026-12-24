(() => {
    const storageKey = 'mala-patiphan-theme';
    const validThemes = ['light', 'dark'];
    const root = document.documentElement;
    const themeButtons = document.querySelectorAll('[data-theme-choice]');

    const applyTheme = (theme) => {
        if (!validThemes.includes(theme)) {
            return;
        }

        root.dataset.theme = theme;
        themeButtons.forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.themeChoice === theme));
        });
    };

    try {
        const savedTheme = window.localStorage.getItem(storageKey);
        applyTheme(validThemes.includes(savedTheme) ? savedTheme : 'light');
    } catch (error) {
        console.warn('Unable to load the saved color theme.', error);
        applyTheme('light');
    }

    themeButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const theme = button.dataset.themeChoice;
            applyTheme(theme);
            try {
                window.localStorage.setItem(storageKey, theme);
            } catch (error) {
                console.warn('Unable to save the selected color theme.', error);
            }
        });
    });

    const loginWarningDialog = document.querySelector('#login-warning');
    const continueToLogin = document.querySelector('[data-login-warning-continue]');
    const cancelLoginWarning = document.querySelector('[data-login-warning-cancel]');
    let loginUrl = '/login.php';

    if (loginWarningDialog !== null && typeof loginWarningDialog.showModal === 'function') {
        document.querySelectorAll('[data-login-warning]').forEach((link) => {
            link.addEventListener('click', (event) => {
                if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                    return;
                }

                event.preventDefault();
                loginUrl = link.href;
                if (!loginWarningDialog.open) {
                    loginWarningDialog.showModal();
                }
            });
        });

        continueToLogin.addEventListener('click', () => {
            loginWarningDialog.close();
            window.location.assign(loginUrl);
        });
        cancelLoginWarning.addEventListener('click', () => loginWarningDialog.close());
        loginWarningDialog.addEventListener('click', (event) => {
            if (event.target === loginWarningDialog) {
                loginWarningDialog.close();
            }
        });
    }
})();
