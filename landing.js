/* Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe */
(function () {
    const nav = document.querySelector("[data-auth-nav]");
    const footerAuth = document.getElementById("footerAuthLinks");

    function authHtml(session, buttonClass) {
        if (session && session.authenticated) {
            return '<a href="' + session.dashboard + '" class="' + buttonClass + '">' + session.label + "</a>";
        }
        return '<a href="login.php" class="login-btn">Log in</a><a href="register.php" class="register-btn">Create account</a>';
    }

    function renderAuth(session) {
        if (nav) {
            nav.innerHTML = authHtml(session, "register-btn");
        }
        if (footerAuth) {
            if (session && session.authenticated) {
                footerAuth.innerHTML = '<a href="' + session.dashboard + '">' + session.label + "</a>";
            } else {
                footerAuth.innerHTML = '<a href="login.php">Log in</a><a href="register.php">Create account</a>';
            }
        }
    }

    fetch("api/session-state.php", { credentials: "same-origin", cache: "no-store" })
        .then((response) => response.json())
        .then((data) => {
            if (data && data.ok) renderAuth(data.session);
        })
        .catch(() => {});

    window.addEventListener("storage", (event) => {
        if (event.key === "digitalequb_session") {
            window.location.reload();
        }
    });
})();
