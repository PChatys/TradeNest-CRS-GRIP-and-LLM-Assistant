import React from "react";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faUser } from "@fortawesome/free-solid-svg-icons";
import Dropdown from "@/Components/Dropdown";
import "../../css/Navbar.css";

const UserDropdownMobile = ({ user }) => {
    return (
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
                    {user.type === 1 && (
                        <Dropdown.Link href={route("profile.orders")}>
                            Moje zamówienia
                        </Dropdown.Link>
                    )}
                    {user.type === 4 && (
                        <Dropdown.Link href={route("admin.index")}>
                            Panel Admina
                        </Dropdown.Link>
                    )}
                    {user.type === 2 && (
                        <Dropdown.Link href={route("shop.index")}>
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
    );
};

export default UserDropdownMobile;
