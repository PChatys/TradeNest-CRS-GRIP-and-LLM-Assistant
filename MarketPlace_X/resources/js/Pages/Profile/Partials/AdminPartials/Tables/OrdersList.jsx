import React, { useEffect, useState } from "react";
import axios from "axios";
import Loading from "@/Components/Loading";
import PaginationComponent from "@/Components/PaginationComponent";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faFilter } from "@fortawesome/free-solid-svg-icons";

export default function OrdersList() {
    const [orders, setOrders] = useState([]);
    const [pagination, setPagination] = useState({
        current_page: 1,
        last_page: 1,
        total: 0,
    });
    const [sortConfig, setSortConfig] = useState({ key: "", direction: "asc" });
    const [filters, setFilters] = useState({
        email: "",
    });
    const [loading, setLoading] = useState(true);
    const [emailInputVisible, setEmailInputVisible] = useState(false);
    const [selectedOrderId, setSelectedOrderId] = useState(null);
    const [orderDetails, setOrderDetails] = useState({});

    useEffect(() => {
        const fetchOrders = async (page = 1) => {
            try {
                const response = await axios.get(
                    `/api/order_details/list?page=${page}`
                );
                // Check if response data is in the expected format
                setOrders(response.data.data);
                setPagination({
                    current_page: response.data.current_page,
                    last_page: response.data.last_page,
                    total: response.data.total,
                });
            } catch (error) {
                console.error("Error fetching products:", error);
                setOrders([]); // In case of an error, set categories to an empty array
            } finally {
                setLoading(false);
            }
        };
        fetchOrders(pagination.current_page);
    }, [pagination.current_page]);

    const fetchOrderDetails = async (orderId) => {
        try {
            const response = await axios.get(
                `/api/order_details/list_items?order_id=${orderId}`
            );
            const data = response.data;

            if (Array.isArray(data) && data.length > 0) {
                setOrderDetails((prevDetails) => ({
                    ...prevDetails,
                    [orderId]: data,
                }));
            } else {
                console.warn("Brak danych w odpowiedzi API.");
                setOrderDetails((prevDetails) => ({
                    ...prevDetails,
                    [orderId]: [],
                }));
            }
        } catch (error) {
            console.error(
                `Błąd podczas pobierania szczegółów zamówienia ${orderId}:`,
                error
            );
            setOrderDetails((prevDetails) => ({
                ...prevDetails,
                [orderId]: [],
            }));
        }
    };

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

    const handleEmailFilterChange = (e) => {
        setFilters({ ...filters, email: e.target.value });
    };

    const filteredOrders = orders.filter((order) => {
        return (
            filters.email === "" ||
            (order.user.email &&
                order.user.email
                    .toLowerCase()
                    .includes(filters.email.toLowerCase()))
        );
    });

    const sortedOrders = [...filteredOrders].sort((a, b) => {
        if (sortConfig.key) {
            const aValue = a[sortConfig.key];
            const bValue = b[sortConfig.key];
            if (aValue < bValue) return sortConfig.direction === "asc" ? -1 : 1;
            if (aValue > bValue) return sortConfig.direction === "asc" ? 1 : -1;
        }
        return 0;
    });

    const handleEmailHeaderClick = () => {
        setEmailInputVisible(!emailInputVisible);
    };

    const handleRowClick = (orderId) => {
        setSelectedOrderId(selectedOrderId === orderId ? null : orderId); // Toggle visibility of options
        if (!orderDetails[orderId]) {
            fetchOrderDetails(orderId);
        }
        console.log(orderDetails);
    };

    if (loading) return <Loading />;

    return (
        <>
            <h2>Lista zamówień</h2>
            <table className="mainTable">
                <thead>
                    <tr>
                        <th>Id zamówienia</th>
                        <th>Id użytkownika</th>
                        <th onClick={handleEmailHeaderClick}>
                            Email
                            {filters.email && (
                                <FontAwesomeIcon
                                    icon={faFilter}
                                    style={{
                                        marginLeft: "8px",
                                        color: "#ccc",
                                        cursor: "pointer",
                                    }}
                                    onClick={() => setEmailInputVisible(true)} // Show input on click
                                />
                            )}
                            {emailInputVisible && (
                                <div className="dropdown-overlay">
                                    <input
                                        type="text"
                                        value={filters.email}
                                        onChange={handleEmailFilterChange}
                                        placeholder="Wpisz nazwę..."
                                        autoFocus
                                        onBlur={() =>
                                            setEmailInputVisible(false)
                                        } // Close input field on blur
                                    />
                                </div>
                            )}
                        </th>
                        <th>Kwota całkowita</th>
                        <th>Rodzaj dostawy</th>
                        <th>Id płatności</th>
                        <th>Status zamówienia</th>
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
                    {sortedOrders.map((order) => (
                        <React.Fragment key={order.order_id}>
                            <tr
                                onClick={() => handleRowClick(order.order_id)}
                                className={`user-row ${
                                    selectedOrderId === order.order_id
                                        ? "expanded one"
                                        : ""
                                } `}
                            >
                                <td>{order.order_id}</td>
                                <td>{order.user_id}</td>
                                <td>{order.user.email}</td>
                                <td>{order.total}</td>
                                <td>{order.delivery_type}</td>
                                <td>{order.payment_id}</td>
                                <td>{order.order_status}</td>
                                <td>
                                    {new Date(
                                        order.created_at
                                    ).toLocaleString()}
                                </td>
                                <td>
                                    {new Date(
                                        order.updated_at
                                    ).toLocaleString()}
                                </td>
                            </tr>
                            {selectedOrderId === order.order_id && (
                                <>
                                    <tr className="user-row expanded">
                                        <td colSpan="9">
                                            <p className="orderedProducts">
                                                Produkty zamówienia:
                                            </p>
                                            {orderDetails[order.order_id]
                                                ?.length > 0 ? (
                                                orderDetails[
                                                    order.order_id
                                                ].map((seller, sellerIndex) => (
                                                    <div
                                                        key={sellerIndex}
                                                        className="seller-section"
                                                    >
                                                        <p>
                                                            Sprzedawca ID:{" "}
                                                            {seller.seller_id}
                                                        </p>
                                                        <table className="orderedProductsTable">
                                                            <thead>
                                                                <tr>
                                                                    <th></th>
                                                                    <th>
                                                                        Nazwa
                                                                        produktu
                                                                    </th>
                                                                    <th>
                                                                        Ilość
                                                                    </th>
                                                                    <th>
                                                                        Cena za
                                                                        sztukę
                                                                        (PLN)
                                                                    </th>
                                                                    <th>
                                                                        Łączna
                                                                        cena
                                                                        (PLN)
                                                                    </th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                {seller.products.map(
                                                                    (
                                                                        product,
                                                                        index
                                                                    ) => (
                                                                        <tr
                                                                            key={
                                                                                index
                                                                            }
                                                                        >
                                                                            <td>
                                                                                <div className="productsList-image-container">
                                                                                    <img
                                                                                        src={
                                                                                            product
                                                                                                .product
                                                                                                .image
                                                                                                .path ||
                                                                                            "../../images/digital-picture.png"
                                                                                        }
                                                                                        alt={
                                                                                            product
                                                                                                .product
                                                                                                .name ||
                                                                                            "Product image"
                                                                                        }
                                                                                        className="product-image"
                                                                                    />
                                                                                </div>
                                                                            </td>
                                                                            <td>
                                                                                {
                                                                                    product
                                                                                        .product
                                                                                        .name
                                                                                }
                                                                            </td>
                                                                            <td>
                                                                                {
                                                                                    product.quantity
                                                                                }
                                                                            </td>
                                                                            <td>
                                                                                {(
                                                                                    parseFloat(
                                                                                        product.price
                                                                                    ) /
                                                                                    product.quantity
                                                                                ).toFixed(
                                                                                    2
                                                                                )}
                                                                            </td>
                                                                            <td>
                                                                                {parseFloat(
                                                                                    product.price
                                                                                ).toFixed(
                                                                                    2
                                                                                )}
                                                                            </td>
                                                                        </tr>
                                                                    )
                                                                )}
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                ))
                                            ) : (
                                                <p>Brak produktów</p>
                                            )}
                                        </td>
                                    </tr>
                                </>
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
