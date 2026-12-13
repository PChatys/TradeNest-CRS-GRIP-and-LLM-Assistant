import React, { useEffect, useState } from "react";
import axios from "axios";
import { Link } from "@inertiajs/react";
import PaginationComponent from "@/Components/PaginationComponent";
import Loading from "@/Components/Loading";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faFilter } from "@fortawesome/free-solid-svg-icons";

const ProductsList = ({ sellerId, refreshProducts }) => {
    const [products, setProducts] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [currentPage, setCurrentPage] = useState(1);
    const [totalPages, setTotalPages] = useState(1);
    const [sortConfig, setSortConfig] = useState({ key: "", direction: "asc" });
    const [filters, setFilters] = useState({
        condition: [],
        name: "",
    });
    const [dropdownVisible, setDropdownVisible] = useState(null);
    const [nameInputVisible, setNameInputVisible] = useState(false);

    useEffect(() => {
        const fetchProducts = async (page = 1) => {
            setLoading(true);
            try {
                const response = await axios.get(
                    `/api/products/list_seller/${sellerId}?page=${page}`
                );
                console.log(response.data); // Inspect response structure
                setProducts(response.data.data || []); // Fallback to an empty array
                setTotalPages(response.data.last_page || 1); // Ensure totalPages has a value
                setCurrentPage(response.data.current_page || 1); // Ensure currentPage has a value
            } catch (error) {
                console.error("Failed to fetch products:", error);
                setError("Błąd podczas pobierania produktów.");
            } finally {
                setLoading(false);
            }
        };

        if (sellerId) {
            fetchProducts(currentPage);
        }
    }, [sellerId, currentPage, refreshProducts]);

    const handlePageChange = (event, pageNumber) => {
        setCurrentPage(pageNumber); // Update the current page state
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

    const handleNameFilterChange = (e) => {
        setFilters({ ...filters, name: e.target.value });
    };

    const toggleDropdown = (column) => {
        setDropdownVisible(dropdownVisible === column ? null : column);
    };

    const getUniqueValues = (key) => {
        return [...new Set(products.map((product) => product[key]))];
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
                        .includes(filters.name.toLowerCase())))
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

    const deleteProduct = async (productId) => {
        const confirmDelete = window.confirm(
            "Czy na pewno chcesz usunąć ten produkt?"
        );
        if (!confirmDelete) return;

        try {
            await axios.delete(`/api/products/delete/${productId}`);
            setProducts((prevProducts) =>
                prevProducts.filter(
                    (product) => product.product_id !== productId
                )
            );
        } catch (error) {
            console.error("Failed to delete product:", error);
            setError("Błąd podczas usuwania produktu.");
        }
    };

    const formatProductNameToSlug = (name) => {
        return name
            .toLowerCase()
            .replace(/\s+/g, "-")
            .replace(/[^\w-]+/g, "");
    };

    const navigateToEditProduct = (product) => {
        window.location.href = `/sklep/produkty/edytuj/${
            product.product_id
        }/${formatProductNameToSlug(product.name)}`;
    };

    if (loading) {
        return <Loading />;
    }

    if (error) {
        return <p>{error}</p>;
    }

    return (
        <div className="products-list">
            <h1>Moje produkty</h1>
            {Array.isArray(products) && products.length > 0 ? (
                <table className="products-table">
                    <thead>
                        <tr className="table-header">
                            <th></th>
                            <th
                                className="table-header-item"
                                onClick={handleNameHeaderClick}
                            >
                                Nazwa Produktu
                                {filters.name && (
                                    <FontAwesomeIcon
                                        icon={faFilter}
                                        style={{
                                            marginLeft: "8px",
                                            color: "#ccc",
                                            cursor: "pointer",
                                        }}
                                        onClick={() =>
                                            setNameInputVisible(true)
                                        } // Show input on click
                                    />
                                )}
                                {nameInputVisible && (
                                    <div className="dropdown-overlay">
                                        <input
                                            type="text"
                                            value={filters.name}
                                            onChange={handleNameFilterChange}
                                            placeholder="Wpisz nazwę produktu..."
                                            autoFocus
                                            onBlur={() =>
                                                setNameInputVisible(false)
                                            } // Close input field on blur
                                        />
                                    </div>
                                )}
                            </th>
                            <th
                                className="table-header-item"
                                onClick={() => handleSort("price")}
                            >
                                Cena
                                {sortConfig.key === "price" &&
                                    (sortConfig.direction === "asc"
                                        ? " ↑"
                                        : " ↓")}
                            </th>
                            <th
                                className="table-header-item"
                                onClick={() => handleSort("quantity")}
                            >
                                Ilość
                                {sortConfig.key === "quantity" &&
                                    (sortConfig.direction === "asc"
                                        ? " ↑"
                                        : " ↓")}
                            </th>
                            <th
                                className="table-header-item"
                                onClick={() => toggleDropdown("condition")}
                            >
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
                                        style={{
                                            marginLeft: "8px",
                                            color: "#ccc",
                                        }}
                                    />
                                )}
                            </th>
                            <th>Wymiary</th>
                            <th>Waga</th>
                            <th className="table-header-item">Akcje</th>
                        </tr>
                    </thead>
                    <tbody>
                        {sortedProducts.map((product) => (
                            <tr
                                key={product.product_id}
                                className="table-row"
                                onClick={() => navigateToEditProduct(product)}
                                style={{ cursor: "pointer" }}
                                title="Edytuj produkt"
                            >
                                <td className="table-cell">
                                    <div className="productList-image-container">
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
                                <td className="table-cell table-cell-link">
                                    {product.name}
                                </td>
                                <td className="table-cell no-wrap">
                                    {product.price} zł
                                </td>
                                <td className="table-cell">
                                    {product.quantity}
                                </td>
                                <td className="table-cell">
                                    {product.condition}
                                </td>
                                <td className="table-cell no-wrap">
                                    {product.width} x {product.length} x
                                    {product.height}
                                </td>
                                <td className="table-cell">{product.weight}</td>
                                <td className="table-cell action-buttons-cell">
                                    <button
                                        className="action-button"
                                        onClick={(e) => {
                                            e.stopPropagation();
                                            deleteProduct(product.product_id);
                                        }}
                                    >
                                        Usuń
                                    </button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            ) : (
                <p>Brak produktów do wyświetlenia.</p>
            )}

            {/* Use the PaginationComponent here */}
            <PaginationComponent
                currentPage={currentPage}
                totalPages={totalPages}
                handlePageChange={handlePageChange}
            />
        </div>
    );
};

export default ProductsList;
