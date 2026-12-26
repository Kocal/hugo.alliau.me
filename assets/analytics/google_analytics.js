const SCRIPT_URL = "https://www.googletagmanager.com/gtag/js";

export function enableGoogleAnalytics(measurementId, window) {
    const { document } = window;
    const src = `${SCRIPT_URL}?id=${measurementId}`;

    window[`ga-disable-${measurementId}`] = false;

    if ([...document.scripts].some((script) => script.src === src)) {
        return;
    }

    window.dataLayer ??= [];
    window.gtag = function () {
        // gtag.js only reads "arguments" objects, not arrays.
        window.dataLayer.push(arguments);
    };
    window.gtag("js", new Date());
    window.gtag("config", measurementId);

    const script = document.createElement("script");
    script.async = true;
    script.src = src;
    document.head.append(script);
}

export function disableGoogleAnalytics(measurementId, window) {
    const { document, location } = window;

    window[`ga-disable-${measurementId}`] = true;

    for (const name of analyticsCookieNames(document.cookie)) {
        for (const domain of cookieDomains(location.hostname)) {
            document.cookie = `${name}=; Max-Age=0; Path=/; Domain=${domain}`;
        }
    }
}

export function analyticsCookieNames(cookie) {
    return cookie
        .split(";")
        .map((pair) => pair.split("=")[0].trim())
        .filter((name) => name === "_ga" || name.startsWith("_ga_"));
}

export function cookieDomains(hostname) {
    const labels = hostname.split(".");

    return labels.map((_, index) => labels.slice(index).join("."));
}
