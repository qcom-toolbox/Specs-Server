(function () {
    var root = document.documentElement;
    var themeButton = document.getElementById('theme');

    function showTheme() {
        themeButton.textContent = root.dataset.theme === 'dark' ? 'Light mode' : 'Dark mode';
    }
    themeButton.addEventListener('click', function () {
        root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem('darkMode', root.dataset.theme === 'dark' ? 'enabled' : 'disabled'); } catch (e) { /* storage is off */ }
        showTheme();
    });
    showTheme();

    // A choice in a list applies at once; typing waits for Enter or the button.
    document.querySelectorAll('.filters select').forEach(function (select) {
        select.addEventListener('change', function () { select.form.submit(); });
    });

    var receiver = document.getElementById('receiver');
    if (!receiver) { return; }
    receiver.textContent = new URL('receiver.php', location.href).href;
    document.getElementById('copy').addEventListener('click', function () {
        // The clipboard needs https; elsewhere, select the address so that Ctrl+C works.
        var copied = navigator.clipboard ? navigator.clipboard.writeText(receiver.textContent) : Promise.reject();
        copied.then(function () { say('Address copied'); }, function () {
            getSelection().selectAllChildren(receiver);
            say(document.execCommand('copy') ? 'Address copied' : 'Press Ctrl+C to copy');
        });
    });

    function say(text) {
        var toast = document.getElementById('toast');
        toast.textContent = text;
        toast.classList.add('show');
        setTimeout(function () { toast.classList.remove('show'); }, 1800);
    }
})();
