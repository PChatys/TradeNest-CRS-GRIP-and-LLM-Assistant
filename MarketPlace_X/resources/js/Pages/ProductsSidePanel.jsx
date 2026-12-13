import { useState, useEffect } from "react";

const ProductsSidePanel = ({
    selectedMainCategory,
    selectedGroupCategory,
    selectedSubCategory,
    groupCategories,
    subCategories,
    handleCategoryChange,
}) => {
    const [history, setHistory] = useState([]);

    useEffect(() => {
        const storedHistory = sessionStorage.getItem("categoryHistory");
        if (storedHistory) {
            setHistory(JSON.parse(storedHistory));
        }
    }, []);

    useEffect(() => {
        const newHistory = [...history];
        if (selectedSubCategory) {
            newHistory.push({
                type: "sub",
                id: selectedSubCategory.category_id,
                name: selectedSubCategory.categoryName,
            });
        } else if (selectedGroupCategory) {
            newHistory.push({
                type: "group",
                id: selectedGroupCategory.group_category_id,
                name: selectedGroupCategory.categoryName,
            });
        } else if (selectedMainCategory) {
            newHistory.push({
                type: "main",
                id: selectedMainCategory.category_id,
                name: selectedMainCategory.categoryName,
            });
        }
        sessionStorage.setItem("categoryHistory", JSON.stringify(newHistory));
        setHistory(newHistory);
    }, [selectedMainCategory, selectedGroupCategory, selectedSubCategory]);

    const handleBack = () => {
        if (history.length > 1) {
            const newHistory = [...history];
            newHistory.pop();
            const prevCategory = newHistory[newHistory.length - 1];
            setHistory(newHistory);
            sessionStorage.setItem(
                "categoryHistory",
                JSON.stringify(newHistory)
            );
            handleCategoryChange(
                prevCategory.type,
                prevCategory.id,
                prevCategory.name
            );
        }
    };

    return (
        <div className="side-panel-container">
            <div className="header">
                {history.length > 1 && (
                    <button onClick={handleBack}>⬅ Wstecz</button>
                )}
                <p>
                    {selectedSubCategory
                        ? selectedSubCategory.categoryName
                        : selectedGroupCategory
                        ? selectedGroupCategory.categoryName
                        : selectedMainCategory
                        ? selectedMainCategory.categoryName
                        : "Wybierz kategorię"}
                </p>
            </div>
            <div className="category-list">
                {selectedMainCategory && groupCategories.length > 0 && (
                    <ul>
                        {groupCategories.map((group) => (
                            <li
                                key={group.group_category_id}
                                onClick={() =>
                                    handleCategoryChange(
                                        "group",
                                        group.group_category_id,
                                        group.name
                                    )
                                }
                            >
                                {group.name}
                            </li>
                        ))}
                    </ul>
                )}
                {selectedGroupCategory && subCategories.length > 0 && (
                    <ul>
                        {subCategories.map((sub) => (
                            <li
                                key={sub.category_id}
                                onClick={() =>
                                    handleCategoryChange(
                                        "sub",
                                        sub.category_id,
                                        sub.name
                                    )
                                }
                            >
                                {sub.name}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </div>
    );
};

export default ProductsSidePanel;
