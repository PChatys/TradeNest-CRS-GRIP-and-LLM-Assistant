import React, { useState, useEffect } from "react";
import { usePage, Link } from "@inertiajs/react";
import axios from "axios";
import Navbar from "@/Components/Navbar";
import Footer from "@/Components/Footer";
import SellerShopNav from "./Profile/Partials/SellerShopPartials/SellerShopNav";
import ProductsNav from "@/Components/ProductsNav";
import "../../css/SellerShop.css";
import PaginationComponent from "@/Components/PaginationComponent";
import TopPaginationComponent from "@/Components/TopPaginationComponent";
import SortingOptions from "@/Components/SortingOptions";
import Loading from "@/Components/Loading";
import ProductCard from "@/Components/ProductCard";
import SearchComponent from "@/Components/SearchComponent";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faList, faGrip } from "@fortawesome/free-solid-svg-icons";

export default function SellerShop({
    sellerId,
    sellerName,
    categoryId,
    categoryName,
}) {
    const { auth } = usePage().props;
    const [products, setProducts] = useState([]);
    const [loading, setLoading] = useState(true);
    const [displayStyle, setDisplayStyle] = useState("list");
    const [error, setError] = useState(null);
    const [pagination, setPagination] = useState({
        current_page: 1,
        last_page: 1,
        total: 0,
    });
    const [mainCategories, setMainCategories] = useState([]);
    const [groupCategories, setGroupCategories] = useState([]);
    const [subCategories, setSubCategories] = useState([]);
    const [selectedMainCategory, setSelectedMainCategory] = useState(null);
    const [selectedGroupCategory, setSelectedGroupCategory] = useState(null);
    const [selectedSubCategory, setSelectedSubCategory] = useState(null);
    const [sortOption, setSortOption] = useState("default");

    // Retrieve sellerId from sessionStorage if not passed in as a prop
    const sellerIdFromStorage = sellerId || sessionStorage.getItem("sellerId");
    const [searchTerm, setSearchTerm] = useState(() => {
        return sessionStorage.getItem("sellerSearchTerm") || "";
    });

    const fetchProducts = async (page = 1, sort = "default") => {
        setLoading(true);
        try {
            const searchParam = searchTerm
                ? `&search_phrase=${encodeURIComponent(searchTerm)}`
                : "";

            // Initialize categoryParam based on selected categories
            const categoryParam = selectedSubCategory
                ? `&category_id=${selectedSubCategory.category_id}`
                : selectedGroupCategory
                ? `&group_category_id=${selectedGroupCategory.group_category_id}`
                : selectedMainCategory
                ? `&main_category_id=${selectedMainCategory.main_category_id}`
                : "";

            const finalParam = `${searchParam}${categoryParam}`;

            const response = await axios.get(
                `/api/product/filter/seller?seller_id=${sellerIdFromStorage}&page=${page}${finalParam}&filter_type=${sort}`
            );

            const productData = response.data.product.original;

            setProducts(productData.data || []);
            setPagination({
                current_page: productData.current_page,
                last_page: productData.last_page,
                total: productData.total,
            });
        } catch (error) {
            console.error("Error fetching products:", error);
            setError("Błąd podczas pobierania produktów.");
        } finally {
            setLoading(false);
        }
    };

    const fetchCategories = async () => {
        setLoading(true);
        try {
            const response = await axios.get(
                `/api/categories/all_categories_in_seller?seller_id=${sellerId}`
            );
            const categories = response.data;

            // Map main categories
            setMainCategories(categories);

            // Reset group and subcategories
            setGroupCategories([]);
            setSubCategories([]);
        } catch (error) {
            console.error("Error fetching categories:", error);
            setError("Błąd podczas pobierania kategorii.");
        } finally {
            setLoading(false);
        }
    };

    const fetchGroupCategories = (mainCategoryId) => {
        setLoading(true);
        const mainCategory = mainCategories.find(
            (category) => category.main_category_id === mainCategoryId
        );
        if (mainCategory) {
            setMainCategories([]);
            setGroupCategories(mainCategory.group_category);
            setSubCategories([]); // Reset subcategories when a new group category is selected
        }
        setLoading(false);
    };

    const fetchSubCategories = (groupCategoryId) => {
        setLoading(true);
        const groupCategory = groupCategories.find(
            (category) => category.group_category_id === groupCategoryId
        );
        if (groupCategory) {
            setSubCategories(groupCategory.category); // Fetch subcategories for selected group category
            setGroupCategories([]);
        }
        setLoading(false);
    };

    useEffect(() => {
        fetchProducts();
    }, [
        selectedMainCategory,
        selectedGroupCategory,
        selectedSubCategory,
        sortOption,
    ]);

    useEffect(() => {
        fetchCategories();
    }, []);

    const handlePageChange = (event, value) => {
        fetchProducts(value);
    };

    const handleMainCategoryClick = (mainCategory) => {
        setSearchTerm(null);
        setSelectedMainCategory(mainCategory); // Set the selected main category
        setSelectedGroupCategory(null); // Reset group category
        setSelectedSubCategory(null); // Reset sub category
        fetchGroupCategories(mainCategory.main_category_id); // Fetch the group categories for this main category
        fetchProducts(1); // Fetch products for this main category
    };

    const handleGroupCategoryClick = (groupCategory) => {
        setSearchTerm(null);
        setSelectedMainCategory(null);
        setSelectedGroupCategory(groupCategory); // Set the selected group category
        setSelectedSubCategory(null); // Reset sub category
        fetchSubCategories(groupCategory.group_category_id); // Fetch the subcategories for this group category
        fetchProducts(1); // Fetch products for this group category
    };

    const handleSubCategoryClick = (subCategory) => {
        setSearchTerm(null);
        setSelectedMainCategory(null);
        setSelectedGroupCategory(null);
        setSelectedSubCategory(subCategory); // Set the selected subcategory
        fetchProducts(1); // Fetch products for this subcategory
    };

    const handleCategoryChange = (categoryType, categoryId, categoryName) => {
        setSearchTerm(null);
        if (categoryId && categoryName) {
            sessionStorage.setItem(
                "selectedCategory",
                JSON.stringify({ categoryType, categoryId, categoryName })
            );
            window.location.href = `/produkty/${categoryName}`;
        } else {
            window.location.href = `/produkty`;
        }
    };

    const handleSortChange = (newSortOption) => {
        setSortOption(newSortOption);
        setPagination((prev) => ({ ...prev, current_page: 1 })); // Reset to first page on sort change
        fetchProducts(1, newSortOption); // Fetch products with new sort option
    };

    const toggleDisplayStyle = () => {
        setDisplayStyle((prev) => (prev === "grid" ? "list" : "grid"));
    };

    if (loading) {
        return (
            <>
                <Navbar user={auth.user} />
                <ProductsNav onCategoryChange={handleCategoryChange} />
                <Loading />
                <Footer />
            </>
        );
    }

    if (error) {
        return (
            <>
                <Navbar user={auth.user} />
                <ProductsNav onCategoryChange={handleCategoryChange} />
                <SellerShopNav
                    sellerId={sellerIdFromStorage}
                    sellerName={sellerName}
                />
                <p>{error}</p>
                <Footer />
            </>
        );
    }

    const url = `/uzytkownik/${sellerIdFromStorage}/${sellerName}`;

    return (
        <>
            <Navbar user={auth.user} />
            <ProductsNav onCategoryChange={handleCategoryChange} />
            <SellerShopNav
                sellerId={sellerIdFromStorage}
                sellerName={sellerName}
            />
            <div className="seller-search-container">
                <SearchComponent term="sellerSearchTerm" location={url} />
            </div>
            <div className={`seller-shop-container ${searchTerm ? "row" : ""}`}>
                {!searchTerm ? (
                    <div className="side-panel-container">
                        <div className="seller-filters">
                            <p>Kategorie</p>
                            {loading && <Loading />}
                            {mainCategories.map((mainCategory) => (
                                <div
                                    key={mainCategory.main_category_id}
                                    className="main-category"
                                    onClick={() =>
                                        handleMainCategoryClick(mainCategory)
                                    }
                                >
                                    <h3>{mainCategory.name}</h3>
                                </div>
                            ))}

                            {groupCategories.length > 0 && (
                                <div>
                                    {groupCategories.map((groupCategory) => (
                                        <div
                                            key={
                                                groupCategory.group_category_id
                                            }
                                            className="group-category"
                                            onClick={() =>
                                                handleGroupCategoryClick(
                                                    groupCategory
                                                )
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
                                            onClick={() =>
                                                handleSubCategoryClick(
                                                    subCategory
                                                )
                                            }
                                        >
                                            <h3>{subCategory.name}</h3>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                ) : (
                    <div className="searchTerm-container">
                        <p className="searchTerm-name">
                            <span>Wyniki wyszukiwawnia dla: </span>
                            {searchTerm} <span> ({pagination.total})</span>
                        </p>
                    </div>
                )}

                <div className="products-page">
                    <div className="products-page-top">
                        <button onClick={toggleDisplayStyle}>
                            <FontAwesomeIcon
                                icon={displayStyle === "grid" ? faList : faGrip}
                                className="fa-icon"
                            />
                        </button>
                        <SortingOptions
                            sortOption={sortOption}
                            setSortOption={handleSortChange}
                        />
                        {pagination.total > 0 && (
                            <TopPaginationComponent
                                currentPage={pagination.current_page}
                                totalPages={pagination.last_page}
                                handlePageChange={handlePageChange}
                            />
                        )}
                    </div>
                    <div
                        className={`products-page ${
                            displayStyle === "list" ? "list-view" : "grid-view"
                        }`}
                    >
                        {products.length > 0 ? (
                            <div
                                className={
                                    displayStyle === "grid"
                                        ? "product-grid"
                                        : "product-list"
                                }
                            >
                                {products.map((product) => {
                                    return (
                                        <ProductCard
                                            product={product}
                                            key={product.product_id}
                                            auth={auth}
                                        />
                                    );
                                })}
                            </div>
                        ) : (
                            <p className="error">
                                Brak produktów do wyświetlenia.
                            </p>
                        )}

                        {pagination.total > 0 && (
                            <PaginationComponent
                                currentPage={pagination.current_page}
                                totalPages={pagination.last_page}
                                handlePageChange={handlePageChange}
                            />
                        )}
                    </div>
                </div>
            </div>
            <Footer />
        </>
    );
}
