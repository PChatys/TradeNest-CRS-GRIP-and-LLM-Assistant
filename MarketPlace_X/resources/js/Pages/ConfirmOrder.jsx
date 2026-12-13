import React, { useState, useEffect } from "react";
import Navbar from "@/Components/Navbar";
import Footer from "@/Components/Footer";
import Loading from "@/Components/Loading";
import axios from "axios";
import "../../css/DeliveryAndPayment.css";

export default function ConfirmOrder({ auth, status, orderId, message }) {
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [orderData, setOrderData] = useState(null);

    useEffect(() => {
        const fetchOrderDetails = async () => {
            setLoading(true);
            setError(null);
            try {
                console.log("Fetching order details for orderId:", orderId);

                if (!orderId) {
                    console.error("Brak ID zamówienia.");
                    setError("Brak ID zamówienia.");
                    setLoading(false);
                    return;
                }

                const response = await axios.post(
                    `/api/payment/show_payment_by_order_id`,
                    {
                        orderId: orderId,
                        flags_email: false,
                    }
                );

                console.log("Pełna odpowiedź API:", response);

                if (response.status === 200 && response.data) {
                    console.log("Dane zamówienia:", response.data);
                    setOrderData(response.data);
                } else {
                    const errorMsg =
                        response.data?.message ||
                        "Nie znaleziono danych dotyczących zamówienia.";
                    console.error("Błąd w odpowiedzi API:", errorMsg);
                    setError(errorMsg);
                }
            } catch (error) {
                console.error(
                    "Błąd podczas pobierania szczegółów zamówienia:",
                    error
                );
                setError("Błąd podczas pobierania szczegółów zamówienia.");
            } finally {
                setLoading(false);
            }
        };

        fetchOrderDetails();
    }, [orderId]);

    const redirectToHome = () => {
        window.location.href = route("profile.orders");
    };

    return (
        <>
            <Navbar user={auth.user} />
            <div
                className="confirm-order-container"
                style={{ textAlign: "center", paddingTop: "50px" }}
            >
                <h1 style={{ color: "white", fontSize: " 18px" }}>
                    Zamówienie: {orderId}
                </h1>
                {status && <p>{message}</p>}
                {loading && <Loading />}
                {error && <p className="error">{error}</p>}
                {orderData ? (
                    <>
                        <div className="order-status-icon">
                            {orderData.payment_status ===
                                "Zamówienie opłacone" ||
                            orderData.payment_type.trim() === "Gotówka" ? (
                                <div
                                    className="order-status-icon"
                                    style={{
                                        display: "inline-block",
                                        borderRadius: "50%",
                                        border: "10px solid green",
                                        margin: "15px",
                                        fontSize: "30px",
                                        color: "green",
                                    }}
                                >
                                    <span
                                        role="img"
                                        aria-label="success"
                                        style={{ color: "green" }}
                                    >
                                        ✔️
                                    </span>
                                </div>
                            ) : (
                                <span
                                    role="img"
                                    aria-label="Oczekiwanie na potwierdzenie"
                                    style={{
                                        fontSize: "100px",
                                        color: "orange",
                                    }}
                                >
                                    ⏳
                                </span>
                            )}
                        </div>

                        <div
                            className="order-details"
                            style={{
                                color: "white",
                                textAlign: "center",
                                display: "flex",
                                flexDirection: "column",
                                justifyContent: "center",
                                alignItems: "center",
                                marginTop: "20px",
                            }}
                        >
                            <p>
                                <strong>Status płatności:</strong>
                                {orderData.payment_type.trim() === "Gotówka"
                                    ? ` (Kwota za pobraniem): ${orderData.total} PLN`
                                    : `Opłacone (${orderData.payment_type})`}
                            </p>
                            <p>
                                <strong>Kwota zamówienia:</strong>{" "}
                                {orderData.total} PLN
                            </p>
                        </div>

                        <div
                            className="thank-you-message"
                            style={{
                                marginTop: "30px",
                                color: "white",
                                fontSize: "18px",
                            }}
                        >
                            <p>
                                <strong>
                                    Dziękujemy za zakupy w TradeNest! 😊
                                </strong>
                            </p>
                            <p>Zapraszamy ponownie!</p>
                        </div>

                        <div>
                            <button
                                onClick={redirectToHome}
                                style={{
                                    marginTop: "20px",
                                    padding: "10px 20px",
                                    backgroundColor: "#31363f",
                                    color: "white",
                                    fontSize: "16px",
                                    borderRadius: "5px",
                                }}
                            >
                                Zobacz historię zamówień
                            </button>
                        </div>
                    </>
                ) : (
                    !loading &&
                    !error && <p>Brak danych dotyczących zamówienia.</p>
                )}
            </div>
            <Footer />
        </>
    );
}
