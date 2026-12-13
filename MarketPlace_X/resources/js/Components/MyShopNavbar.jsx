import React, { useState, useEffect } from "react";
import "../../css/MyShop.css";

export default function MyShopNavbar({ type }) {
    return (
        <div className="myShop-navbar-container">
            <a
                href={route("profile.orders")}
                className={type === "myOrders" ? "selected" : ""}
            >
                Moje zamówienia
            </a>
            <a
                href={route("cart")}
                className={type === "cart" ? "selected" : ""}
            >
                Koszyk
            </a>
            <a
                href={route("profile.messages")}
                className={type === "messages" ? "selected" : ""}
            >
                Wiadomości
            </a>
            <a
                href={route("profile.favorites")}
                className={type === "favorites" ? "selected" : ""}
            >
                Ulubione
            </a>
        </div>
    );
}
