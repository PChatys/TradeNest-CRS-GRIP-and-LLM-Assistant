import React from "react";

const CookieConsentBanner = ({ onAccept }) => {
    return (
        <>
            {/* Warstwa przyciemniająca */}
            <div
                style={{
                    position: "fixed",
                    top: 0,
                    left: 0,
                    width: "100%",
                    height: "100%",
                    backgroundColor: "rgba(0, 0, 0, 0.5)",
                    zIndex: 999,
                }}
            ></div>

            {/* Baner zgody na pliki cookie */}
            <div
                style={{
                    position: "fixed",
                    bottom: 0,
                    width: "100%",
                    backgroundColor: "#222831",
                    color: "#eeeeee",
                    textAlign: "center",
                    padding: "20px",
                    zIndex: 1000,
                }}
            >
                <p style={{ display: "inline", marginRight: "15px" }}>
                    Używamy plików cookie, aby poprawić Twoje doświadczenia.
                    Kontynuując, akceptujesz naszą politykę plików cookie.
                </p>
                <button
                    onClick={onAccept}
                    style={{
                        padding: "10px 15px",
                        backgroundColor: "#e53e3e",
                        color: "#eeeeee",
                        border: "none",
                        cursor: "pointer",
                        borderRadius: "10px",
                        transition: "background-color 0.3s ease",
                    }}
                    onMouseEnter={(e) =>
                        (e.target.style.backgroundColor = "#c53030")
                    }
                    onMouseLeave={(e) =>
                        (e.target.style.backgroundColor = "#e53e3e")
                    }
                >
                    Akceptuję
                </button>
            </div>
        </>
    );
};

export default CookieConsentBanner;
