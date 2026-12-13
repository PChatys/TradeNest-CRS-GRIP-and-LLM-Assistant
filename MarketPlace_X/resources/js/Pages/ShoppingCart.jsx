import React, { useState, useEffect } from "react";
import { usePage } from "@inertiajs/react";
import { Link } from "@inertiajs/react";
import Navbar from "@/Components/Navbar";
import Footer from "@/Components/Footer";
import ProductsNav from "@/Components/ProductsNav";
import axios from "axios";
import "../../css/ShoppingCart.css"; // Import the CSS file
import Loading from "@/Components/Loading";
import MyShopNavbar from "@/Components/MyShopNavbar";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faTrash } from "@fortawesome/free-solid-svg-icons";

export default function ShoppingCart({ auth }) {
    const { userId } = usePage().props;
    const [cart, setCart] = useState([]);
    const [loading, setLoading] = useState(true);
    const [totalPrice, setTotalPrice] = useState(0);

    // Helper function to calculate total price
    const calculateTotalPrice = (cartItems) => {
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

    // Fetch user's cart and product details when the component mounts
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

            if (!Array.isArray(cartItemsGroupedBySeller)) {
                console.error(
                    "Expected an array but got:",
                    cartItemsGroupedBySeller
                );
                setCart([]);
                setLoading(false);
                setTotalPrice(0);
                return;
            }

            // Calculate total price using the helper function
            const total = calculateTotalPrice(cartItemsGroupedBySeller);
            setTotalPrice(total); // Set the total price in state

            setCart(cartItemsGroupedBySeller);
        } catch (error) {
            console.error("Error fetching cart:", error);
            setCart([]); // Set an empty cart on error
        }
        setLoading(false);
    };

    useEffect(() => {
        fetchCart();
    }, [userId]);

    // Update product quantity in cart
    const updateCart = async (basketItemId, newQuantity) => {
        try {
            await axios.put(`/api/basket/update`, {
                id: basketItemId,
                quantity: newQuantity,
            });

            // Update local cart state
            const updatedCart = cart
                .map((sellerGroup) => {
                    const updatedProducts = sellerGroup.products.map((item) => {
                        if (item.product.id === basketItemId) {
                            return {
                                ...item,
                                quantity: newQuantity,
                            };
                        }
                        return item;
                    });

                    return {
                        ...sellerGroup,
                        products: updatedProducts.filter(
                            (item) => item.quantity > 0
                        ),
                    };
                })
                .filter((sellerGroup) => sellerGroup.products.length > 0);

            setCart(updatedCart);

            // Recalculate total price
            const newTotalPrice = calculateTotalPrice(updatedCart);
            setTotalPrice(newTotalPrice);
        } catch (error) {
            console.error("Error updating cart:", error);
            alert("Error updating cart");
        }
    };

    // Remove a product from the cart by setting its quantity to 0
    const removeFromCart = async (basketItemId) => {
        try {
            // Recalculate total price after removing the item
            const newTotalPrice = calculateTotalPrice(cart);
            setTotalPrice(newTotalPrice);

            // Call updateCart to set the quantity to 0
            await updateCart(basketItemId, 0);
        } catch (error) {
            console.error("Error removing from cart:", error);
        }
    };

    const handleSummaryClick = () => {
        window.location.href = route("delivery-and-payment");
    };

    const formatProductNameToSlug = (name) => {
        return name
            .toLowerCase()
            .replace(/\s+/g, "-")
            .replace(/[^\w-]+/g, "");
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

    return (
        <>
            <Navbar user={auth.user} />
            <ProductsNav onCategoryChange={handleCategoryChange} />
            <MyShopNavbar type="cart" />
            <div className="shopping-cart-container">
                {cart.length === 0 ? (
                    <div className="empty-cart">
                        <p className="empty-cart-text">Koszyk jest pusty</p>
                    </div>
                ) : (
                    <div className="shopping-cart">
                        <h1 className="shopping-cart-title">Koszyk</h1>
                        {cart.map((sellerGroup) => (
                            <div
                                key={sellerGroup.seller_id}
                                className="seller-group"
                            >
                                <h2 className="seller-name">
                                    Sprzedawca:{" "}
                                    {sellerGroup.seller_name_company}
                                </h2>
                                <ul className="cart-items">
                                    {sellerGroup.products.map((item, index) => (
                                        <li key={index} className="cart-item">
                                            <Link
                                                href={route("product", {
                                                    productName:
                                                        formatProductNameToSlug(
                                                            item.product.name
                                                        ),
                                                    productId:
                                                        item.product.product_id,
                                                })}
                                            >
                                                <div className="cart-item-image-container">
                                                    <img
                                                        className="cart-item-image"
                                                        src={
                                                            item.product.image
                                                                .path ||
                                                            "../../images/digital-picture.png"
                                                        }
                                                        alt={item.product.name}
                                                    />
                                                </div>
                                            </Link>
                                            <div className="cart-item-details">
                                                <Link
                                                    href={route("product", {
                                                        productName:
                                                            formatProductNameToSlug(
                                                                item.product
                                                                    .name
                                                            ),
                                                        productId:
                                                            item.product
                                                                .product_id,
                                                    })}
                                                >
                                                    <h2 className="cart-item-name">
                                                        {item.product.name}
                                                    </h2>
                                                </Link>
                                                <p className="cart-item-price">
                                                    Cena: {item.product.price}{" "}
                                                    zł
                                                </p>
                                                <div className="cart-item-controls">
                                                    <div className="cart-item-quantity">
                                                        <button
                                                            className="quantity-button"
                                                            onClick={() =>
                                                                updateCart(
                                                                    item.product
                                                                        .id,
                                                                    item.quantity -
                                                                        1
                                                                )
                                                            }
                                                        >
                                                            -
                                                        </button>
                                                        <span className="quantity">
                                                            {item.quantity}
                                                        </span>
                                                        <button
                                                            className="quantity-button"
                                                            onClick={() =>
                                                                updateCart(
                                                                    item.product
                                                                        .id,
                                                                    item.quantity +
                                                                        1
                                                                )
                                                            }
                                                        >
                                                            +
                                                        </button>
                                                    </div>
                                                    <div className="cart-item-actions">
                                                        <button
                                                            className="cart-action-button"
                                                            onClick={() =>
                                                                removeFromCart(
                                                                    item.product
                                                                        .id
                                                                )
                                                            }
                                                        >
                                                            <FontAwesomeIcon
                                                                icon={faTrash}
                                                            />
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>
                )}

                {cart.length === 0 ? (
                    <div className="empty-cart">
                        <img
                            src="/images/empty-cart.webp"
                            className="empty-cart-icon"
                        />
                    </div>
                ) : (
                    <div className="shopping-cart-panel">
                        <div className="checkout-container">
                            <div className="total-price-container">
                                <p className="total-price">
                                    Wartość produktów:
                                </p>
                                <p>{totalPrice.toFixed(2)} zł</p>
                            </div>
                            <button
                                className="checkout-button"
                                onClick={handleSummaryClick}
                            >
                                Dostawa i płatność
                            </button>
                        </div>
                    </div>
                )}
            </div>
            <Footer />
        </>
    );
}
