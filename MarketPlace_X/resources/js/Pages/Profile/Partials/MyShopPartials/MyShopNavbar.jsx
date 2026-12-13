import React, { useState, useEffect } from "react";
import { Link } from "@inertiajs/react";
import ApplicationLogo from "@/Components/ApplicationLogo";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import {
    faUser,
    faBars,
    faTimes,
    faMessage,
} from "@fortawesome/free-solid-svg-icons";
import LoadingDots from "@/Components/LoadingDots";
import axios from "axios";
import UserDropdown from "@/Components/UserDropdown";
import UserDropdownMobile from "@/Components/UserDropdownMobile";

export default function MyShopNavbar({ user }) {
    const [showingNavigationDropdown, setShowingNavigationDropdown] =
        useState(false);
    const [shopName, setShopName] = useState(""); // Default name
    const [loading, setLoading] = useState(true);

    // Toggle mobile menu
    const toggleMobileMenu = () => {
        setShowingNavigationDropdown(!showingNavigationDropdown);
    };

    // Fetch store name on component mount
    useEffect(() => {
        if (user) {
            const fetchShopName = async () => {
                setLoading(true);
                try {
                    const response = await axios.get(
                        `/api/sellers/show?user_id=${user.id}`
                    );
                    if (response.data.success && response.data.seller) {
                        setShopName(response.data.seller.company.name); // Assuming the company name is the store name
                    }
                } catch (error) {
                    console.error("Failed to fetch shop name:", error);
                } finally {
                    setLoading(false);
                }
            };

            fetchShopName();
        }
    }, [user]);

    const handleMessagesClick = () => {
        if (!user) {
            // Redirect to login page if the user is not logged in
            window.location.href = route("login");
        } else {
            // Redirect to cart page if the user is logged in
            window.location.href = route("profile.messages");
        }
    };

    return (
        <div className="myShop-nav">
            <div className="myShop-nav-content">
                <div className="content-item">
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
                    <div className="shop-name">
                        {loading ? <LoadingDots /> : shopName}
                    </div>{" "}
                </div>

                <div className="nav-links">
                    <button
                        className="nav-button"
                        onClick={handleMessagesClick}
                    >
                        <FontAwesomeIcon icon={faMessage} />
                    </button>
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
        </div>
    );
}
