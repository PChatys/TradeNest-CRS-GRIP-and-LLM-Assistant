import React, { useState, useEffect } from "react";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faUser, faBars, faTimes } from "@fortawesome/free-solid-svg-icons";
import Dropdown from "@/Components/Dropdown";
import { Link } from "@inertiajs/react";
import ApplicationLogo from "@/Components/ApplicationLogo";
import "../../../../../css/Navbar.css";

export default function DeliveryAndPaymentNavbar({ user }) {
    const [showingNavigationDropdown, setShowingNavigationDropdown] =
        useState(false);

    // Toggle mobile menu
    const toggleMobileMenu = () => {
        setShowingNavigationDropdown(!showingNavigationDropdown);
    };

    return (
        <nav className="navbar">
            <div className="navbar-container">
                <div className="flex items-center">
                    <Link href="/">
                        <ApplicationLogo />
                    </Link>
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
                        <div className="user-dropdown-mobile">
                            <Dropdown>
                                <Dropdown.Trigger>
                                    <button className="nav-button user-button dropdown-trigger">
                                        <FontAwesomeIcon icon={faUser} />
                                    </button>
                                </Dropdown.Trigger>
                                <Dropdown.Content className="dropdown-content">
                                    <p>{user.email}</p>
                                    <Dropdown.Link href={route("profile.edit")}>
                                        Profil
                                    </Dropdown.Link>
                                    {user.type === 2 && (
                                        <Dropdown.Link
                                            href={route("shop.index")}
                                        >
                                            Mój sklep
                                        </Dropdown.Link>
                                    )}
                                    <Dropdown.Link
                                        href={route("logout")}
                                        method="post"
                                        as="button"
                                    >
                                        Wyloguj
                                    </Dropdown.Link>
                                </Dropdown.Content>
                            </Dropdown>
                        </div>
                    )}

                    <div
                        className={`nav-links-container ${
                            showingNavigationDropdown ? "active" : ""
                        }`}
                    >
                        {user ? (
                            <div className="user-dropdown">
                                <Dropdown>
                                    <Dropdown.Trigger>
                                        <button className="nav-button user-button dropdown-trigger">
                                            <FontAwesomeIcon icon={faUser} />{" "}
                                            {user.email}
                                        </button>
                                    </Dropdown.Trigger>
                                    <Dropdown.Content className="dropdown-content">
                                        <Dropdown.Link
                                            href={route("profile.edit")}
                                        >
                                            Profil
                                        </Dropdown.Link>
                                        {user.type === 2 && (
                                            <Dropdown.Link
                                                href={route("shop.index")}
                                            >
                                                Mój sklep
                                            </Dropdown.Link>
                                        )}
                                        <Dropdown.Link
                                            href={route("logout")}
                                            method="post"
                                            as="button"
                                        >
                                            Wyloguj
                                        </Dropdown.Link>
                                    </Dropdown.Content>
                                </Dropdown>
                            </div>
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
        </nav>
    );
}
