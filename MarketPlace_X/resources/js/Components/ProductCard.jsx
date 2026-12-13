import React, { useState, useEffect } from "react";
import { Link } from "@inertiajs/react";
import ProductRating from "@/Components/ProductRating";
import useInView from "@/Hooks/useInView";
import axios from "axios";
import "../../css/ProductCard.css";
import Toast from "@/Components/Toast";
import SuccessPanel from "@/Components/ProductDetailComponents/SuccessPanel";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faHeart as faHeartRegular } from "@fortawesome/free-regular-svg-icons"; // Import the regular heart icon
import { faShoppingCart, faHeart } from "@fortawesome/free-solid-svg-icons";

const ProductCard = ({ product, auth }) => {
    const [ref, isInView] = useInView();
    const [toastType, setToastType] = useState(null);
    const [toastMessage, setToastMessage] = useState("");
    const [showCartIcon, setShowCartIcon] = useState(false);
    const [showSuccessPanel, setShowSuccessPanel] = useState(false);
    const [isFavorite, setIsFavorite] = useState(false);

    // Load favorite product IDs from session storage
    useEffect(() => {
        const favoriteProducts = sessionStorage.getItem("favoriteProducts");

        if (favoriteProducts) {
            try {
                const parsedFavorites = JSON.parse(favoriteProducts);

                if (
                    Array.isArray(parsedFavorites) &&
                    parsedFavorites.some(
                        (favorite) => favorite.product_id === product.product_id
                    )
                ) {
                    setIsFavorite(true);
                } else {
                    setIsFavorite(false); // Ustaw na false w przypadku braku dopasowania
                }
            } catch (error) {
                console.error(
                    "Error parsing favoriteProducts from sessionStorage:",
                    error
                );
            }
        } else {
            setIsFavorite(false); // Jeśli brak danych w sessionStorage
        }
    }, [product.product_id]);

    const triggerToast = (type, message) => {
        setToastType(null);
        setToastMessage("");

        setTimeout(() => {
            setToastType(type);
            setToastMessage(message);
        }, 100);
    };

    const addToCart = async () => {
        if (!auth.user) {
            triggerToast(
                "warning",
                "Aby dodawać produkty do koszyka musisz być zalogowany."
            );
            return;
        }

        try {
            const response = await axios.post("/api/basket/add", {
                user_id: auth.user.id,
                product_id: product.product_id,
                quantity: 1,
            });

            if (response.data.success) {
                setShowSuccessPanel(true);
            } else {
                triggerToast(
                    "error",
                    "Nie udało się dodać produktu do koszyka."
                );
            }
        } catch (error) {
            console.error("Error adding to cart:", error);
            triggerToast(
                "error",
                "Wystąpił błąd podczas dodawania produktu do koszyka."
            );
        }
    };

    const toggleFavorite = async () => {
        if (!auth.user) {
            triggerToast(
                "warning",
                "Aby zarządzać ulubionymi, musisz być zalogowany."
            );
            return;
        }

        try {
            const favoriteProducts = JSON.parse(
                sessionStorage.getItem("favoriteProducts") || "[]"
            );

            if (isFavorite) {
                const favorite = favoriteProducts.find(
                    (fav) => fav.product_id === product.product_id
                );

                if (!favorite) {
                    triggerToast(
                        "error",
                        "Nie znaleziono ulubionego produktu w sesji."
                    );
                    return;
                }

                const response = await axios.delete("/api/favorites/delete", {
                    data: {
                        favorite_id: favorite.favorite_id,
                    },
                });

                if (response.data.success) {
                    setIsFavorite(false);

                    const updatedFavorites = favoriteProducts.filter(
                        (fav) => fav.product_id !== product.product_id
                    );
                    sessionStorage.setItem(
                        "favoriteProducts",
                        JSON.stringify(updatedFavorites)
                    );

                    triggerToast(
                        "success",
                        "Produkt został usunięty z ulubionych."
                    );
                } else {
                    triggerToast(
                        "error",
                        response.data.message ||
                            "Nie udało się usunąć produktu."
                    );
                }
            } else {
                const response = await axios.post("/api/favorites/add", {
                    user_id: auth.user.id,
                    product_id: product.product_id,
                });

                if (response.data.success) {
                    setIsFavorite(true);

                    triggerToast("success", "Produkt dodany do ulubionych!");
                } else {
                    triggerToast(
                        "error",
                        response.data.message || "Nie udało się dodać produktu."
                    );
                }
            }
        } catch (error) {
            console.error("Error toggling favorite:", error);
            triggerToast(
                "error",
                "Wystąpił błąd podczas zarządzania ulubionymi."
            );
        }
    };

    const handleClosePanel = () => {
        setShowSuccessPanel(false);
    };

    const handleContinueShopping = () => {
        handleClosePanel(); // Close the panel
    };

    const handleGoToCart = () => {
        window.location.href = route("cart");
    };

    // Helper function to render stars based on the average rating
    const renderStars = (rating) => {
        const fullStars = Math.floor(rating);
        const halfStar = rating % 1 >= 0.5 ? 1 : 0;
        const emptyStars = 5 - fullStars - halfStar;

        return (
            <div className="star-rating">
                {Array(fullStars)
                    .fill()
                    .map((_, i) => (
                        <span key={`full-${i}`} className="star full">
                            &#9733;
                        </span>
                    ))}
                {halfStar === 1 && <span className="star half">&#9733;</span>}
                {Array(emptyStars)
                    .fill()
                    .map((_, i) => (
                        <span key={`empty-${i}`} className="star empty">
                            &#9733;
                        </span>
                    ))}
            </div>
        );
    };

    const formatProductNameToSlug = (name) => {
        if (!name) return "default-product";
        return name
            .toLowerCase()
            .replace(/\s+/g, "-")
            .replace(/[^\w-]+/g, "");
    };

    const slug = product.name ? formatProductNameToSlug(product.name) : "";

    const averageRating =
        product.product_rating && product.product_rating.length > 0
            ? parseFloat(product.product_rating[0].average_rating).toFixed(1)
            : 0; // Default to 0 if no rating is available

    const ratingCount =
        product.product_rating && product.product_rating.length > 0
            ? product.product_rating[0].count_rating
            : 0; // Default to 0 if no count is available

    return (
        <>
            <div
                className="product-card"
                key={product.product_id}
                ref={ref}
                onMouseEnter={() => setShowCartIcon(true)} // Show cart icon on hover
                onMouseLeave={() => setShowCartIcon(false)} // Hide cart icon on leave
            >
                <div className="favorite-icon-container">
                    <FontAwesomeIcon
                        icon={isFavorite ? faHeart : faHeartRegular}
                        className={`favorite-icon ${
                            isFavorite ? "favorite" : ""
                        }`}
                        onClick={toggleFavorite}
                    />
                </div>

                {isInView && product.product_id && slug && (
                    <Link
                        href={route("product", {
                            productName: slug,
                            productId: product.product_id,
                        })}
                    >
                        <div className="product-card-content">
                            <div className="product-image-container">
                                <img
                                    src={
                                        product.image_product?.[0]?.path ||
                                        "../../images/digital-picture.png"
                                    }
                                    alt={product.name || "Product image"}
                                    className="product-image"
                                />
                            </div>
                            <div>
                                <div className="list-column-one">
                                    {product.name && (
                                        <div className="product-name-container">
                                            <h2 className="product-name">
                                                {product.name}
                                            </h2>
                                        </div>
                                    )}
                                    {product.description && (
                                        <div className="product-description-container">
                                            <p className="product-description">
                                                {product.description
                                                    .split("\n")
                                                    .map((line, index) => (
                                                        <React.Fragment
                                                            key={index}
                                                        >
                                                            {line}
                                                            <br />
                                                        </React.Fragment>
                                                    ))}
                                            </p>
                                        </div>
                                    )}
                                    <div
                                        className="product-rating-list"
                                        style={{ cursor: "pointer" }}
                                    >
                                        <p>{averageRating}</p>
                                        {renderStars(averageRating)}
                                        <p>({ratingCount} ocen)</p>
                                    </div>
                                </div>
                                <div className="list-column-two">
                                    <p className="product-price">
                                        {product.price} zł
                                    </p>
                                    <p className="product-condition">
                                        Stan: {product.condition}
                                    </p>

                                    <div>
                                        <button
                                            onClick={(event) => {
                                                event.stopPropagation();
                                                event.preventDefault();
                                                addToCart();
                                            }}
                                            className="product-add-to-cart"
                                        >
                                            Dodaj do koszyka
                                        </button>
                                        <div
                                            className="list-favorite-icon-container"
                                            onClick={(event) => {
                                                event.stopPropagation();
                                                event.preventDefault();
                                            }}
                                        >
                                            <FontAwesomeIcon
                                                icon={
                                                    isFavorite
                                                        ? faHeart
                                                        : faHeartRegular
                                                }
                                                className={`favorite-icon ${
                                                    isFavorite ? "favorite" : ""
                                                }`}
                                                onClick={toggleFavorite}
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div
                                className="product-rating"
                                style={{ cursor: "pointer" }}
                            >
                                <p>{averageRating}</p>
                                {renderStars(averageRating)}
                                <p>({ratingCount} ocen)</p>
                            </div>
                        </div>
                    </Link>
                )}

                {showCartIcon && ( // Conditionally render cart icon
                    <div className="cart-icon-container">
                        <button onClick={addToCart}>
                            <FontAwesomeIcon
                                icon={faShoppingCart}
                                className="cart-icon"
                            />
                        </button>
                    </div>
                )}
            </div>
            {showSuccessPanel && (
                <SuccessPanel
                    item={{
                        name: product.name,
                        image: product.image_product?.[0]?.path || null,
                        price: product.price,
                        quantity: 1,
                    }}
                    onClose={handleClosePanel}
                    onContinueShopping={handleContinueShopping}
                    onGoToCart={handleGoToCart}
                />
            )}
            <Toast type={toastType} message={toastMessage} />
        </>
    );
};

export default ProductCard;
