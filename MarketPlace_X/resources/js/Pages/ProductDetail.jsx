import React, { useEffect, useState, useRef } from "react";
import { usePage, Link } from "@inertiajs/react";
import { saveProductDetailsToCookie } from "../../../resources/js/cookieUtils";
import Toast from "@/Components/Toast";
import Navbar from "@/Components/Navbar";
import Footer from "@/Components/Footer";
import ProductsNav from "@/Components/ProductsNav";
import "../../css/ProductDetail.css";
import SellerRating from "@/Components/SellerRating";
import axios from "axios";
import SuccessPanel from "@/Components/ProductDetailComponents/SuccessPanel";
import ProductRatingSection from "@/Pages/Profile/Partials/ProductDetailPartials/ProductRatingSection";
import Loading from "@/Components/Loading";
import LoadingDots from "@/Components/LoadingDots";
import InquiryModal from "./Profile/Partials/ProductDetailPartials/InquiryModal";
import ProductRating from "@/Components/ProductRating";
import ProductGallery from "@/Components/ProductDetailComponents/ProductGallery";
import RecentlyViewed from "@/Components/RecentlyViewed";
import Chatbot from "@/Components/Chatbot";

const ProductDetail = ({ auth }) => {
    const { props } = usePage();
    const { productId } = props;

    const [product, setProduct] = useState(null);
    const [loading, setLoading] = useState(true);
    const [toast, setToast] = useState({ type: null, message: "" });
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [quantity, setQuantity] = useState(1);
    const [error, setError] = useState(null);
    const [showSuccessPanel, setShowSuccessPanel] = useState(false);
    const [selectedImage, setSelectedImage] = useState(null);
    const [currentImageIndex, setCurrentImageIndex] = useState(0);
    const [galleryStartIndex, setGalleryStartIndex] = useState(0);
    const ratingSectionRef = useRef(null);
    const [receiverId, setReceiverId] = useState(null);
    const [isProcessing, setIsProcessing] = useState(false);

    const triggerToast = (type, message) => {
        setToast({ type, message });
        setTimeout(() => setToast({ type: null, message: "" }), 3000);
    };

    const fetchProductData = async (productId) => {
        const response = await fetch(`/api/products/${productId}`);
        if (!response.ok) throw new Error("Error fetching product data");
        return await response.json();
    };

    const fetchSellerUserId = async (sellerId) => {
        const response = await fetch(
            `/api/sellers/show_user_id?seller_id=${sellerId}`
        );
        if (!response.ok) throw new Error("Error fetching seller user ID");
        const data = await response.json();
        return data.seller.user.id;
    };

    const refreshData = async () => {
        try {
            const data = await fetchProductData(productId);
            setProduct(data);
            setSelectedImage(data.image_product?.[0]?.path);
            // Save product details to cookies
            saveProductDetailsToCookie({
                id: productId,
                name: data.name,
                price: data.price,
                image: data.image_product?.[0]?.path,
            });
            const userId = await fetchSellerUserId(data.seller.seller_id);
            setReceiverId(userId);
        } catch (error) {
            setError("Wystąpił błąd podczas ładowania produktów.");
            triggerToast("error", "Wystąpił błąd podczas ładowania produktów.");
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
        refreshData();
    }, [productId]);

    const addToCart = async () => {
        if (!auth.user) {
            return triggerToast(
                "warning",
                "Aby dodawać produkty do koszyka musisz być zalogowany."
            );
        }

        setIsProcessing(true);

        try {
            const response = await axios.post("/api/basket/add", {
                user_id: auth.user.id,
                product_id: productId,
                quantity: quantity,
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
        } finally {
            setIsProcessing(false);
        }
    };

    const buyNow = async () => {
        if (!auth.user) {
            return triggerToast(
                "warning",
                "Aby kupić produkt musisz być zalogowany."
            );
        }

        setIsProcessing(true);

        try {
            const response = await axios.post("/api/basket/add", {
                user_id: auth.user.id,
                product_id: productId,
                quantity: 1,
            });

            if (response.data.success) {
                window.location.href = route("cart");
            } else {
                triggerToast(
                    "error",
                    "Nie udało się dodać produktu do koszyka."
                );
            }
        } catch (error) {
            console.error("Error during 'Buy Now':", error);
            triggerToast("error", "Wystąpił błąd podczas realizacji zakupu.");
        } finally {
            setIsProcessing(false);
        }
    };

    const handleClosePanel = () => setShowSuccessPanel(false);
    const handleContinueShopping = () => handleClosePanel();
    const handleGoToCart = () => (window.location.href = route("cart"));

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
                <p>{error}</p>
                <Footer />
            </>
        );
    }

    const sellerCompanyName = product.seller?.company?.name || "Nieznana firma";

    return (
        <>
            <Navbar user={auth.user} />
            <ProductsNav onCategoryChange={handleCategoryChange} />
            <div className="product-detail">
                <div className="product-detail-wrapper-left">
                    <div className="product-detail-container">
                        <div className="product-detail-page">
                            <h1 className="product-detail-name">
                                {product.name}
                            </h1>
                            <ProductRating
                                productId={product.product_id}
                                onClick={() => {
                                    ratingSectionRef.current.scrollIntoView({
                                        behavior: "smooth",
                                        block: "start",
                                    });
                                }}
                            />
                            <ProductGallery
                                selectedImage={selectedImage}
                                setSelectedImage={setSelectedImage}
                                currentImageIndex={currentImageIndex}
                                setCurrentImageIndex={setCurrentImageIndex}
                                galleryStartIndex={galleryStartIndex}
                                setGalleryStartIndex={setGalleryStartIndex}
                                product={product}
                            />
                            <p className="product-detail-condition">
                                Stan: {product.condition}
                            </p>
                            <p className="product-detail-description">
                                {product.description
                                    .split("\n")
                                    .map((line, index) => (
                                        <React.Fragment key={index}>
                                            {line}
                                            <br />
                                        </React.Fragment>
                                    ))}
                            </p>
                            <p className="product-detail-category">
                                Kategoria: {product.category.name}
                            </p>
                        </div>
                    </div>
                    <div ref={ratingSectionRef}>
                        <ProductRatingSection
                            productId={productId}
                            user={auth.user}
                        />
                    </div>
                    <RecentlyViewed auth={auth} />
                </div>

                <div className="product-detail-wrapper-right">
                    <div className="purchase-panel-container">
                        <div className="product-detail-panel">
                            <div className="mobile-detail-container">
                                <div className="mobile-noflex">
                                    <p className="product-detail-seller">
                                        Od: {sellerCompanyName}
                                    </p>
                                    <p className="product-detail-price">
                                        {product.price} zł
                                    </p>
                                </div>
                                <div className="mobile-noflex">
                                    <p className="product-detail-quantity">
                                        {product.quantity > 0
                                            ? `Ilość: ${product.quantity}`
                                            : "Produkt niedostępny"}
                                    </p>
                                    {product.quantity > 0 ? (
                                        <div className="quantity-selector">
                                            <button
                                                className="quantity-button"
                                                onClick={() =>
                                                    setQuantity(
                                                        Math.max(
                                                            1,
                                                            quantity - 1
                                                        )
                                                    )
                                                }
                                            >
                                                -
                                            </button>
                                            <input
                                                type="text"
                                                className="quantity-input"
                                                value={quantity}
                                                min="1"
                                                readOnly
                                            />
                                            <button
                                                className="quantity-button"
                                                onClick={() =>
                                                    setQuantity((prev) =>
                                                        Math.min(
                                                            prev + 1,
                                                            product.quantity
                                                        )
                                                    )
                                                }
                                            >
                                                +
                                            </button>
                                        </div>
                                    ) : null}
                                </div>
                            </div>
                            {product.quantity > 0 ? (
                                <div className="button-container">
                                    <button
                                        className="buy-now-button"
                                        onClick={buyNow}
                                        disabled={
                                            product.quantity === 0 ||
                                            isProcessing
                                        }
                                    >
                                        {isProcessing ? (
                                            <LoadingDots />
                                        ) : (
                                            "Kup Teraz"
                                        )}
                                    </button>
                                    <button
                                        className="add-to-cart-button"
                                        onClick={addToCart}
                                        disabled={
                                            product.quantity === 0 ||
                                            isProcessing
                                        }
                                    >
                                        {isProcessing ? (
                                            <LoadingDots />
                                        ) : (
                                            "Dodaj do Koszyka"
                                        )}
                                    </button>
                                </div>
                            ) : null}
                        </div>
                    </div>

                    <div className="company-panel-container">
                        <div className="company-detail-panel">
                            <p className="seller-name">
                                {sellerCompanyName} | firma
                            </p>
                            <div className="detail-seller-rating">
                                <SellerRating
                                    sellerId={product.seller.seller_id}
                                    sellerName={sellerCompanyName}
                                />
                            </div>
                            <button className="all-products-button">
                                <Link
                                    href={route("seller.shop", {
                                        sellerId: product.seller.seller_id,
                                        sellerName: sellerCompanyName,
                                    })}
                                >
                                    Wszystkie przedmioty sprzedającego
                                </Link>
                            </button>

                            <button
                                className="ask-button"
                                onClick={() => {
                                    if (auth.user) {
                                        setIsModalOpen(true);
                                    } else {
                                        triggerToast(
                                            "warning",
                                            "Aby zapytać o ofertę musisz być zalogowany."
                                        );
                                    }
                                }}
                            >
                                Zapytaj o ofertę
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {auth.user && (
                <InquiryModal
                    isOpen={isModalOpen}
                    onClose={() => setIsModalOpen(false)}
                    product={{
                        id: product.product_id,
                        image: product.image_product?.[0]?.path || null,
                        name: product.name,
                        senderId: auth.user.id,
                        receiverId: receiverId,
                    }}
                    triggerToast={triggerToast}
                />
            )}

            {showSuccessPanel && (
                <SuccessPanel
                    item={{
                        name: product.name,
                        image: product.image_product?.[0]?.path || null,
                        price: product.price,
                        quantity,
                    }}
                    onClose={handleClosePanel}
                    onContinueShopping={handleContinueShopping}
                    onGoToCart={handleGoToCart}
                />
            )}
            <Chatbot userId={auth?.user?.id} />
            <Footer />
            <Toast type={toast.type} message={toast.message} />
        </>
    );
};

export default ProductDetail;
