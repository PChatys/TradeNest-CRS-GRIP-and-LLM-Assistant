import React, { useState, useEffect } from "react";
import { Link } from "@inertiajs/react";
import ApplicationLogo from "@/Components/ApplicationLogo";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faBars, faTimes, faMessage } from "@fortawesome/free-solid-svg-icons";
import LoadingDots from "@/Components/LoadingDots";
import UserDropdown from "@/Components/UserDropdown";
import UserDropdownMobile from "@/Components/UserDropdownMobile";

export default function AdminNavbar({ user }) {
    const [showingNavigationDropdown, setShowingNavigationDropdown] =
        useState(false);
    const [loading, setLoading] = useState(true);

    const toggleMobileMenu = () => {
        setShowingNavigationDropdown(!showingNavigationDropdown);
    };

    return (
        <div className="admin-nav">
            <div className="admin-nav-content">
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
                </div>

                <div className="nav-links">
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
