/*
 * kaly-admin shell behavior. Loaded after Actual CSS's runtime, which owns
 * dialogs, drawer, flyout menus and the status bar. This file only adds what
 * Actual does not ship:
 *
 * - theme choice (light / dark / system), remembered in localStorage;
 * - the command palette (Ctrl/⌘ K): sidebar destinations the server already
 *   filtered by permission, plus the current page's header actions;
 * - one-shot success messages shown in Actual's status bar;
 * - closing the navigation drawer when the viewport widens into the sidebar.
 *
 * No data is fetched and no authorization is decided here.
 */
(() => {
    "use strict";

    const THEME_KEY = "kaly-admin-theme";
    const root = document.documentElement;
    const isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);

    // Theme ------------------------------------------------------------------

    function storedTheme() {
        try {
            const value = localStorage.getItem(THEME_KEY);
            return value === "light" || value === "dark" ? value : "system";
        } catch {
            return "system";
        }
    }

    function applyTheme(theme) {
        if (theme === "system") {
            delete root.dataset.theme;
        } else {
            root.dataset.theme = theme;
        }
        try {
            if (theme === "system") {
                localStorage.removeItem(THEME_KEY);
            } else {
                localStorage.setItem(THEME_KEY, theme);
            }
        } catch {
            // Private mode: the choice lasts for this page only.
        }
        for (const item of document.querySelectorAll("[data-admin-theme]")) {
            item.setAttribute("aria-checked", String(item.dataset.adminTheme === theme));
        }
    }

    document.addEventListener("click", (event) => {
        const item = event.target.closest?.("[data-admin-theme]");
        if (item) {
            applyTheme(item.dataset.adminTheme);
        }
    });
    applyTheme(storedTheme());

    for (const key of document.querySelectorAll("[data-admin-mod]")) {
        key.textContent = isMac ? "⌘" : "Ctrl";
    }

    // Drawer -----------------------------------------------------------------

    const drawer = document.getElementById("admin-drawer");
    const wide = matchMedia("(width >= 64rem)");
    wide.addEventListener("change", () => {
        if (wide.matches && drawer?.open) {
            drawer.close();
        }
    });

    // Dates --------------------------------------------------------------------

    // Same rule as data-grid's date/datetime columns: the reader's locale and
    // time zone. The server text stays as the fallback.
    for (const time of document.querySelectorAll("time[data-admin-format][datetime]")) {
        const value = time.getAttribute("datetime");
        const style = ["short", "medium", "long"].includes(time.dataset.adminStyle) ? time.dataset.adminStyle : "medium";
        const options = time.dataset.adminFormat === "date" ? { dateStyle: style } : { dateStyle: style, timeStyle: "short" };
        const date = time.dataset.adminFormat === "date" && /^\d{4}-\d{2}-\d{2}$/.test(value)
            ? new Date(`${value}T00:00:00`)
            : new Date(value);
        if (!Number.isNaN(date.getTime())) {
            const locale = time.closest("[lang]")?.lang || undefined;
            time.textContent = new Intl.DateTimeFormat(locale, options).format(date);
            time.title = date.toISOString();
        }
    }

    // Status bar -------------------------------------------------------------

    const toasts = [...document.querySelectorAll("template[data-admin-toast]")];
    if (toasts.length > 0) {
        const message = toasts.map((toast) => toast.content.textContent.trim()).join(" ");
        document.dispatchEvent(
            new CustomEvent("actual:status", {
                bubbles: true,
                detail: { message, intent: toasts[0].dataset.adminToast, duration: 5000 },
            }),
        );
    }

    // Command palette --------------------------------------------------------

    const palette = document.getElementById("admin-palette");
    if (!palette) {
        return;
    }
    const input = palette.querySelector("input");
    const list = palette.querySelector(".admin-palette-list");
    const empty = palette.querySelector(".admin-palette-empty");

    function collect() {
        const items = [];
        const seen = new Set();
        const add = (label, href, group, icon) => {
            const key = `${label}\u0000${href}`;
            if (!label || !href || seen.has(key)) {
                return;
            }
            seen.add(key);
            items.push({ label, href, group, icon, haystack: `${label} ${group}`.toLowerCase() });
        };
        for (const link of document.querySelectorAll(".admin-page-actions a[href]")) {
            add(link.textContent.trim(), link.href, palette.dataset.labelThisPage || "This page", link.querySelector("use")?.getAttribute("href"));
        }
        for (const link of document.querySelectorAll(".admin-sidebar .nav-link[href]")) {
            add(
                link.textContent.trim(),
                link.href,
                link.dataset.navGroup || palette.dataset.labelGoTo || "Go to",
                link.querySelector("use")?.getAttribute("href"),
            );
        }
        return items;
    }

    // Contiguous matches rank first, then word starts, then any subsequence.
    function score(item, query) {
        if (query === "") {
            return 1;
        }
        const label = item.label.toLowerCase();
        if (label.startsWith(query)) {
            return 100 - label.length / 100;
        }
        const index = item.haystack.indexOf(query);
        if (index >= 0) {
            return 60 - index / 100;
        }
        let position = 0;
        for (const char of query) {
            position = item.haystack.indexOf(char, position);
            if (position < 0) {
                return 0;
            }
            position += 1;
        }
        return 10;
    }

    let items = [];
    let results = [];
    let active = 0;

    function render() {
        const query = input.value.trim().toLowerCase();
        results = items
            .map((item) => ({ item, rank: score(item, query) }))
            .filter((entry) => entry.rank > 0)
            .sort((a, b) => b.rank - a.rank)
            .map((entry) => entry.item);
        if (query === "") {
            results = items;
        }
        active = Math.min(active, Math.max(results.length - 1, 0));

        list.replaceChildren(
            ...results.map((item, index) => {
                const option = document.createElement("li");
                option.id = `admin-palette-option-${index}`;
                option.setAttribute("role", "option");
                option.className = "admin-palette-option";
                option.dataset.index = String(index);
                if (item.icon) {
                    const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
                    svg.setAttribute("class", "admin-icon");
                    svg.setAttribute("aria-hidden", "true");
                    const use = document.createElementNS("http://www.w3.org/2000/svg", "use");
                    use.setAttribute("href", item.icon);
                    svg.append(use);
                    option.append(svg);
                }
                const label = document.createElement("span");
                label.className = "admin-palette-option-label";
                label.textContent = item.label;
                const group = document.createElement("span");
                group.className = "admin-palette-option-group";
                group.textContent = item.group;
                option.append(label, group);
                return option;
            }),
        );
        empty.hidden = results.length > 0;
        highlight();
    }

    function highlight() {
        for (const option of list.children) {
            option.setAttribute("aria-selected", String(Number(option.dataset.index) === active));
        }
        const current = list.children[active];
        if (current) {
            input.setAttribute("aria-activedescendant", current.id);
            current.scrollIntoView({ block: "nearest" });
        } else {
            input.removeAttribute("aria-activedescendant");
        }
    }

    function go(index) {
        const item = results[index];
        if (item) {
            palette.close();
            window.location.assign(item.href);
        }
    }

    function open() {
        if (!palette.open) {
            palette.showModal();
        }
    }

    // Opened by the topbar button (Actual's command router) or the shortcut.
    new MutationObserver(() => {
        if (palette.open) {
            items = collect();
            input.value = "";
            active = 0;
            render();
            input.focus();
        }
    }).observe(palette, { attributes: true, attributeFilter: ["open"] });

    document.addEventListener("keydown", (event) => {
        if ((event.metaKey || event.ctrlKey) && !event.altKey && event.key.toLowerCase() === "k") {
            event.preventDefault();
            if (palette.open) {
                palette.close();
            } else {
                open();
            }
        }
    });

    input.addEventListener("input", () => {
        active = 0;
        render();
    });

    input.addEventListener("keydown", (event) => {
        const last = results.length - 1;
        if (event.key === "ArrowDown") {
            event.preventDefault();
            active = active >= last ? 0 : active + 1;
            highlight();
        } else if (event.key === "ArrowUp") {
            event.preventDefault();
            active = active <= 0 ? last : active - 1;
            highlight();
        } else if (event.key === "Home" && event.ctrlKey) {
            active = 0;
            highlight();
        } else if (event.key === "End" && event.ctrlKey) {
            active = Math.max(last, 0);
            highlight();
        } else if (event.key === "Enter") {
            event.preventDefault();
            go(active);
        }
    });

    list.addEventListener("click", (event) => {
        const option = event.target.closest("[role=option]");
        if (option) {
            go(Number(option.dataset.index));
        }
    });

    list.addEventListener("pointermove", (event) => {
        const option = event.target.closest("[role=option]");
        if (option && Number(option.dataset.index) !== active) {
            active = Number(option.dataset.index);
            highlight();
        }
    });

})();
