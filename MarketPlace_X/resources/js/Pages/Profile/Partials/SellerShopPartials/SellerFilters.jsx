import React, { useState, useEffect } from "react";
import axios from "axios";
import Loading from "@/Components/Loading";

const SellerFilters = ({
    sellerId,
    selectedMainCategory,
    setSelectedMainCategory,
    selectedGroupCategory,
    setSelectedGroupCategory,
    selectedSubCategory,
    setSelectedSubCategory,
    fetchProducts,
}) => {
    const [mainCategories, setMainCategories] = useState([]);
    const [groupCategories, setGroupCategories] = useState([]);
    const [subCategories, setSubCategories] = useState([]);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);

    const fetchCategories = async () => {
        setLoading(true);
        try {
            const response = await axios.get(
                `/api/categories/all_categories_in_seller?seller_id=${sellerId}`
            );
            setMainCategories(response.data);
        } catch (err) {
            setError("Błąd podczas pobierania kategorii.");
        } finally {
            setLoading(false);
        }
    };

    const fetchGroupCategories = (mainCategoryId) => {
        const mainCategory = mainCategories.find(
            (category) => category.main_category_id === mainCategoryId
        );
        if (mainCategory) {
            setGroupCategories(mainCategory.group_category);
            setSubCategories([]); // Reset subcategories
        }
    };

    const fetchSubCategories = (groupCategoryId) => {
        const groupCategory = groupCategories.find(
            (category) => category.group_category_id === groupCategoryId
        );
        if (groupCategory) {
            setSubCategories(groupCategory.category);
        }
    };

    useEffect(() => {
        fetchCategories();
    }, [sellerId]);

    const handleMainCategoryClick = (mainCategory) => {
        setSelectedMainCategory(mainCategory);
        setSelectedGroupCategory(null);
        setSelectedSubCategory(null);
        fetchGroupCategories(mainCategory.main_category_id);
        fetchProducts(1);
    };

    const handleGroupCategoryClick = (groupCategory) => {
        setSelectedMainCategory(null);
        setSelectedGroupCategory(groupCategory);
        setSelectedSubCategory(null);
        fetchSubCategories(groupCategory.group_category_id);
        fetchProducts(1);
    };

    const handleSubCategoryClick = (subCategory) => {
        setSelectedMainCategory(null);
        setSelectedGroupCategory(null);
        setSelectedSubCategory(subCategory);
        fetchProducts(1);
    };

    return (
        <div className="seller-filters">
            <p>Kategorie</p>
            {loading && <Loading />}
            {error && <p>{error}</p>}

            {mainCategories.map((mainCategory) => (
                <div
                    key={mainCategory.main_category_id}
                    className="main-category"
                    onClick={() => handleMainCategoryClick(mainCategory)}
                >
                    <h3>{mainCategory.name}</h3>
                </div>
            ))}

            {groupCategories.length > 0 && (
                <div>
                    {groupCategories.map((groupCategory) => (
                        <div
                            key={groupCategory.group_category_id}
                            className="group-category"
                            onClick={() =>
                                handleGroupCategoryClick(groupCategory)
                            }
                        >
                            <h3>{groupCategory.name}</h3>
                        </div>
                    ))}
                </div>
            )}

            {subCategories.length > 0 && (
                <div>
                    {subCategories.map((subCategory) => (
                        <div
                            key={subCategory.category_id}
                            className="sub-category"
                            onClick={() => handleSubCategoryClick(subCategory)}
                        >
                            <h3>{subCategory.name}</h3>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
};

export default SellerFilters;
