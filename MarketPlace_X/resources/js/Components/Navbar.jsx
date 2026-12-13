import React, { useState, useEffect } from "react";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import {
    faMessage,
    faHeart,
    faShoppingCart,
    faBars,
    faTimes,
} from "@fortawesome/free-solid-svg-icons";
import { Link } from "@inertiajs/react";
import ApplicationLogo from "@/Components/ApplicationLogo";
import axios from "axios"; // Import axios for API calls
import UserDropdown from "./UserDropdown";
import UserDropdownMobile from "./UserDropdownMobile";
import SearchComponent from "@/Components/SearchComponent";
import "../../css/Navbar.css";

export default function Navbar({ user }) {
    const [showingNavigationDropdown, setShowingNavigationDropdown] =
        useState(false);
    const [searchTerm, setSearchTerm] = useState("");
    const [cartCount, setCartCount] = useState(0);
    const [isVisible, setIsVisible] = useState(true);
    const [isAtTop, setIsAtTop] = useState(true);
    const [lastScrollY, setLastScrollY] = useState(0);

    useEffect(() => {
        if (user) {
            const fetchCartCount = async () => {
                if (user) {
                    try {
                        const response = await axios.get(
                            `/api/basket/count/${user.id}`
                        );
                        setCartCount(response.data.count);
                    } catch (error) {
                        console.error("Error fetching cart count:", error);
                    }
                }
            };
            fetchCartCount();
        }
    }, [user]);

    useEffect(() => {
        const handleScroll = () => {
            const currentScrollY = window.scrollY;

            if (currentScrollY === 0) {
                setIsAtTop(true);
                setIsVisible(true);
            } else {
                setIsAtTop(false);
                if (currentScrollY > lastScrollY && currentScrollY > 50) {
                    setIsVisible(false);
                } else {
                    setIsVisible(true);
                }
            }

            setLastScrollY(currentScrollY);
        };

        window.addEventListener("scroll", handleScroll);
        return () => {
            window.removeEventListener("scroll", handleScroll);
        };
    }, [lastScrollY]);

    // Handle cart button click
    const handleCartClick = () => {
        if (!user) {
            // Redirect to login page if the user is not logged in
            window.location.href = route("login");
        } else {
            // Redirect to cart page if the user is logged in
            window.location.href = route("cart");
        }
    };

    const handleMessagesClick = () => {
        if (!user) {
            // Redirect to login page if the user is not logged in
            window.location.href = route("login");
        } else {
            // Redirect to cart page if the user is logged in
            window.location.href = route("profile.messages");
        }
    };

    const handleFavoritesClick = () => {
        if (!user) {
            // Redirect to login page if the user is not logged in
            window.location.href = route("login");
        } else {
            // Redirect to cart page if the user is logged in
            window.location.href = route("profile.favorites");
        }
    };

    // Toggle mobile menu
    const toggleMobileMenu = () => {
        setShowingNavigationDropdown(!showingNavigationDropdown);
    };

    const handleSearch = (event) => {
        if (event.key === "Enter") {
            console.log(searchTerm);
        }
    };

    return (
        <nav
            className={`navbar ${
                isAtTop
                    ? "static-navbar"
                    : isVisible
                    ? "fixed-navbar visible"
                    : "fixed-navbar hidden"
            }`}
        >
            <div className="navbar-container">
                <div className="flex items-center">
                    {!user ? (
                        <Link href="/">
                            <ApplicationLogo />
                        </Link>
                    ) : (
                        <Link
                            href={user.type === 2 ? route("shop.index") : "/"}
                        >
                            <ApplicationLogo />
                        </Link>
                    )}
                </div>
                {!user ? (
                    <div className="search-container">
                        <SearchComponent
                            term="searchTerm"
                            location="/produkty"
                        />
                    </div>
                ) : (
                    user.type !== 2 && (
                        <div className="search-container">
                            <SearchComponent
                                term="searchTerm"
                                location="/produkty"
                            />
                        </div>
                    )
                )}

                {/* Search input */}

                <div className="nav-links">
                    {!user ? (
                        <>
                            <button
                                className="nav-button"
                                onClick={handleFavoritesClick}
                            >
                                <FontAwesomeIcon icon={faHeart} />
                            </button>
                            <button
                                className="nav-button"
                                onClick={handleMessagesClick}
                            >
                                <FontAwesomeIcon icon={faMessage} />
                            </button>
                        </>
                    ) : (
                        user.type !== 2 && (
                            <>
                                <button
                                    className="nav-button"
                                    onClick={handleFavoritesClick}
                                >
                                    <FontAwesomeIcon icon={faHeart} />
                                </button>
                                <button
                                    className="nav-button"
                                    onClick={handleMessagesClick}
                                >
                                    <FontAwesomeIcon icon={faMessage} />
                                </button>
                            </>
                        )
                    )}

                    {!user ? (
                        <button
                            className="nav-button cart-button"
                            onClick={handleCartClick}
                        >
                            <FontAwesomeIcon icon={faShoppingCart} />
                            {user && cartCount > 0 && (
                                <span className="cart-count">{cartCount}</span> // Display cart count
                            )}
                        </button>
                    ) : (
                        user.type !== 2 && (
                            <button
                                className="nav-button cart-button"
                                onClick={handleCartClick}
                            >
                                <FontAwesomeIcon icon={faShoppingCart} />
                                {user && cartCount > 0 && (
                                    <span className="cart-count">
                                        {cartCount}
                                    </span> // Display cart count
                                )}
                            </button>
                        )
                    )}
                    {!user ? (
                        <button
                            className="mobile-menu-button"
                            onClick={toggleMobileMenu}
                        >
                            {showingNavigationDropdown ? (
                                <FontAwesomeIcon icon={faTimes} />
                            ) : (
                                <FontAwesomeIcon icon={faBars} />
                            )}
                        </button>
                    ) : (
                        <UserDropdownMobile user={user} />
                    )}

                    <div
                        className={`nav-links-container ${
                            showingNavigationDropdown ? "active" : ""
                        }`}
                    >
                        {user ? (
                            <UserDropdown user={user} />
                        ) : (
                            <div className="auth-buttons">
                                <Link
                                    className="nav-button"
                                    href={route("login")}
                                >
                                    Zaloguj
                                </Link>
                                <Link
                                    className="nav-button"
                                    href={route("register")}
                                >
                                    Zarejestruj
                                </Link>
                            </div>
                        )}
                    </div>
                </div>
            </div>

            {/* Mobile view search input */}
            <div className="mobile-search-container">
                <SearchComponent term="searchTerm" location="/produkty" />
            </div>
        </nav>
    );
}
