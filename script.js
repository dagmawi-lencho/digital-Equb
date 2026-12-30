/* Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe */
const header = document.getElementById("siteHeader");
const toggle = document.querySelector(".nav-toggle");
const panel = document.getElementById("siteNav");

if (header) {
    const onScroll = () => {
        header.classList.toggle("is-scrolled", window.scrollY > 8);
    };

    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
}

if (toggle && panel) {
    const setOpen = (open) => {
        panel.classList.toggle("is-open", open);
        toggle.setAttribute("aria-expanded", String(open));
        toggle.setAttribute("aria-label", open ? "Close menu" : "Open menu");
    };

    toggle.addEventListener("click", () => {
        setOpen(!panel.classList.contains("is-open"));
    });

    panel.querySelectorAll("a").forEach((link) => {
        link.addEventListener("click", () => setOpen(false));
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            setOpen(false);
        }
    });
}
