import "./bootstrap";
import myTranslations from "../../lang/my.json";

import Alpine from "alpinejs";

window.Alpine = Alpine;

function translateString(value) {
    if (myTranslations[value]) return myTranslations[value];

    const welcome = value.match(/^Welcome,\s+(.+)$/);
    if (welcome) return `ကြိုဆိုပါသည်၊ ${welcome[1]}`;

    const greeting = value.match(/^Good (morning|afternoon|evening),\s+(.+)$/);
    if (greeting) {
        const greetings = { morning: "မင်္ဂလာနံနက်ခင်းပါ", afternoon: "မင်္ဂလာနေ့လယ်ခင်းပါ", evening: "မင်္ဂလာညနေခင်းပါ" };
        return `${greetings[greeting[1]]}၊ ${greeting[2]}`;
    }

    const factoryId = value.match(/^Factory ID:\s*#?(\d+)$/);
    if (factoryId) return `စက်ရုံအမှတ်: ${factoryId[1]}`;

    const factoryCount = value.match(/^Showing (\d+) of (\d+) factories$/);
    if (factoryCount) return `စက်ရုံ ${factoryCount[2]} ရုံအနက် ${factoryCount[1]} ရုံကို ပြသထားသည်`;

    const capacity = value.match(/^of ([\d,.]+) tons$/);
    if (capacity) return `စုစုပေါင်း ${capacity[1]} တန်အနက်`;

    const allocation = value.match(/^([\d.]+)% allocated$/);
    if (allocation) return `ခွဲဝေပြီး ${allocation[1]}%`;

    const tons = value.match(/^([\d,.]+) tons (accepted|total)$/);
    if (tons) return `${tons[2] === "accepted" ? "လက်ခံပြီး" : "စုစုပေါင်း"} ${tons[1]} တန်`;

    const date = value.match(/^(Monday|Tuesday|Wednesday|Thursday|Friday|Saturday|Sunday), (January|February|March|April|May|June|July|August|September|October|November|December) (\d{1,2}), (\d{4})$/);
    if (date) {
        const weekdays = { Monday: "တနင်္လာ", Tuesday: "အင်္ဂါ", Wednesday: "ဗုဒ္ဓဟူး", Thursday: "ကြာသပတေး", Friday: "သောကြာ", Saturday: "စနေ", Sunday: "တနင်္ဂနွေ" };
        const months = { January: "ဇန်နဝါရီ", February: "ဖေဖော်ဝါရီ", March: "မတ်", April: "ဧပြီ", May: "မေ", June: "ဇွန်", July: "ဇူလိုင်", August: "ဩဂုတ်", September: "စက်တင်ဘာ", October: "အောက်တိုဘာ", November: "နိုဝင်ဘာ", December: "ဒီဇင်ဘာ" };
        return `${date[4]} ခုနှစ်၊ ${months[date[2]]} ${date[3]} ရက်၊ ${weekdays[date[1]]}နေ့`;
    }

    return value;
}

function translateMyanmar(root = document.body) {
    if (document.documentElement.lang !== "my") return;

    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
        acceptNode(node) {
            return node.parentElement?.closest("script, style, noscript") ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT;
        },
    });

    let node;
    while ((node = walker.nextNode())) {
        const text = node.nodeValue;
        const normalized = text.trim().replace(/\s+/g, " ");
        const translation = normalized && translateString(normalized);
        if (translation && translation !== normalized) {
            const leading = text.match(/^\s*/)?.[0] ?? "";
            const trailing = text.match(/\s*$/)?.[0] ?? "";
            node.nodeValue = `${leading}${translation}${trailing}`;
        }
    }

    const attributeSelector = "[placeholder], [aria-label], [title], [alt]";
    const elements = [
        ...(root.matches?.(attributeSelector) ? [root] : []),
        ...(root.querySelectorAll?.(attributeSelector) ?? []),
    ];
    elements.forEach((element) => {
        ["placeholder", "aria-label", "title", "alt"].forEach((attribute) => {
            const value = element.getAttribute(attribute);
            if (value) {
                const translation = translateString(value);
                if (translation !== value) element.setAttribute(attribute, translation);
            }
        });
    });
}

