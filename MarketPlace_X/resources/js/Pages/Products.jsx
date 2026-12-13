import React, { useState, useEffect } from "react";
import Navbar from "@/Components/Navbar";
import Footer from "@/Components/Footer";
import ProductsNav from "@/Components/ProductsNav";
import "../../css/Products.css";
import Loading from "@/Components/Loading";
import ProductCard from "@/Components/ProductCard";
import SortingOptions from "@/Components/SortingOptions";
import PaginationComponent from "@/Components/PaginationComponent";
import TopPaginationComponent from "@/Components/TopPaginationComponent";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faList, faGrip } from "@fortawesome/free-solid-svg-icons";
import Chatbot from "@/Components/Chatbot";

export default function Products({ auth }) {
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [displayStyle, setDisplayStyle] = useState("list");
    const [products, setProducts] = useState([]);
    const [pagination, setPagination] = useState({
        current_page: 1,
        last_page: 1,
        total: 0,
    });
    const [selectedMainCategory, setSelectedMainCategory] = useState(null);
    const [selectedGroupCategory, setSelectedGroupCategory] = useState(null);
    const [selectedSubCategory, setSelectedSubCategory] = useState(null);
    const [sortOption, setSortOption] = useState("default");

    const [groupCategories, setGroupCategories] = useState([]);
    const [subCategories, setSubCategories] = useState([]);

    const [searchTerm, setSearchTerm] = useState(() => {
        return sessionStorage.getItem("searchTerm") || "";
    });

    const [breadcrumbs, setBreadcrumbs] = useState([]);

    useEffect(() => {
        const savedCategory = sessionStorage.getItem("selectedCategory");

        if (savedCategory) {
            const { categoryType, categoryId, categoryName } =
                JSON.parse(savedCategory);

            // Set the initial state based on the saved category
            if (categoryType === "main") {
                setSelectedMainCategory({ categoryId, categoryName });
                fetchGroupCategories(categoryId);
            } else if (categoryType === "group") {
                setSelectedGroupCategory({ categoryId, categoryName });
                fetchSubCategories(categoryId);
            } else if (categoryType === "sub") {
                setSelectedSubCategory({ categoryId, categoryName });
            }
        }
    }, []);

    // Fetch group categories based on selected main category
    const fetchGroupCategories = async (mainCategoryId) => {
        try {
            const response = await axios.get(
                `/api/categories/list/group_category?main_category_id=${mainCategoryId}`
            );
            setGroupCategories(response.data || []);
            setBreadcrumbs([]);
        } catch (error) {
            console.error("Error fetching group categories:", error);
            setGroupCategories([]);
        }
    };

    // Fetch subcategories based on selected group category
    const fetchSubCategories = async (groupCategoryId) => {
        try {
            const response = await axios.get(
                `/api/categories/list/category?group_category_id=${groupCategoryId}`
            );
            setSubCategories(response.data || []);

            setBreadcrumbs([]);
            setBreadcrumbs([
                {
                    name: response.data[0].group_category.main_category.name,
                    id: response.data[0].group_category.main_category
                        .main_category_id,
                    type: "main",
                },
                {
                    name: response.data[0].group_category.name,
                    id: response.data[0].group_category.group_category_id,
                    type: "group",
                },
            ]);
        } catch (error) {
            console.error("Error fetching subcategories:", error);
            setSubCategories([]);
        }
    };

    const fetchProducts = async (page = 1, sort = "default") => {
        setLoading(true);

        try {
            const searchParam = searchTerm
                ? `&search_phrase=${encodeURIComponent(searchTerm)}`
                : "";

            const categoryParam = selectedSubCategory
                ? `&category_id=${selectedSubCategory.categoryId}`
                : selectedGroupCategory
                ? `&group_category_id=${selectedGroupCategory.categoryId}`
                : selectedMainCategory
                ? `&main_category_id=${selectedMainCategory.categoryId}`
                : "";

            const finalParam = `${searchParam}${categoryParam}`;

            const response = await fetch(
                `/api/products/filter?page=${page}${finalParam}&filter_type=${sort}`
            );

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();

            setProducts(data.data || []);
            setPagination({
                current_page: data.current_page,
                last_page: data.last_page,
                total: data.total,
            });

            if (selectedSubCategory && selectedSubCategory.categoryId) {
                const response2 = await axios.get(
                    `/api/categories/list/sub_category?category_id=${selectedSubCategory.categoryId}`
                );

                setBreadcrumbs([
                    {
                        name: response2.data[0].group_category.main_category
                            .name,
                        id: response2.data[0].group_category.main_category
                            .main_category_id,
                        type: "main",
                    },
                    {
                        name: response2.data[0].group_category.name,
                        id: response2.data[0].group_category.group_category_id,
                        type: "group",
                    },
                ]);
            }
        } catch (error) {
            setError("Błąd podczas pobierania produktów.");
            console.error("Error fetching products:", error);
            setProducts([]);
        } finally {
            setError("");
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchProducts(pagination.current_page, sortOption);
    }, [
        selectedMainCategory,
        selectedGroupCategory,
        selectedSubCategory,
        searchTerm,
        pagination.current_page,
        sortOption,
    ]);

    const handlePageChange = (event, value) => {
        setPagination((prev) => ({ ...prev, current_page: value })); // Update current page
    };

    const handleCategoryChange = async (
        categoryType,
        categoryId,
        categoryName
    ) => {
        sessionStorage.setItem(
            "selectedCategory",
            JSON.stringify({ categoryType, categoryId, categoryName })
        );
        setSearchTerm(null);
        if (categoryType === "main") {
            setSelectedMainCategory({ categoryId, categoryName });
            setSelectedGroupCategory(null);
            setSelectedSubCategory(null);

            setGroupCategories([]);
            setSubCategories([]);
            fetchGroupCategories(categoryId);
        } else if (categoryType === "group") {
            setSelectedMainCategory(null);
            setSelectedGroupCategory({ categoryId, categoryName });
            setSelectedSubCategory(null);

            setGroupCategories([]);
            setSubCategories([]);
            fetchSubCategories(categoryId);
        } else if (categoryType === "sub") {
            setSelectedMainCategory(null);
            setSelectedGroupCategory(null);
            setSelectedSubCategory({ categoryId, categoryName });
        }

        const newUrl = `/produkty/${categoryName}`;
        window.history.pushState(null, "", newUrl);

        setPagination((prev) => ({ ...prev, current_page: 1 })); // Reset to first page on category change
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
                <div className="products-page-container">
                    <p className="error">{error}</p>
                </div>
                <Footer />
            </>
        );
    }

    return (
        <>
            <Navbar user={auth.user} />
            <ProductsNav onCategoryChange={handleCategoryChange} />

            <div
                className={`products-page-container ${searchTerm ? "row" : ""}`}
            >
                {!searchTerm ? (
                    <div className="side-panel-container">
                        <div className="breadcrumbs">
                            {selectedGroupCategory
                                ? breadcrumbs
                                      .slice(0, 1)
                                      .map((crumb, index) => (
                                          <span key={crumb.id}>
                                              <a
                                                  href="#"
                                                  onClick={() =>
                                                      handleCategoryChange(
                                                          crumb.type,
                                                          crumb.id,
                                                          crumb.name
                                                      )
                                                  }
                                              >
                                                  {crumb.name}
                                              </a>
                                          </span>
                                      ))
                                : breadcrumbs.map((crumb, index) => (
                                      <span key={crumb.id}>
                                          <a
                                              href="#"
                                              onClick={() =>
                                                  handleCategoryChange(
                                                      crumb.type,
                                                      crumb.id,
                                                      crumb.name
                                                  )
                                              }
                                          >
                                              {crumb.name}
                                          </a>
                                          {index < breadcrumbs.length - 1 &&
                                              " > "}
                                      </span>
                                  ))}
                        </div>
                        <p>
                            {selectedSubCategory
                                ? selectedSubCategory.categoryName
                                : selectedGroupCategory
                                ? selectedGroupCategory.categoryName
                                : selectedMainCategory
                                ? selectedMainCategory.categoryName
                                : "Wybierz kategorię"}
                        </p>
                        <div className="category-list">
                            {selectedMainCategory &&
                                groupCategories.length > 0 && (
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
                            {selectedGroupCategory &&
                                subCategories.length > 0 && (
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
                            setSortOption={handleSortChange} // Update to use handleSortChange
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
            <Chatbot userId={auth?.user?.id} />
            <Footer />
        </>
    );
}
