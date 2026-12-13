import React, { useState, useEffect } from "react";
import CategoryContainer from "./CategoryContainer";

export default function CategoryFilter({ onCategoryChange }) {
    const [isCategoryContainerOpen, setCategoryContainerOpen] = useState(false);
    const [categories, setCategories] = useState([]);
    const [selectedMainCategory, setSelectedMainCategory] = useState(null);
    const [loading, setLoading] = useState(false);

    // Fetch categories from the API
    const fetchCategories = async () => {
        setLoading(true);
        const storedCategories = sessionStorage.getItem("categoriesSV");
        if (storedCategories) {
            setCategories(JSON.parse(storedCategories));
            setLoading(false);
        } else {
            try {
                const response = await fetch("/api/categories/list");
                const data = await response.json();
                setCategories(data);
                sessionStorage.setItem("categoriesSV", JSON.stringify(data));
            } catch (error) {
                console.error("Error fetching categories:", error);
            } finally {
                setLoading(false);
            }
        }
    };

    // Toggle category container visibility
    const handleCategoryToggle = () => {
        setCategoryContainerOpen((prevState) => !prevState);
        if (!isCategoryContainerOpen) {
            fetchCategories();
        }
    };

    // Handle click outside the category container
    const handleClickOutside = (event) => {
        const filterButton = document.querySelector(".category-select-button");
        const categoryContainer = document.querySelector(".category-container");

        if (
            filterButton &&
            categoryContainer &&
            !filterButton.contains(event.target) &&
            !categoryContainer.contains(event.target)
        ) {
            setCategoryContainerOpen(false);
        }
    };

    const handleCategoryChange = (type, categoryId, categoryName) => {
        onCategoryChange(type, categoryId, categoryName);
        sessionStorage.removeItem("searchTerm");
        setCategoryContainerOpen(false);
    };

    useEffect(() => {
        if (isCategoryContainerOpen) {
            document.addEventListener("mousedown", handleClickOutside);
        } else {
            document.removeEventListener("mousedown", handleClickOutside);
        }

        return () => {
            document.removeEventListener("mousedown", handleClickOutside);
        };
    }, [isCategoryContainerOpen]);

    return (
        <div className="category-filter">
            <button
                className={`category-select-button ${
                    isCategoryContainerOpen ? "open" : ""
                }`}
                onClick={handleCategoryToggle}
                aria-expanded={isCategoryContainerOpen}
                type="button"
            >
                Kategorie
            </button>
            {isCategoryContainerOpen && (
                <CategoryContainer
                    categories={categories}
                    loading={loading}
                    onCategoryChange={handleCategoryChange}
                    selectedMainCategory={selectedMainCategory}
                    setSelectedMainCategory={setSelectedMainCategory}
                    onClose={() => setCategoryContainerOpen(false)}
                />
            )}
        </div>
    );
}
