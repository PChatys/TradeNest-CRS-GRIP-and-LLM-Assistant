import React, { useState, useEffect } from "react";
import axios from "axios";
import Footer from "@/Components/Footer";
import MyShopNavbar from "./Profile/Partials/MyShopPartials/MyShopNavbar";
import PaginationComponent from "@/Components/PaginationComponent";
import Loading from "@/Components/Loading";
import MyShopNavigation from "./Profile/Partials/MyShopPartials/MyShopNavigation";
import Toast from "@/Components/Toast";
import "../../css/MyShop.css";

export default function MyShopOrders({ auth }) {
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [pagination, setPagination] = useState({
        current_page: 1,
        last_page: 1,
        total: 0,
    });
    const [sellerId, setSellerId] = useState(null);
    const [orders, setOrders] = useState([]);
    const [expandedOrderId, setExpandedOrderId] = useState(null);
    const [orderDetails, setOrderDetails] = useState({});
    const [orderPackages, setOrderPackages] = useState({});
    const [sortOrder, setSortOrder] = useState("desc");
    const [toastType, setToastType] = useState(null);
    const [toastMessage, setToastMessage] = useState("");

    const triggerToast = (type, message) => {
        setToastType(null);
        setToastMessage("");

        setTimeout(() => {
            setToastType(type);
            setToastMessage(message);
        }, 100);
    };

    useEffect(() => {
        const fetchSellerInfo = async () => {
            setLoading(true);
            try {
                const response = await axios.get(
                    `/api/sellers/show?user_id=${auth.user.id}`
                );
                if (response.data.success && response.data.seller) {
                    setSellerId(response.data.seller.seller_id);
                } else {
                    setError("Nie znaleziono sprzedawcy.");
                }
            } catch (error) {
                console.error("Failed to fetch seller information:", error);
                setError("Błąd podczas pobierania informacji o sprzedawcy.");
            } finally {
                setLoading(false);
            }
        };

        if (auth.user?.id) {
            fetchSellerInfo();
        }
    }, [auth.user.id]);

    const fetchOrders = async (page = 1) => {
        if (!sellerId) return;

        try {
            setLoading(true);
            const response = await axios.get(
                `/api/order_details/seller?seller_id=${sellerId}&page=${page}`
            );
            if (response.data.success === false) {
                setOrders([]);
                setError("Brak zamówień");
                return;
            }

            if (response.data && Array.isArray(response.data.data)) {
                const sortedOrders = response.data.data.sort((a, b) =>
                    sortOrder === "asc"
                        ? new Date(a.created_at) - new Date(b.created_at)
                        : new Date(b.created_at) - new Date(a.created_at)
                );
                setOrders(sortedOrders);
                setPagination({
                    current_page: response.data.current_page,
                    last_page: response.data.last_page,
                    total: response.data.total,
                });
            } else {
                setOrders([]);
                setError("Wystąpił błąd podczas ładowania zamówień.");
            }
        } catch (error) {
            console.error("Error fetching orders:", error);
            setError(
                "Wystąpił błąd podczas ładowania zamówień. Spróbuj ponownie później."
            );
            setOrders([]);
        } finally {
            setLoading(false);
        }
    };

    // Fetch orders only when sellerId is not null
    useEffect(() => {
        fetchOrders(pagination.current_page);
    }, [sellerId, pagination.current_page, sortOrder]);

    const fetchOrderDetails = async (orderId) => {
        try {
            const response = await axios.get(
                `/api/order_details/list/seller?seller_id=${sellerId}&order_id=${orderId}`
            );

            const data = response.data;

            if (data[orderId]) {
                const products = Array.isArray(data[orderId]?.products)
                    ? data[orderId]?.products
                    : [];
                const deliveries = Array.isArray(data[orderId]?.deliveries)
                    ? data[orderId]?.deliveries
                    : [];

                setOrderDetails((prevDetails) => ({
                    ...prevDetails,
                    [orderId]: products,
                }));
                setOrderPackages((prevPackages) => ({
                    ...prevPackages,
                    [orderId]: deliveries,
                }));
            } else {
                console.warn("Brak produktów dla zamówienia:", orderId);
                setOrderDetails((prevDetails) => ({
                    ...prevDetails,
                    [orderId]: [],
                }));
                setOrderPackages((prevDetails) => ({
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
            setOrderPackages((prevDetails) => ({
                ...prevDetails,
                [orderId]: [],
            }));
        }
    };

    useEffect(() => {
        console.log("Aktualne szczegóły zamówień:", orderDetails);
        console.log("Aktualne szczegóły paczek:", orderPackages);
    }, [orderDetails, orderPackages]);

    const handleStatusChange = async (orderId, status) => {
        const statusMapping = {
            in_preparation: "W trakcie realizacji",
            shipped: "Zamówienie wysłane",
        };

        const mappedStatus = statusMapping[status] || status;

        try {
            const response = await axios.post(
                `/api/order/change_status_order?order_id=${orderId}&status=${status}&user_id=${auth.user.id}`
            );

            const data = await response.data;

            if (data.success) {
                triggerToast("success", data.message);
                setOrders((prevOrders) =>
                    prevOrders.map((order) =>
                        order.order_id === orderId
                            ? { ...order, status_order: mappedStatus }
                            : order
                    )
                );
            } else {
                triggerToast("error", data.message);
            }
        } catch (error) {
            console.error("Błąd podczas zmiany statusu zamówienia:", error);
            triggerToast(
                "error",
                "Wystąpił błąd podczas zmiany statusu zamówienia."
            );
        }
    };

    const handleSort = () => {
        setSortOrder((prevOrder) => (prevOrder === "asc" ? "desc" : "asc"));
    };

    const handlePageChange = (event, value) => {
        setPagination((prev) => ({ ...prev, current_page: value })); // Update current page
    };

    const handleRowClick = (orderId) => {
        setExpandedOrderId((prev) => (prev === orderId ? null : orderId));
        if (!orderDetails[orderId]) {
            fetchOrderDetails(orderId); // Pobierz szczegóły zamówienia
        }
    };

    if (loading) {
        return (
            <>
                <MyShopNavbar user={auth.user} sellerId={sellerId} />
                <div className="myshop-container">
                    <MyShopNavigation sellerId={sellerId} />
                    <div className="myshop-right-container">
                        <div className="myshop-rating-list">
                            <Loading />
                        </div>
                    </div>
                </div>
                <Footer />
            </>
        );
    }

    if (error) {
        return (
            <>
                <MyShopNavbar user={auth.user} sellerId={sellerId} />
                <div className="myshop-container">
                    <MyShopNavigation sellerId={sellerId} />
                    <div className="myshop-right-container">
                        <div className="myshop-rating-list">
                            <p>{error}</p>
                        </div>
                    </div>
                </div>
                <Footer />
            </>
        );
    }

    return (
        <>
            <MyShopNavbar user={auth.user} sellerId={sellerId} />
            <div className="myshop-container">
                <MyShopNavigation sellerId={sellerId} />
                <div className="myshop-right-container">
                    <div className="myshop-orders-list">
                        <h1>Zamówienia</h1>
                        <table className="orders-table">
                            <thead>
                                <tr>
                                    <th>Numer Zamówienia</th>
                                    <th>Status</th>
                                    <th>Łączna Kwota</th>
                                    <th
                                        onClick={handleSort}
                                        style={{ cursor: "pointer" }}
                                    >
                                        Data Utworzenia{" "}
                                        {sortOrder === "asc" ? "↑" : "↓"}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {orders.map((order) => (
                                    <React.Fragment key={order.order_id}>
                                        <tr
                                            onClick={() =>
                                                handleRowClick(order.order_id)
                                            }
                                            className={`order-row ${
                                                expandedOrderId ===
                                                order.order_id
                                                    ? "expanded"
                                                    : ""
                                            }`}
                                        >
                                            <td>{order.order_id}</td>
                                            <td
                                                className={`status_order ${order.status_order
                                                    .toLowerCase()
                                                    .replace(/ /g, "-")}`}
                                            >
                                                {order.status_order}
                                            </td>
                                            <td>{order.total} PLN</td>
                                            <td>
                                                {new Date(
                                                    order.created_at
                                                ).toLocaleString()}
                                            </td>
                                        </tr>
                                        {expandedOrderId === order.order_id && (
                                            <>
                                                {order.status_order !==
                                                    "Zamówienie anulowane" &&
                                                    order.status_order !==
                                                        "Zamówienie dostarczone" &&
                                                    order.status_order !==
                                                        "Oczekuje na płatność" && (
                                                        <tr className="order-actions-row">
                                                            <td colSpan="4">
                                                                Status:
                                                                <button
                                                                    className="order-actions-button"
                                                                    onClick={() =>
                                                                        handleStatusChange(
                                                                            order.order_id,
                                                                            "in_preparation"
                                                                        )
                                                                    }
                                                                >
                                                                    W trakcie
                                                                    realizacji
                                                                </button>
                                                                <button
                                                                    className="order-actions-button"
                                                                    onClick={() =>
                                                                        handleStatusChange(
                                                                            order.order_id,
                                                                            "shipped"
                                                                        )
                                                                    }
                                                                >
                                                                    Wysłane
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    )}
                                                <tr className="order-details-row">
                                                    <td colSpan="4">
                                                        <ul>
                                                            <li>
                                                                Id płatności:{" "}
                                                                {
                                                                    order
                                                                        .detail_order
                                                                        .payment_id
                                                                }
                                                            </li>
                                                            <li>
                                                                Typ Dostawy:{" "}
                                                                {
                                                                    order
                                                                        .detail_order
                                                                        .delivery_type
                                                                }
                                                            </li>
                                                            <li>-</li>
                                                            <li>
                                                                {
                                                                    order
                                                                        .detail_order
                                                                        .user
                                                                        .email
                                                                }
                                                            </li>
                                                            <li>
                                                                {
                                                                    order
                                                                        .detail_order
                                                                        .name
                                                                }{" "}
                                                                {
                                                                    order
                                                                        .detail_order
                                                                        .surname
                                                                }
                                                            </li>
                                                            <li>
                                                                Tel:{" "}
                                                                {
                                                                    order
                                                                        .detail_order
                                                                        .phone_number
                                                                }
                                                            </li>
                                                            <li>
                                                                Ul.{" "}
                                                                {
                                                                    order
                                                                        .detail_order
                                                                        .street
                                                                }{" "}
                                                                {
                                                                    order
                                                                        .detail_order
                                                                        .house_number
                                                                }
                                                                {" / "}
                                                                {
                                                                    order
                                                                        .detail_order
                                                                        .apartment_number
                                                                }
                                                            </li>
                                                            <li>
                                                                {
                                                                    order
                                                                        .detail_order
                                                                        .city
                                                                }{" "}
                                                                {
                                                                    order
                                                                        .detail_order
                                                                        .zip_code
                                                                }
                                                            </li>
                                                            <li>-</li>
                                                            <li>
                                                                Firma:{" "}
                                                                {
                                                                    order
                                                                        .detail_order
                                                                        .company_name
                                                                }
                                                            </li>
                                                            <li>
                                                                NIP:{" "}
                                                                {
                                                                    order
                                                                        .detail_order
                                                                        .NIP
                                                                }
                                                            </li>
                                                        </ul>

                                                        <p className="orderedProducts">
                                                            Paczki zamówienia:
                                                        </p>
                                                        <table className="orderedProductsTable">
                                                            {orderPackages[
                                                                order.order_id
                                                            ] ? (
                                                                <thead>
                                                                    <tr>
                                                                        <th>
                                                                            Przewożnik
                                                                        </th>
                                                                        <th>
                                                                            Ilość
                                                                        </th>
                                                                        <th>
                                                                            Cena
                                                                        </th>
                                                                        <th>
                                                                            Wymiary
                                                                        </th>
                                                                    </tr>
                                                                </thead>
                                                            ) : null}

                                                            <tbody>
                                                                {orderPackages[
                                                                    order
                                                                        .order_id
                                                                ] ? (
                                                                    orderPackages[
                                                                        order
                                                                            .order_id
                                                                    ].length >
                                                                    0 ? (
                                                                        orderPackages[
                                                                            order
                                                                                .order_id
                                                                        ].map(
                                                                            (
                                                                                delivery
                                                                            ) => (
                                                                                <tr
                                                                                    key={
                                                                                        delivery.delivery_id
                                                                                    }
                                                                                >
                                                                                    <td>
                                                                                        {
                                                                                            delivery.package_company
                                                                                        }
                                                                                    </td>
                                                                                    <td>
                                                                                        {
                                                                                            delivery.quantity
                                                                                        }
                                                                                    </td>
                                                                                    <td>
                                                                                        {
                                                                                            delivery.package_price
                                                                                        }
                                                                                    </td>
                                                                                    <td>
                                                                                        {delivery.package_width +
                                                                                            "x" +
                                                                                            delivery.package_length +
                                                                                            "x" +
                                                                                            delivery.package_height}
                                                                                    </td>
                                                                                </tr>
                                                                            )
                                                                        )
                                                                    ) : (
                                                                        <tr>
                                                                            <td colSpan="4">
                                                                                Brak
                                                                                przesyłek
                                                                            </td>
                                                                        </tr>
                                                                    )
                                                                ) : (
                                                                    <tr>
                                                                        <td colSpan="4">
                                                                            Ładowanie
                                                                            przesyłek...
                                                                        </td>
                                                                    </tr>
                                                                )}
                                                            </tbody>
                                                        </table>

                                                        <p className="orderedProducts">
                                                            Produkty zamówienia:
                                                        </p>
                                                        <table className="orderedProductsTable">
                                                            {orderDetails[
                                                                order.order_id
                                                            ] ? (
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
                                                                            Cena
                                                                            za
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
                                                            ) : null}

                                                            <tbody>
                                                                {orderDetails[
                                                                    order
                                                                        .order_id
                                                                ] ? (
                                                                    orderDetails[
                                                                        order
                                                                            .order_id
                                                                    ].length >
                                                                    0 ? (
                                                                        orderDetails[
                                                                            order
                                                                                .order_id
                                                                        ].map(
                                                                            (
                                                                                product
                                                                            ) => (
                                                                                <tr
                                                                                    key={
                                                                                        product.product_id
                                                                                    }
                                                                                >
                                                                                    <td>
                                                                                        <div className="product-image-container">
                                                                                            <img
                                                                                                src={
                                                                                                    product
                                                                                                        .product
                                                                                                        .image
                                                                                                        ?.path ||
                                                                                                    "../../images/digital-picture.png"
                                                                                                }
                                                                                                alt={
                                                                                                    product.name ||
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
                                                                                            product.price /
                                                                                            product.quantity
                                                                                        ).toFixed(
                                                                                            2
                                                                                        )}
                                                                                    </td>
                                                                                    <td>
                                                                                        {
                                                                                            product.price
                                                                                        }
                                                                                    </td>
                                                                                </tr>
                                                                            )
                                                                        )
                                                                    ) : (
                                                                        <tr>
                                                                            <td colSpan="4">
                                                                                Brak
                                                                                produktów
                                                                            </td>
                                                                        </tr>
                                                                    )
                                                                ) : (
                                                                    <tr>
                                                                        <td colSpan="4">
                                                                            Ładowanie
                                                                            produktów...
                                                                        </td>
                                                                    </tr>
                                                                )}
                                                            </tbody>
                                                        </table>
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
                    </div>
                </div>
            </div>
            <Footer />
            <Toast type={toastType} message={toastMessage} />
        </>
    );
}
