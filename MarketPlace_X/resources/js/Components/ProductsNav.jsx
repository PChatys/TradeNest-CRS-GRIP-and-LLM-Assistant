import React, { useState, useEffect } from "react";
import CategoryFilter from "./CategoryFilter";
import "../../css/ProductsNav.css";

export default function ProductsNav({ onCategoryChange }) {
    const [isAtTop, setIsAtTop] = useState(true);
    const [lastScrollY, setLastScrollY] = useState(0);

    useEffect(() => {
        const handleScroll = () => {
            const currentScrollY = window.scrollY;

            if (currentScrollY === 0) {
                setIsAtTop(true);
            } else {
                setIsAtTop(false);
            }

            setLastScrollY(currentScrollY);
        };

        window.addEventListener("scroll", handleScroll);
        return () => {
            window.removeEventListener("scroll", handleScroll);
        };
    }, [lastScrollY]);

    return (
        <div className={`products-nav-container ${isAtTop ? "top" : "fi"}`}>
            <div className="products-nav">
                <CategoryFilter onCategoryChange={onCategoryChange} />
            </div>
        </div>
    );
}