if (document.documentElement.lang === "my") {
    translateMyanmar();
    document.title = document.title.split(" - ").map(translateString).join(" - ");

    new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            if (mutation.type === "attributes") translateMyanmar(mutation.target);
            if (mutation.type === "characterData") translateMyanmar(mutation.target.parentElement);
            mutation.addedNodes.forEach((node) => {
                if (node.nodeType === Node.ELEMENT_NODE) translateMyanmar(node);
                else if (node.nodeType === Node.TEXT_NODE) translateMyanmar(node.parentElement);
            });
        });
    }).observe(document.body, {
        attributes: true,
        attributeFilter: ["alt", "aria-label", "placeholder", "title"],
        characterData: true,
        childList: true,
        subtree: true,
    });
}

Alpine.start();

document.querySelectorAll("[data-live-search]").forEach((form) => {
    const results = document.querySelector(form.dataset.results);
    const status = form.parentElement.querySelector("[data-live-status]");
    if (!results || !status) return;

    let timer;
    let controller;
    let requestNumber = 0;

    const buildUrl = () => {
        const url = new URL(form.action, window.location.href);
        const params = new URLSearchParams();

        new FormData(form).forEach((value, key) => {
            if (typeof value === "string" && value.trim() !== "") params.set(key, value);
        });

        url.search = params.toString();
        return url;
    };

    const loadResults = async (url = buildUrl()) => {
        clearTimeout(timer);
        controller?.abort();
        controller = new AbortController();
        const currentRequest = ++requestNumber;
        results.setAttribute("aria-busy", "true");
        status.setAttribute("role", "status");
        status.classList.remove("text-rose-700");
        status.textContent = "Loading results…";

        try {
            const response = await fetch(url, {
                headers: { "X-Requested-With": "XMLHttpRequest", Accept: "text/html" },
                signal: controller.signal,
            });
            if (response.redirected || !response.ok) throw new Error(`Request failed (${response.status}).`);

            results.innerHTML = await response.text();
            window.history.replaceState({}, "", url);
            status.textContent = "Results updated.";
        } catch (error) {
            if (error.name === "AbortError" || currentRequest !== requestNumber) return;

            status.setAttribute("role", "alert");
            status.classList.add("text-rose-700");
            status.textContent = "Could not load results. Please try again.";
        } finally {
            if (currentRequest === requestNumber) results.setAttribute("aria-busy", "false");
        }
    };

    form.addEventListener("submit", (event) => {
        event.preventDefault();
        clearTimeout(timer);
        loadResults();
    });

    form.addEventListener("input", (event) => {
        if (!event.target.matches("[data-live-input]")) return;
        clearTimeout(timer);
        timer = setTimeout(() => loadResults(), 300);
    });

    form.addEventListener("change", (event) => {
        if (event.target.matches("[data-live-filter]")) loadResults();
    });

    form.addEventListener("click", (event) => {
        const clearButton = event.target.closest("[data-live-clear]");
        if (clearButton) {
            event.preventDefault();
            form.querySelectorAll('input[type="search"], select').forEach((input) => { input.value = ""; });
            form.querySelector('[name="sort"]').value = form.dataset.defaultSort;
            form.querySelector('[name="direction"]').value = form.dataset.defaultDirection;
            loadResults();
            return;
        }

        const sortButton = event.target.closest("[data-sort]");
        if (sortButton) {
            const sortInput = form.querySelector('[name="sort"]');
            const directionInput = form.querySelector('[name="direction"]');
            directionInput.value = sortInput.value === sortButton.dataset.sort
                ? (directionInput.value === "asc" ? "desc" : "asc")
                : form.dataset.defaultDirection;
            sortInput.value = sortButton.dataset.sort;
            loadResults();
        }
    });

    results.addEventListener("click", (event) => {
        const link = event.target.closest("a[href]");
        if (!link || !link.href) return;

        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin || url.pathname !== new URL(form.action).pathname || !url.searchParams.has("page")) return;

        event.preventDefault();
        loadResults(url);
    });
});
