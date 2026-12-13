import React from "react";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import {
    faFacebook,
    faXTwitter,
    faInstagram,
} from "@fortawesome/free-brands-svg-icons";
import "../../css/Footer.css";

const Footer = () => {
    return (
        <footer className="footer">
            <div className="footer-container">
                <div className="footer-left">
                    <img
                        src="/images/TradeNest_logo_2.webp"
                        alt="TradeNest Logo"
                        className="footer-logo"
                    />
                    <img
                        src="/images/TradeNest_logo_icon.webp"
                        alt="TradeNest Icon"
                        className="footer-icon"
                    />
                </div>

                <div className="footer-middle">
                    <div className="footer-links">
                        <ul>
                            <li>
                                <a href="/">Home</a>
                            </li>
                            <li>
                                <a href="/about">O nas</a>
                            </li>
                            <li>
                                <a href="/contact">Kontakt</a>
                            </li>
                        </ul>
                    </div>
                    <div className="footer-contact">
                        <h4>Kontakt</h4>
                        <p>Email: support@tradenest.com</p>
                        <p>Telefon: +48 123 456 789</p>
                    </div>
                    <div className="footer-socials">
                        <h4>Śledź nas</h4>
                        <div className="social-icons">
                            <a href="https://facebook.com" target="_blank">
                                <FontAwesomeIcon icon={faFacebook} />
                            </a>
                            <a href="https://twitter.com" target="_blank">
                                <FontAwesomeIcon icon={faXTwitter} />
                            </a>
                            <a href="https://instagram.com" target="_blank">
                                <FontAwesomeIcon icon={faInstagram} />
                            </a>
                        </div>
                    </div>
                </div>

                <div className="footer-right"></div>
            </div>

            <div className="footer-bottom">
                <p>
                    &copy; {new Date().getFullYear()} TradeNest. Wszystkie prawa
                    zastrzeżone.
                </p>
                <a href="/privacy-policy">Polityka prywatności</a> |
                <a href="/terms-of-service">Regulamin</a>
            </div>
        </footer>
    );
};

export default Footer;
