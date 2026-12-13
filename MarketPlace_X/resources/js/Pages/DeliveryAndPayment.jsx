import React, { useState, useEffect } from "react";
import { usePage } from "@inertiajs/react";
import { Link } from "@inertiajs/react";
import DeliveryAndPaymentNavbar from "./Profile/Partials/DeliveryAndPaymentPartials/DeliveryAndPaymentNavbar";
import Footer from "@/Components/Footer";
import RecipientCart from "@/Pages/Profile/Partials/DeliveryAndPaymentPartials/RecipientCart";
import "../../css/DeliveryAndPayment.css";
import Loading from "@/Components/Loading";
import LoadingDots from "@/Components/LoadingDots";
import Toast from "@/Components/Toast";

export default function DeliveryAndPayment({ auth }) {
    const { userId } = usePage().props;
    const [loading, setLoading] = useState(true);
    const [toastType, setToastType] = useState(null);
    const [toastMessage, setToastMessage] = useState("");
    const [cart, setCart] = useState([]);
    const [totalProductsPrice, setTotalProductsPrice] = useState(0);
    const [totalDeliveryPrice, setTotalDeliveryPrice] = useState(0);
    const [totaPrice, setTotalPrice] = useState(0);
    const [deliveryAddress, setDeliveryAddress] = useState(null);
    const [deliveryType, setDeliveryType] = useState([]);
    const [paymentType, setPaymentType] = useState(null);
    const [isProcessing, setIsProcessing] = useState(false);
    const [availableDelivery, setAvailableDelivery] = useState(null);

    const displayed = new Set();

    const maxPayment = 15000;

    const triggerToast = (type, message) => {
        setToastType(null);
        setToastMessage("");

        setTimeout(() => {
            setToastType(type);
            setToastMessage(message);
        }, 100);
    };

    // Logos state
    const [logos] = useState({
        dhl: "../../images/logos/dhl-logo.webp",
        dpd: "../../images/logos/dpd-logo.webp",
        fedex: "../../images/logos/fedex-logo.webp",
        payu: "../../images/logos/payu-logo.webp",
        blik: "../../images/logos/blik-logo.webp",
    });

    const fetchCart = async () => {
        if (!userId) {
            console.error("User ID is not defined.");
            return;
        }
        setLoading(true);
        try {
            const cartResponse = await axios.get(
                `/api/basket/show_by_user_id/${userId}`
            );
            const cartItemsGroupedBySeller = cartResponse.data;

            // Calculate total price using the helper function
            const total = calculateTotalProductsPrice(cartItemsGroupedBySeller);
            setTotalProductsPrice(total); // Set the total price in state

            setCart(cartItemsGroupedBySeller);
        } catch (error) {
            console.error("Error fetching cart:", error);
        }
        try {
            const response = await axios.get(
                `/api/package/calculating_package_size?user_id=${auth.user.id}`
            );

            const data = await response.data;

            setAvailableDelivery(data);

            if (data.length > 0 && data[0].type_search === "none") {
                triggerToast("error", "Brak opcji dostawy!");
            }
        } catch (error) {
            console.error("Błąd podczas wyboru dostawy:", error);
            triggerToast(
                "error",
                "Wystąpił błąd podczas podczas wyboru dostawy."
            );
        }
        setLoading(false);
    };

    // Helper function to calculate total price
    const calculateTotalProductsPrice = (cartItems) => {
        return cartItems.reduce((sum, sellerGroup) => {
            return (
                sum +
                sellerGroup.products.reduce(
                    (groupSum, item) =>
                        groupSum + item.product.price * item.quantity,
                    0
                )
            );
        }, 0);
    };

    useEffect(() => {
        fetchCart();
    }, [userId]);

    const handleBuyAndPayClick = async () => {
        const allDeliveryTypes = availableDelivery.map(
            (delivery) => `${delivery.seller_id}-${delivery.type_search}`
        );
        const allDeliveriesSelected = allDeliveryTypes.every((uniqueKey) => {
            const radioButton = document.querySelector(
                `input[name="delivery-${uniqueKey}"]:checked`
            );
            return radioButton !== null;
        });

        if (!allDeliveriesSelected) {
            triggerToast(
                "warning",
                "Wszystkie metody dostawy muszą być wybrane."
            );
            return;
        }

        if (!paymentType) {
            triggerToast("warning", "Wybierz metodę płatności.");
            return;
        }
        if (!deliveryAddress) {
            triggerToast("warning", "Nie wybrano adresu dostawy.");
            return;
        }

        setIsProcessing(true);

        try {
            // 1. Utwórz zamówienie
            const orderResponse = await axios.post("/api/order_details/add", {
                user_id: userId,
                name: deliveryAddress.name,
                surname: deliveryAddress.surname,
                phone_number: deliveryAddress.phone_number,
                street: deliveryAddress.street,
                house_number: deliveryAddress.house_number,
                apartment_number: deliveryAddress.apartment_number,
                city: deliveryAddress.city,
                zip_code: deliveryAddress.zip_code,
                company_name: deliveryAddress.company_name,
                NIP: deliveryAddress.NIP,
                delivery_type: deliveryType,
                payment_type: paymentType,
                company: null,
                status: null,
            });

            // Sprawdź czy zamówienie zostało utworzone
            if (orderResponse.data.success) {
                // console.log(orderResponse.data.message); // Wyświetl komunikat o sukcesie
                const orderId = orderResponse.data.order_id;
                // console.log("Order ID: ", orderId); // Sprawdź order_id w konsoli

                if (paymentType !== "Gotówka") {
                    // 2. Utwórz płatność kartą lub BLIK
                    try {
                        const paymentResponse = await axios.get("/payment", {
                            params: {
                                order_id: orderId, // Przekaz ID zamówienia
                                type: paymentType === "BLIK" ? "PBL" : null, // Jeśli BLIK, ustaw typ na "PBL"
                                value: paymentType === "BLIK" ? "blik" : null, // Jeśli BLIK, ustaw wartość na "blik"
                            },
                        });

                        // Sprawdź, czy płatność została zainicjowana
                        if (paymentResponse.data.status === "SUCCESS") {
                            const redirectUrl =
                                paymentResponse.data.redirectUri;

                            // 3. Przekieruj użytkownika na stronę płatności
                            window.location.href = redirectUrl;
                        } else {
                            console.error(
                                "Payment initialization failed:",
                                paymentResponse.data
                            );
                            triggerToast(
                                "error",
                                "Nie udało się zainicjować płatności. Spróbuj ponownie."
                            );
                        }
                    } catch (error) {
                        console.error(
                            "Błąd przy inicjalizacji płatności:",
                            error
                        );
                        // Obsługa błędu dla użytkownika
                        triggerToast(
                            "error",
                            "Wystąpił błąd podczas przetwarzania płatności. Spróbuj ponownie."
                        );
                    }
                } else {
                    // 2. Utwórz płatność za pobraniem
                    try {
                        const ChangeStatusCash = await axios.post(
                            "/api/payment/change_status_cash",
                            {
                                order_id: orderId,
                                flags_email: true,
                            }
                        );

                        sessionStorage.setItem(
                            "orderId",
                            ChangeStatusCash.data.orderId
                        );

                        if (ChangeStatusCash.data.status === "SUCCESS") {
                            // console.log(
                            //     "Status płatności za pobraniem zaktualizowany: " +
                            //         ChangeStatusCash.data.orderId
                            // );

                            // Wywołaj kontroler, który zajmie się przekierowaniem
                            try {
                                const redirectResponse = await axios.get(
                                    `/get-session?orderId=${orderId}`
                                );
                                window.location.href = `/order/confirm_order?orderId=${orderId}`;

                                // console.log(
                                //     "Przekierowano na stronę zamówienia:",
                                //     redirectResponse
                                // );
                            } catch (redirectError) {
                                console.error(
                                    "Błąd podczas wywoływania przekierowania w /get-session:",
                                    redirectError
                                );
                                triggerToast(
                                    "error",
                                    "Wystąpił problem podczas przekierowania."
                                );
                            }
                        } else {
                            console.error(
                                "Błąd przy zmianie statusu płatności za pobraniem:",
                                ChangeStatusCash.data
                            );
                            triggerToast(
                                "error",
                                "Nie udało się zmienić statusu płatności za pobraniem."
                            );
                        }
                    } catch (error) {
                        console.error(
                            "Błąd przy płatności za pobraniem:",
                            error
                        );
                        triggerToast(
                            "error",
                            "Wystąpił błąd podczas przetwarzania płatności za pobraniem."
                        );
                    }
                }
            } else {
                console.error(
                    "Order creation failed:",
                    orderResponse.data.message
                );
            }
        } catch (error) {
            console.error("Error during order or payment process:", error);
        } finally {
            setIsProcessing(false);
        }
    };

    const formatProductNameToSlug = (name) => {
        return name
            .toLowerCase()
            .replace(/\s+/g, "-")
            .replace(/[^\w-]+/g, "");
    };

    const formatProductCount = (count) => {
        if (count === 1) return "1 produkt";
        if (count >= 2 && count <= 4) return `${count} produkty`;
        return `${count} produktów`;
    };

    const calculateSellerTotalPrice = (products) => {
        return products.reduce((total, item) => {
            return total + item.quantity * item.product.price;
        }, 0);
    };

    const handleDeliveryType = (
        name,
        product_id,
        user_id,
        seller_id,
        package_id,
        quantity,
        price
    ) => {
        setDeliveryType((prev) => {
            const updated = prev.filter(
                (entry) =>
                    !(entry.seller_id === seller_id && entry.name === name)
            );

            updated.push({
                name,
                product_id,
                user_id,
                seller_id,
                package_id,
                quantity,
                price,
            });

            return updated;
        });
    };

    useEffect(() => {
        const totalPrice = deliveryType.reduce(
            (sum, entry) =>
                sum + (parseFloat(entry.price) * entry.quantity || 0),
            0
        );
        setTotalDeliveryPrice(parseFloat(totalPrice.toFixed(2)));
    }, [deliveryType]);

    useEffect(() => {
        const combinedPrice =
            parseFloat(totalDeliveryPrice) + parseFloat(totalProductsPrice);
        setTotalPrice(parseFloat(combinedPrice.toFixed(2)));
    }, [totalDeliveryPrice, totalProductsPrice]);

    if (loading) {
        return (
            <>
                <DeliveryAndPaymentNavbar user={auth.user} />
                <Loading />
                <Footer />
            </>
        );
    }
    return (
        <>
            <DeliveryAndPaymentNavbar user={auth.user} />
            <div className="DeliveryAndPayment-container">
                <div className="left-container">
                    <RecipientCart
                        userId={auth.user.id}
                        deliveryAddress={deliveryAddress}
                        setDeliveryAddress={setDeliveryAddress}
                    />
                    <div className="delivery-cart">
                        <h1>Metody dostawy</h1>
                        <div className="delivery-products-container">
                            {cart.length === 0 ? (
                                console.error("Empty cart")
                            ) : (
                                <div className="seller-container">
                                    {cart.map((sellerGroup) => (
                                        <div
                                            key={sellerGroup.seller_id}
                                            className="seller-group"
                                        >
                                            <h2 className="seller-name">
                                                Przesyłka od:{" "}
                                                {
                                                    sellerGroup.seller_name_company
                                                }
                                            </h2>
                                            <div className="seller-products-count">
                                                <p>
                                                    {formatProductCount(
                                                        sellerGroup.products
                                                            .length
                                                    )}
                                                </p>
                                                <p>
                                                    {calculateSellerTotalPrice(
                                                        sellerGroup.products
                                                    )}{" "}
                                                    zł
                                                </p>
                                            </div>
                                            <ul className="cart-items">
                                                {sellerGroup.products.map(
                                                    (item, index) => (
                                                        <li
                                                            key={index}
                                                            className="cart-item"
                                                        >
                                                            <div className="cart-item-image-container">
                                                                <Link
                                                                    href={route(
                                                                        "product",
                                                                        {
                                                                            productName:
                                                                                formatProductNameToSlug(
                                                                                    item
                                                                                        .product
                                                                                        .name
                                                                                ),
                                                                            productId:
                                                                                item
                                                                                    .product
                                                                                    .product_id,
                                                                        }
                                                                    )}
                                                                >
                                                                    <img
                                                                        className="cart-item-image"
                                                                        src={
                                                                            item
                                                                                .product
                                                                                .image
                                                                                .path ||
                                                                            "../../images/digital-picture.png"
                                                                        }
                                                                        alt={
                                                                            item
                                                                                .product
                                                                                .name
                                                                        }
                                                                    />
                                                                </Link>
                                                            </div>
                                                            <div className="cart-item-details">
                                                                <Link
                                                                    href={route(
                                                                        "product",
                                                                        {
                                                                            productName:
                                                                                formatProductNameToSlug(
                                                                                    item
                                                                                        .product
                                                                                        .name
                                                                                ),
                                                                            productId:
                                                                                item
                                                                                    .product
                                                                                    .product_id,
                                                                        }
                                                                    )}
                                                                >
                                                                    <p className="cart-item-name">
                                                                        {
                                                                            item
                                                                                .product
                                                                                .name
                                                                        }
                                                                    </p>
                                                                </Link>
                                                                <p className="cart-item-price">
                                                                    {
                                                                        item.quantity
                                                                    }
                                                                    {" × "}
                                                                    {
                                                                        item
                                                                            .product
                                                                            .price
                                                                    }{" "}
                                                                    zł
                                                                </p>
                                                            </div>
                                                            <div className="cart-item-full-price">
                                                                {item.quantity *
                                                                    item.product
                                                                        .price}{" "}
                                                                zł
                                                            </div>
                                                        </li>
                                                    )
                                                )}
                                            </ul>
                                            <div className="delivery-options">
                                                <h2>Dostawa</h2>

                                                {availableDelivery.map(
                                                    (delivery) => {
                                                        const uniqueKey = `${delivery.seller_id}-${delivery.type_search}`;

                                                        // Dla "group" - wyświetlaj tylko raz dla kombinacji seller_id i type_search
                                                        if (
                                                            delivery.type_search ===
                                                                "group" &&
                                                            !displayed.has(
                                                                uniqueKey
                                                            ) &&
                                                            delivery.seller_id ===
                                                                sellerGroup.seller_id
                                                        ) {
                                                            displayed.add(
                                                                uniqueKey
                                                            );
                                                            return (
                                                                <div
                                                                    key={
                                                                        uniqueKey
                                                                    }
                                                                >
                                                                    {delivery
                                                                        .dhl
                                                                        .package_id !==
                                                                        null && (
                                                                        <label className="delivery-option">
                                                                            <input
                                                                                type="radio"
                                                                                name={`delivery-${delivery.seller_id}-${delivery.type_search}`} // Unique name for radio group
                                                                                value="DHL"
                                                                                required
                                                                                onChange={() =>
                                                                                    handleDeliveryType(
                                                                                        delivery.name,
                                                                                        delivery.product_id,
                                                                                        auth
                                                                                            .user
                                                                                            .id,
                                                                                        delivery.seller_id,
                                                                                        delivery
                                                                                            .dhl
                                                                                            .package_id,
                                                                                        delivery
                                                                                            .dhl
                                                                                            .quantity,
                                                                                        delivery
                                                                                            .dhl
                                                                                            .price
                                                                                    )
                                                                                }
                                                                            />
                                                                            <div className="custom-radio">
                                                                                <img
                                                                                    src={
                                                                                        logos.dhl
                                                                                    }
                                                                                    alt="DHL"
                                                                                    className="delivery-logo"
                                                                                />
                                                                                <p>
                                                                                    {delivery
                                                                                        .dhl
                                                                                        .quantity >
                                                                                    1 ? (
                                                                                        <>
                                                                                            {delivery
                                                                                                .dhl
                                                                                                .quantity +
                                                                                                " x "}
                                                                                            {delivery
                                                                                                .dhl
                                                                                                .price +
                                                                                                " zł = "}
                                                                                            {(
                                                                                                delivery
                                                                                                    .dhl
                                                                                                    .quantity *
                                                                                                delivery
                                                                                                    .dhl
                                                                                                    .price
                                                                                            ).toFixed(
                                                                                                2
                                                                                            ) +
                                                                                                " zł"}
                                                                                        </>
                                                                                    ) : (
                                                                                        delivery
                                                                                            .dhl
                                                                                            .price +
                                                                                        " zł"
                                                                                    )}
                                                                                </p>
                                                                            </div>
                                                                        </label>
                                                                    )}
                                                                    {delivery
                                                                        .dpd
                                                                        .package_id !==
                                                                        null && (
                                                                        <label className="delivery-option">
                                                                            <input
                                                                                type="radio"
                                                                                name={`delivery-${delivery.seller_id}-${delivery.type_search}`} // Unique name for radio group
                                                                                value="DPD"
                                                                                required
                                                                                onChange={() =>
                                                                                    handleDeliveryType(
                                                                                        delivery.name,
                                                                                        delivery.product_id,
                                                                                        auth
                                                                                            .user
                                                                                            .id,
                                                                                        delivery.seller_id,
                                                                                        delivery
                                                                                            .dpd
                                                                                            .package_id,
                                                                                        delivery
                                                                                            .dpd
                                                                                            .quantity,
                                                                                        delivery
                                                                                            .dpd
                                                                                            .price
                                                                                    )
                                                                                }
                                                                            />
                                                                            <div className="custom-radio">
                                                                                <img
                                                                                    src={
                                                                                        logos.dpd
                                                                                    }
                                                                                    alt="DPD"
                                                                                    className="delivery-logo"
                                                                                />
                                                                                <p>
                                                                                    {delivery
                                                                                        .dpd
                                                                                        .quantity >
                                                                                    1 ? (
                                                                                        <>
                                                                                            {delivery
                                                                                                .dpd
                                                                                                .quantity +
                                                                                                " x "}
                                                                                            {delivery
                                                                                                .dpd
                                                                                                .price +
                                                                                                " zł = "}
                                                                                            {(
                                                                                                delivery
                                                                                                    .dpd
                                                                                                    .quantity *
                                                                                                delivery
                                                                                                    .dpd
                                                                                                    .price
                                                                                            ).toFixed(
                                                                                                2
                                                                                            ) +
                                                                                                " zł"}
                                                                                        </>
                                                                                    ) : (
                                                                                        delivery
                                                                                            .dpd
                                                                                            .price +
                                                                                        " zł"
                                                                                    )}
                                                                                </p>
                                                                            </div>
                                                                        </label>
                                                                    )}
                                                                    {delivery
                                                                        .fedex
                                                                        .package_id !==
                                                                        null && (
                                                                        <label className="delivery-option">
                                                                            <input
                                                                                type="radio"
                                                                                name={`delivery-${delivery.seller_id}-${delivery.type_search}`} // Unique name for radio group
                                                                                value="FedEx"
                                                                                required
                                                                                onChange={() =>
                                                                                    handleDeliveryType(
                                                                                        delivery.name,
                                                                                        delivery.product_id,
                                                                                        auth
                                                                                            .user
                                                                                            .id,
                                                                                        delivery.seller_id,
                                                                                        delivery
                                                                                            .fedex
                                                                                            .package_id,
                                                                                        delivery
                                                                                            .fedex
                                                                                            .quantity,
                                                                                        delivery
                                                                                            .fedex
                                                                                            .price
                                                                                    )
                                                                                }
                                                                            />
                                                                            <div className="custom-radio">
                                                                                <img
                                                                                    src={
                                                                                        logos.fedex
                                                                                    }
                                                                                    alt="FedEx"
                                                                                    className="delivery-logo"
                                                                                />
                                                                                <p>
                                                                                    {delivery
                                                                                        .fedex
                                                                                        .quantity >
                                                                                    1 ? (
                                                                                        <>
                                                                                            {delivery
                                                                                                .fedex
                                                                                                .quantity +
                                                                                                " x "}
                                                                                            {delivery
                                                                                                .fedex
                                                                                                .price +
                                                                                                " zł = "}
                                                                                            {(
                                                                                                delivery
                                                                                                    .fedex
                                                                                                    .quantity *
                                                                                                delivery
                                                                                                    .fedex
                                                                                                    .price
                                                                                            ).toFixed(
                                                                                                2
                                                                                            ) +
                                                                                                " zł"}
                                                                                        </>
                                                                                    ) : (
                                                                                        delivery
                                                                                            .fedex
                                                                                            .price +
                                                                                        " zł"
                                                                                    )}
                                                                                </p>
                                                                            </div>
                                                                        </label>
                                                                    )}
                                                                </div>
                                                            );
                                                        }

                                                        // Dla "single_group" i "single" - wyświetlaj każdy produkt osobno
                                                        if (
                                                            (delivery.type_search ===
                                                                "single_group" ||
                                                                delivery.type_search ===
                                                                    "single") &&
                                                            delivery.seller_id ===
                                                                sellerGroup.seller_id
                                                        ) {
                                                            return (
                                                                <div
                                                                    key={`${delivery.product_id}-${delivery.seller_id}`}
                                                                >
                                                                    <p>
                                                                        Dla
                                                                        produktu:{" "}
                                                                        {
                                                                            delivery.name
                                                                        }
                                                                    </p>

                                                                    {delivery
                                                                        .dhl
                                                                        .package_id !==
                                                                        null && (
                                                                        <label className="delivery-option">
                                                                            <input
                                                                                type="radio"
                                                                                name={`delivery-${delivery.seller_id}-${delivery.type_search}`} // Unique name for radio group
                                                                                value="DHL"
                                                                                required
                                                                                onChange={() =>
                                                                                    handleDeliveryType(
                                                                                        delivery.name,
                                                                                        delivery.product_id,
                                                                                        auth
                                                                                            .user
                                                                                            .id,
                                                                                        delivery.seller_id,
                                                                                        delivery
                                                                                            .dhl
                                                                                            .package_id,
                                                                                        delivery
                                                                                            .dhl
                                                                                            .quantity,
                                                                                        delivery
                                                                                            .dhl
                                                                                            .price
                                                                                    )
                                                                                }
                                                                            />
                                                                            <div className="custom-radio">
                                                                                <img
                                                                                    src={
                                                                                        logos.dhl
                                                                                    }
                                                                                    alt="DHL"
                                                                                    className="delivery-logo"
                                                                                />
                                                                                <p>
                                                                                    {delivery
                                                                                        .dhl
                                                                                        .quantity >
                                                                                    1 ? (
                                                                                        <>
                                                                                            {delivery
                                                                                                .dhl
                                                                                                .quantity +
                                                                                                " x "}
                                                                                            {delivery
                                                                                                .dhl
                                                                                                .price +
                                                                                                " zł = "}
                                                                                            {(
                                                                                                delivery
                                                                                                    .dhl
                                                                                                    .quantity *
                                                                                                delivery
                                                                                                    .dhl
                                                                                                    .price
                                                                                            ).toFixed(
                                                                                                2
                                                                                            ) +
                                                                                                " zł"}
                                                                                        </>
                                                                                    ) : (
                                                                                        delivery
                                                                                            .dhl
                                                                                            .price +
                                                                                        " zł"
                                                                                    )}
                                                                                </p>
                                                                            </div>
                                                                        </label>
                                                                    )}
                                                                    {delivery
                                                                        .dpd
                                                                        .package_id !==
                                                                        null && (
                                                                        <label className="delivery-option">
                                                                            <input
                                                                                type="radio"
                                                                                name={`delivery-${delivery.seller_id}-${delivery.type_search}`} // Unique name for radio group
                                                                                value="DPD"
                                                                                required
                                                                                onChange={() =>
                                                                                    handleDeliveryType(
                                                                                        delivery.name,
                                                                                        delivery.product_id,
                                                                                        auth
                                                                                            .user
                                                                                            .id,
                                                                                        delivery.seller_id,
                                                                                        delivery
                                                                                            .dpd
                                                                                            .package_id,
                                                                                        delivery
                                                                                            .dpd
                                                                                            .quantity,
                                                                                        delivery
                                                                                            .dpd
                                                                                            .price
                                                                                    )
                                                                                }
                                                                            />
                                                                            <div className="custom-radio">
                                                                                <img
                                                                                    src={
                                                                                        logos.dpd
                                                                                    }
                                                                                    alt="DPD"
                                                                                    className="delivery-logo"
                                                                                />
                                                                                <p>
                                                                                    {delivery
                                                                                        .dpd
                                                                                        .quantity >
                                                                                    1 ? (
                                                                                        <>
                                                                                            {delivery
                                                                                                .dpd
                                                                                                .quantity +
                                                                                                " x "}
                                                                                            {delivery
                                                                                                .dpd
                                                                                                .price +
                                                                                                " zł = "}
                                                                                            {(
                                                                                                delivery
                                                                                                    .dpd
                                                                                                    .quantity *
                                                                                                delivery
                                                                                                    .dpd
                                                                                                    .price
                                                                                            ).toFixed(
                                                                                                2
                                                                                            ) +
                                                                                                " zł"}
                                                                                        </>
                                                                                    ) : (
                                                                                        delivery
                                                                                            .dpd
                                                                                            .price +
                                                                                        " zł"
                                                                                    )}
                                                                                </p>
                                                                            </div>
                                                                        </label>
                                                                    )}
                                                                    {delivery
                                                                        .fedex
                                                                        .package_id !==
                                                                        null && (
                                                                        <label className="delivery-option">
                                                                            <input
                                                                                type="radio"
                                                                                name={`delivery-${delivery.seller_id}-${delivery.type_search}`} // Unique name for radio group
                                                                                value="FedEx"
                                                                                required
                                                                                onChange={() =>
                                                                                    handleDeliveryType(
                                                                                        delivery.name,
                                                                                        delivery.product_id,
                                                                                        auth
                                                                                            .user
                                                                                            .id,
                                                                                        delivery.seller_id,
                                                                                        delivery
                                                                                            .fedex
                                                                                            .package_id,
                                                                                        delivery
                                                                                            .fedex
                                                                                            .quantity,
                                                                                        delivery
                                                                                            .fedex
                                                                                            .price
                                                                                    )
                                                                                }
                                                                            />
                                                                            <div className="custom-radio">
                                                                                <img
                                                                                    src={
                                                                                        logos.fedex
                                                                                    }
                                                                                    alt="FedEx"
                                                                                    className="delivery-logo"
                                                                                />
                                                                                <p>
                                                                                    {delivery
                                                                                        .fedex
                                                                                        .quantity >
                                                                                    1 ? (
                                                                                        <>
                                                                                            {delivery
                                                                                                .fedex
                                                                                                .quantity +
                                                                                                " x "}
                                                                                            {delivery
                                                                                                .fedex
                                                                                                .price +
                                                                                                " zł = "}
                                                                                            {(
                                                                                                delivery
                                                                                                    .fedex
                                                                                                    .quantity *
                                                                                                delivery
                                                                                                    .fedex
                                                                                                    .price
                                                                                            ).toFixed(
                                                                                                2
                                                                                            ) +
                                                                                                " zł"}
                                                                                        </>
                                                                                    ) : (
                                                                                        delivery
                                                                                            .fedex
                                                                                            .price +
                                                                                        " zł"
                                                                                    )}
                                                                                </p>
                                                                            </div>
                                                                        </label>
                                                                    )}
                                                                </div>
                                                            );
                                                        }

                                                        if (
                                                            delivery.type_search ===
                                                                "none" &&
                                                            delivery.seller_id ===
                                                                sellerGroup.seller_id
                                                        ) {
                                                            return (
                                                                <p>
                                                                    Brak opcji
                                                                    dostawy
                                                                </p>
                                                            );
                                                        }

                                                        return null;
                                                    }
                                                )}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                            <p>* - liczba paczek</p>
                        </div>
                    </div>
                    <div className="payment-cart">
                        <h1>Metoda płatności</h1>
                        <div className="payment-options">
                            <button
                                className={`payment-option ${
                                    paymentType === "PayU" ? "selected" : ""
                                }`}
                                value="payu"
                                type="button"
                                onClick={() => setPaymentType("PayU")}
                            >
                                <img
                                    src={logos.payu}
                                    alt="PayU"
                                    className="payment-logo"
                                />
                            </button>
                            <button
                                className={`payment-option ${
                                    paymentType === "BLIK" ? "selected" : ""
                                }`}
                                value="blik"
                                type="button"
                                onClick={() => setPaymentType("BLIK")}
                            >
                                <img
                                    src={logos.blik}
                                    alt="BLIK"
                                    className="payment-logo"
                                />
                            </button>

                            {/* //Cash */}
                            {totaPrice < maxPayment ? (
                                <button
                                    className={`payment-option ${
                                        paymentType === "Gotówka"
                                            ? "selected"
                                            : ""
                                    }`}
                                    value="cash"
                                    type="button"
                                    onClick={() => setPaymentType("Gotówka")}
                                >
                                    Płatność za pobraniem
                                </button>
                            ) : null}
                        </div>
                    </div>
                </div>
                <div className="right-container">
                    <div className="summary-cart">
                        <h1>Podsumowanie</h1>
                        <div className="summary-cart-item">
                            <p>Wartość produktów </p>
                            <p>{totalProductsPrice.toFixed(2)} zł</p>
                        </div>
                        <div className="summary-cart-item border-bottom">
                            <p>Dostawa</p>
                            <p>{totalDeliveryPrice} zł</p>
                        </div>
                        <div className="summary-cart-item">
                            <p>Razem</p>
                            <p className="total-price">{totaPrice} zł</p>
                        </div>
                        <button
                            className="buy-and-pay-button"
                            onClick={handleBuyAndPayClick}
                            disabled={isProcessing}
                        >
                            {isProcessing ? <LoadingDots /> : "Kupuję i Płacę"}
                        </button>
                    </div>
                </div>
            </div>
            <Footer />
            <Toast type={toastType} message={toastMessage} />
        </>
    );
}
