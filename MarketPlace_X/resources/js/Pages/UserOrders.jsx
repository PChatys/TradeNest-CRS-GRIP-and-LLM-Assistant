import React, { useEffect, useState } from "react";
import axios from "axios";
import Navbar from "@/Components/Navbar";
import ProductsNav from "@/Components/ProductsNav";
import Footer from "@/Components/Footer";
import PaginationComponent from "@/Components/PaginationComponent";
import Loading from "@/Components/Loading";
import LoadingDots from "@/Components/LoadingDots";
import LoadFavoritesToSessionStorage from "@/Components/LoadFavoritesToSessionStorage";
import Toast from "@/Components/Toast";
import MyShopNavbar from "@/Components/MyShopNavbar";
import "../../css/UserOrders.css";

const UserOrders = ({ auth }) => {
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [orders, setOrders] = useState([]);
    const [pagination, setPagination] = useState({
        current_page: 1,
        last_page: 1,
        total: 0,
    });
    const [toastType, setToastType] = useState(null);
    const [toastMessage, setToastMessage] = useState("");
    const [isProcessing, setIsProcessing] = useState(false);

    const triggerToast = (type, message) => {
        setToastType(null);
        setToastMessage("");

        setTimeout(() => {
            setToastType(type);
            setToastMessage(message);
        }, 100);
    };

    const fetchOrders = async (page = 1) => {
        if (!auth.user?.id) return;
        try {
            setLoading(true);
            const response = await axios.get(
                `/api/order_details/list/user?user_id=${auth.user.id}&page=${page}`
            );

            if (response.data.success === false) {
                setOrders([]);
                setError("Brak zamówień");
                return;
            }

            if (Array.isArray(response.data.data)) {
                // Sort orders by creation date (newest first)
                const sortedOrders = response.data.data.sort((a, b) => {
                    const dateA = new Date(a.create_at);
                    const dateB = new Date(b.create_at);
                    return dateB - dateA; // Sorting in descending order (newest first)
                });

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

    const handleCategoryChange = (categoryType, categoryId, categoryName) => {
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

    useEffect(() => {
        fetchOrders(pagination.current_page);
    }, [pagination.current_page]);

    const handlePageChange = (event, value) => {
        setPagination((prev) => ({ ...prev, current_page: value })); // Update current page
    };

    const handleReturnPayment = async (orderId) => {
        try {
            const paymentResponse = await axios.get("/payment", {
                params: { order_id: orderId }, // Przekaz ID zamówienia
            });

            // Sprawdź czy płatność została zainicjowana
            if (paymentResponse.data.status === "SUCCESS") {
                const redirectUrl = paymentResponse.data.redirectUri;

                // 3. Przekieruj użytkownika na stronę płatności
                window.location.href = redirectUrl;
            } else {
                console.error(
                    "Payment initialization failed:",
                    paymentResponse.data
                );
            }
        } catch (error) {
            console.error("Błąd przy ponownym uruchamianiu płatności:", error);
        }
    };

    const handleStatusChange = async (orderId, status) => {
        setIsProcessing(true);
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
                            ? { ...order, order_status: "Zamówienie anulowane" }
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
        } finally {
            setIsProcessing(false);
        }
    };

    return (
        <>
            <LoadFavoritesToSessionStorage userId={auth.user.id} />
            <Navbar user={auth.user} />
            <ProductsNav onCategoryChange={handleCategoryChange} />
            <MyShopNavbar type="myOrders" />
            <div className="user-orders-container">
                <h1>Moje zamówienia</h1>
                <div className="user-orders">
                    {loading ? (
                        <Loading />
                    ) : orders.length > 0 ? (
                        orders.map((order) => (
                            <div key={order.order_id} className="order-card">
                                <h2 className="order-date">
                                    Data złożenia zamówienia:{" "}
                                    {new Date(
                                        order.create_at
                                    ).toLocaleDateString("pl-PL", {
                                        year: "numeric",
                                        month: "long",
                                        day: "numeric",
                                        hour: "2-digit",
                                        minute: "2-digit",
                                    })}
                                </h2>
                                <h3>Zamówienie: {order.order_id}</h3>
                                <p>Sprzedawca: {order.company_name}</p>
                                <p
                                    className={`order-status ${order.order_status
                                        .toLowerCase()
                                        .replace(/ /g, "-")}`}
                                >
                                    Status: {order.order_status}
                                </p>

                                {["Oczekuje na płatność"].includes(
                                    order.order_status
                                ) && (
                                    <button
                                        onClick={() =>
                                            handleReturnPayment(order.order_id)
                                        }
                                        className="order-card-button"
                                    >
                                        Ponów płatność
                                    </button>
                                )}

                                {[
                                    "Zamówienie opłacone",
                                    "Płatność za pobraniem",
                                ].includes(order.order_status) && (
                                    <button
                                        className="order-card-button"
                                        onClick={() =>
                                            handleStatusChange(
                                                order.order_id,
                                                "cancelled"
                                            )
                                        }
                                        disabled={isProcessing}
                                    >
                                        {isProcessing ? (
                                            <LoadingDots />
                                        ) : (
                                            "Anuluj Zamówienie"
                                        )}
                                    </button>
                                )}

                                <table className="order-products-table">
                                    <tbody>
                                        {order.products.map(
                                            (product, index) => (
                                                <tr key={index}>
                                                    <td>
                                                        {product.product.name}
                                                    </td>
                                                    <td>{product.price} zł</td>
                                                    <td>x{product.quantity}</td>
                                                    <td className="right">
                                                        <div className="order-image-container">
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
                                                                        .name
                                                                }
                                                                className="product-image"
                                                            />
                                                        </div>
                                                    </td>
                                                </tr>
                                            )
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        ))
                    ) : (
                        <p>{error || "Brak zamówień do wyświetlenia."}</p>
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
            <Footer />
            <Toast type={toastType} message={toastMessage} />
        </>
    );
};

export default UserOrders;
