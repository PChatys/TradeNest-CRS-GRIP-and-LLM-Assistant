import React, { useEffect, useState } from "react";
import axios from "axios";
import Loading from "@/Components/Loading";
import PaginationComponent from "@/Components/PaginationComponent";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faFilter } from "@fortawesome/free-solid-svg-icons";

export default function ProductsList() {
    const [products, setProducts] = useState([]);
    const [pagination, setPagination] = useState({
        current_page: 1,
        last_page: 1,
        total: 0,
    });
    const [sortConfig, setSortConfig] = useState({ key: "", direction: "asc" });
    const [filters, setFilters] = useState({
        condition: [],
        categoryName: "",
        description: "",
        name: "",
    });
    const [loading, setLoading] = useState(true);
    const [dropdownVisible, setDropdownVisible] = useState(null);

    const [nameInputVisible, setNameInputVisible] = useState(false);
    const [descriptionInputVisible, setDescriptionInputVisible] =
        useState(false);
    const [categoryNameInputVisible, setCategoryNameInputVisible] =
        useState(false);
    const [selectedProductId, setSelectedProductId] = useState(null);

    useEffect(() => {
        const fetchProducts = async (page = 1) => {
            try {
                const response = await axios.get(
                    `/api/products/list?page=${page}`
                );
                // Check if response data is in the expected format
                setProducts(response.data.data);
                setPagination({
                    current_page: response.data.current_page,
                    last_page: response.data.last_page,
                    total: response.data.total,
                });
            } catch (error) {
                console.error("Error fetching products:", error);
                setProducts([]); // In case of an error, set categories to an empty array
            } finally {
                setLoading(false);
            }
        };
        fetchProducts(pagination.current_page);
    }, [pagination.current_page]);

    const handlePageChange = (event, value) => {
        setPagination((prev) => ({ ...prev, current_page: value })); // Update current page
    };

    const handleSort = (key) => {
        let direction = "asc";
        if (sortConfig.key === key && sortConfig.direction === "asc") {
            direction = "desc";
        }
        setSortConfig({ key, direction });
    };

    const handleFilterChange = (column, value) => {
        setFilters((prevFilters) => {
            const updatedFilters = { ...prevFilters };
            if (updatedFilters[column].includes(value)) {
                updatedFilters[column] = updatedFilters[column].filter(
                    (item) => item !== value
                );
            } else {
                updatedFilters[column].push(value);
            }
            return updatedFilters;
        });
    };

    const toggleDropdown = (column) => {
        setDropdownVisible(dropdownVisible === column ? null : column);
    };

    const getUniqueValues = (key) => {
        return [...new Set(products.map((product) => product[key]))];
    };

    const handleNameFilterChange = (e) => {
        setFilters({ ...filters, name: e.target.value });
    };

    const handleDescriptionFilterChange = (e) => {
        setFilters({ ...filters, description: e.target.value });
    };

    const handleCategoryNameFilterChange = (e) => {
        setFilters({ ...filters, categoryName: e.target.value });
    };

    const filteredProducts = products.filter((product) => {
        return (
            (filters.condition.length === 0 ||
                (product.condition &&
                    filters.condition.includes(product.condition))) &&
            (filters.name === "" ||
                (product.name &&
                    product.name
                        .toLowerCase()
                        .includes(filters.name.toLowerCase()))) &&
            (filters.description === "" ||
                (product.description &&
                    product.description
                        .toLowerCase()
                        .includes(filters.description.toLowerCase()))) &&
            (filters.categoryName === "" ||
                (product.category.name &&
                    product.category.name
                        .toLowerCase()
                        .includes(filters.categoryName.toLowerCase())))
        );
    });

    const sortedProducts = [...filteredProducts].sort((a, b) => {
        if (sortConfig.key) {
            const aValue = a[sortConfig.key];
            const bValue = b[sortConfig.key];
            if (aValue < bValue) return sortConfig.direction === "asc" ? -1 : 1;
            if (aValue > bValue) return sortConfig.direction === "asc" ? 1 : -1;
        }
        return 0;
    });

    const handleNameHeaderClick = () => {
        setNameInputVisible(!nameInputVisible);
    };

    const handleDescriptionHeaderClick = () => {
        setDescriptionInputVisible(!descriptionInputVisible);
    };

    const handleCategoryNameHeaderClick = () => {
        setCategoryNameInputVisible(!categoryNameInputVisible);
    };

    const handleRowClick = (productId) => {
        setSelectedProductId(
            selectedProductId === productId ? null : productId
        ); // Toggle visibility of options
    };

    const deleteProduct = async (productId) => {
        const confirmDelete = window.confirm(
            "Czy na pewno chcesz usunąć produkt?"
        );
        if (!confirmDelete) {
            return; // If user cancels, stop the deletion process
        }

        try {
            await axios.delete(`/api/products/delete/${productId}`);
            alert("Produkt usunięty");
            setProducts(
                products.filter((product) => product.product_id !== productId)
            ); // Remove user from list after successful deletion
        } catch (error) {
            console.error("Error deleting product:", error);
        }
    };

    if (loading) return <Loading />;

    return (
        <>
            <h2>Lista produktów</h2>
            <table className="mainTable">
                <thead>
                    <tr>
                        <th></th>
                        <th>Id produktu</th>
                        <th>Id sprzedawcy</th>
                        <th onClick={handleCategoryNameHeaderClick}>
                            Kategoria
                            {filters.categoryName && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{
                                        marginLeft: "8px",
                                        color: "#ccc",
                                        cursor: "pointer",
                                    }}
                                    onClick={() =>
                                        setCategoryNameInputVisible(true)
                                    } // Show input on click
                                />
                            )}
                            {categoryNameInputVisible && (
                                <div className="dropdown-overlay">
                                    <input
                                        type="text"
                                        value={filters.categoryName}
                                        onChange={
                                            handleCategoryNameFilterChange
                                        }
                                        placeholder="Wpisz nazwę..."
                                        autoFocus
                                        onBlur={() =>
                                            setCategoryNameInputVisible(false)
                                        } // Close input field on blur
                                    />
                                </div>
                            )}
                        </th>
                        <th onClick={handleNameHeaderClick}>
                            Nazwa
                            {filters.name && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{
                                        marginLeft: "8px",
                                        color: "#ccc",
                                        cursor: "pointer",
                                    }}
                                    onClick={() => setNameInputVisible(true)} // Show input on click
                                />
                            )}
                            {nameInputVisible && (
                                <div className="dropdown-overlay">
                                    <input
                                        type="text"
                                        value={filters.name}
                                        onChange={handleNameFilterChange}
                                        placeholder="Wpisz nazwę..."
                                        autoFocus
                                        onBlur={() =>
                                            setNameInputVisible(false)
                                        } // Close input field on blur
                                    />
                                </div>
                            )}
                        </th>
                        <th onClick={handleDescriptionHeaderClick}>
                            Opis
                            {filters.description && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{
                                        marginLeft: "8px",
                                        color: "#ccc",
                                        cursor: "pointer",
                                    }}
                                    onClick={() =>
                                        setDescriptionInputVisible(true)
                                    } // Show input on click
                                />
                            )}
                            {descriptionInputVisible && (
                                <div className="dropdown-overlay">
                                    <input
                                        type="text"
                                        value={filters.description}
                                        onChange={handleDescriptionFilterChange}
                                        placeholder="Wpisz nazwę..."
                                        autoFocus
                                        onBlur={() =>
                                            setDescriptionInputVisible(false)
                                        } // Close input field on blur
                                    />
                                </div>
                            )}
                        </th>
                        <th>Cena</th>
                        <th>Ilość</th>
                        <th onClick={() => toggleDropdown("condition")}>
                            Stan
                            {dropdownVisible === "condition" && (
                                <div className="dropdown">
                                    {getUniqueValues("condition").map(
                                        (condition) => (
                                            <label key={condition}>
                                                <input
                                                    type="checkbox"
                                                    checked={filters.condition.includes(
                                                        condition
                                                    )}
                                                    onChange={() =>
                                                        handleFilterChange(
                                                            "condition",
                                                            condition
                                                        )
                                                    }
                                                />
                                                {condition}
                                            </label>
                                        )
                                    )}
                                </div>
                            )}
                            {filters.condition.length > 0 && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{ marginLeft: "8px", color: "#ccc" }}
                                />
                            )}
                        </th>
                        <th onClick={() => handleSort("created_at")}>
                            Data Utworzenia
                            {sortConfig.key === "created_at" &&
                                (sortConfig.direction === "asc" ? " ↑" : " ↓")}
                        </th>
                        <th onClick={() => handleSort("updated_at")}>
                            Data Aktualizacji
                            {sortConfig.key === "updated_at" &&
                                (sortConfig.direction === "asc" ? " ↑" : " ↓")}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {sortedProducts.map((product) => (
                        <React.Fragment key={product.product_id}>
                            <tr
                                onClick={() =>
                                    handleRowClick(product.product_id)
                                }
                                className={`productsList-productRow user-row ${
                                    selectedProductId === product.product_id
                                        ? "expanded one"
                                        : ""
                                } `}
                            >
                                <td>
                                    <div className="productsList-image-container">
                                        <img
                                            src={
                                                product.image_product?.[0]
                                                    ?.path ||
                                                "../../images/digital-picture.png"
                                            }
                                            alt={
                                                product.name || "Product image"
                                            }
                                            className="product-image"
                                        />
                                    </div>
                                </td>
                                <td>{product.product_id}</td>
                                <td>{product.seller_id}</td>
                                <td>{product.category.name}</td>
                                <td>{product.name}</td>
                                <td>{product.description}</td>
                                <td>{product.price}</td>
                                <td>{product.quantity}</td>
                                <td>{product.condition}</td>
                                <td>
                                    {new Date(
                                        product.created_at
                                    ).toLocaleString()}
                                </td>
                                <td>
                                    {new Date(
                                        product.updated_at
                                    ).toLocaleString()}
                                </td>
                            </tr>
                            {selectedProductId === product.product_id && (
                                <tr>
                                    <td colSpan="11">
                                        <button
                                            className="del-button"
                                            onClick={() =>
                                                deleteProduct(
                                                    product.product_id
                                                )
                                            }
                                        >
                                            Usuń
                                        </button>
                                    </td>
                                </tr>
                            )}
                        </React.Fragment>
                    ))}
                </tbody>
            </table>
            {pagination.total > 0 && (
                <PaginationComponent
                    currentPage={pagination.current_page}
                    totalPages={pagination.last_page}
                    handlePageChange={handlePageChange}
                />
            )}
        </>
    );
}
