/* Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe */
(function () {
    window.digitalequbMarkSession = function (role) {
        try {
            localStorage.setItem("digitalequb_session", String(role || "guest") + ":" + Date.now());
        } catch (error) {}
    };

    window.addEventListener("storage", function (event) {
        if (event.key === "digitalequb_session") {
            window.location.reload();
        }
    });
})();
