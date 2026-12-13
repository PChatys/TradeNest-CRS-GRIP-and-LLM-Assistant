import "./bootstrap";
import "../css/app.css";
import { createRoot } from "react-dom/client";
import { createInertiaApp } from "@inertiajs/react";
import { resolvePageComponent } from "laravel-vite-plugin/inertia-helpers";
import { useEffect, useState } from "react";
import CookieConsentBanner from "./Components/CookieConsentBanner";
import { setCookie, getCookie } from "@/cookieUtils";
import BackToTopButton from "./Components/BackToTopButton";

const appName = import.meta.env.VITE_APP_NAME || "Laravel";

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.jsx`,
            import.meta.glob("./Pages/**/*.jsx")
        ),
    setup({ el, App, props }) {
        const root = createRoot(el);

        const AppWithCookieConsent = () => {
            const [showCookieBanner, setShowCookieBanner] = useState(false);

            useEffect(() => {
                const consent = getCookie("cookieConsent");
                if (!consent) {
                    setShowCookieBanner(true);
                }
            }, []);

            const handleAcceptCookies = () => {
                setCookie("cookieConsent", "true");
                setShowCookieBanner(false);
            };

            return (
                <>
                    <App {...props} />
                    {showCookieBanner && (
                        <CookieConsentBanner onAccept={handleAcceptCookies} />
                    )}
                    <BackToTopButton />
                </>
            );
        };

        root.render(<AppWithCookieConsent />);
    },
    progress: {
        color: "#4B5563",
    },
});
