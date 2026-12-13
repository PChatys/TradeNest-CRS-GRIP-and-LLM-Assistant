import React, { useState } from "react";
import Loading from "@/Components/Loading";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import {
    faAnglesRight,
    faAngleDown,
    faX,
} from "@fortawesome/free-solid-svg-icons";

export default function CategoryContainer({
    categories,
    loading,
    onCategoryChange,
    selectedMainCategory,
    setSelectedMainCategory,
    onClose,
}) {
    const [expandedSubs, setExpandedSubs] = useState({});

    // Ensure categories are unique
    const uniqueMainCategories = categories.reduce((acc, category) => {
        if (
            !acc.some(
                (cat) => cat.main_category_id === category.main_category_id
            )
        ) {
            acc.push(category);
        }
        return acc;
    }, []);

    // Get the filtered group categories based on the selected main category
    const filteredGroupCategories = selectedMainCategory?.group_category || [];

    const isOtherMainCategory = selectedMainCategory?.name === "Inne";

    const toggleSubVisibility = (mainCategoryId) => {
        setExpandedSubs((prev) => ({
            [mainCategoryId]: !prev[mainCategoryId],
        }));
    };

    return (
        <div className="category-container">
            {loading ? (
                <Loading />
            ) : (
                <div className="category-grid">
                    <button
                        className="close-button"
                        onClick={onClose}
                        aria-label="Close"
                    >
                        <FontAwesomeIcon icon={faX} />
                    </button>
                    {/* Left side: Main Categories */}
                    <ul className="main-category-list">
                        {uniqueMainCategories.length > 0 ? (
                            uniqueMainCategories.map((mainCategory) => (
                                <li
                                    key={mainCategory.main_category_id}
                                    onMouseEnter={() => {
                                        setSelectedMainCategory(mainCategory);
                                    }}
                                    onClick={() =>
                                        onCategoryChange(
                                            "main",
                                            mainCategory.main_category_id,
                                            mainCategory.name
                                        )
                                    }
                                    className={`main-category-item ${
                                        selectedMainCategory &&
                                        selectedMainCategory.main_category_id ===
                                            mainCategory.main_category_id
                                            ? "selected"
                                            : ""
                                    }`}
                                >
                                    {mainCategory.name}
                                    <button
                                        className="expand-button"
                                        onClick={(e) => {
                                            e.stopPropagation();
                                            toggleSubVisibility(
                                                mainCategory.main_category_id
                                            );
                                        }}
                                        aria-label="Expand"
                                    >
                                        {expandedSubs[
                                            mainCategory.main_category_id
                                        ] ? (
                                            <FontAwesomeIcon
                                                icon={faAngleDown}
                                            />
                                        ) : (
                                            <FontAwesomeIcon
                                                icon={faAnglesRight}
                                            />
                                        )}
                                    </button>
                                </li>
                            ))
                        ) : (
                            <li>Brak głównych kategorii</li>
                        )}
                    </ul>

                    {/* Right side: Group Categories & Subcategories */}
                    <div className="group-category-list">
                        {selectedMainCategory && !isOtherMainCategory && (
                            <div className="group-category-grid">
                                {filteredGroupCategories.length > 0 ? (
                                    filteredGroupCategories.map(
                                        (groupCategory) => {
                                            const isOtherGroupCategory =
                                                groupCategory.name === "Inne";

                                            return (
                                                <div
                                                    key={
                                                        groupCategory.group_category_id
                                                    }
                                                    className="group-category-item"
                                                >
                                                    <h3
                                                        onClick={() =>
                                                            onCategoryChange(
                                                                "group",
                                                                groupCategory.group_category_id,
                                                                groupCategory.name
                                                            )
                                                        }
                                                    >
                                                        {groupCategory.name}
                                                    </h3>
                                                    {!isOtherGroupCategory && (
                                                        <ul className="subcategory-list">
                                                            {groupCategory.category.map(
                                                                (
                                                                    subCategory
                                                                ) => (
                                                                    <li
                                                                        key={
                                                                            subCategory.category_id
                                                                        }
                                                                        onClick={() =>
                                                                            onCategoryChange(
                                                                                "sub",
                                                                                subCategory.category_id,
                                                                                subCategory.name
                                                                            )
                                                                        }
                                                                    >
                                                                        {
                                                                            subCategory.name
                                                                        }
                                                                    </li>
                                                                )
                                                            )}
                                                        </ul>
                                                    )}
                                                </div>
                                            );
                                        }
                                    )
                                ) : (
                                    <div></div>
                                )}
                            </div>
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}
