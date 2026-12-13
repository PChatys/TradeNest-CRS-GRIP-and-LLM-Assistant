import React, { useState, useEffect } from "react";
import { Link } from "@inertiajs/react";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faChevronDown, faChevronUp } from "@fortawesome/free-solid-svg-icons";

const MyShopNavigation = () => {
    const [isExpanded, setIsExpanded] = useState(true);

    useEffect(() => {
        const handleResize = () => {
            setIsExpanded(window.innerWidth > 768);
        };

        handleResize();
        window.addEventListener("resize", handleResize);

        return () => {
            window.removeEventListener("resize", handleResize);
        };
    }, []);

    return (
        <div className="myshop-left-container">
            <div className="navigation">
                <div
                    className="navigation-header"
                    onClick={() =>
                        setIsExpanded((prev) =>
                            window.innerWidth <= 768 ? !prev : prev
                        )
                    }
                >
                    <h1>Mój sklep</h1>
                    {window.innerWidth <= 768 && (
                        <FontAwesomeIcon
                            icon={isExpanded ? faChevronUp : faChevronDown}
                            className="toggle-arrow"
                        />
                    )}
                </div>
                <div
                    className={`links-container ${isExpanded ? "active" : ""}`}
                >
                    <Link href={route("shop.index")} className="myShop-link">
                        Moje produkty
                    </Link>
                    <Link
                        href={route("shop.addProduct")}
                        className="myShop-link"
                    >
                        Dodaj Produkt
                    </Link>
                    <Link href={route("shop.opinions")} className="myShop-link">
                        Opinie
                    </Link>
                    <Link href={route("shop.prizes")} className="myShop-link">
                        Punkty i nagrody
                    </Link>
                    <Link href={route("shop.orders")} className="myShop-link">
                        Zamówienia
                    </Link>
                    <Link
                        href={route("shop.statistics")}
                        className="myShop-link"
                    >
                        Statystyki
                    </Link>
                </div>
            </div>
        </div>
    );
};

export default MyShopNavigation;
