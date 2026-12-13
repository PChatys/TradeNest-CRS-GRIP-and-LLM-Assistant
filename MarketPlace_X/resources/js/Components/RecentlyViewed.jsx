import React, { useState, useEffect, useRef } from "react";
import axios from "axios";
import ProductCard from "@/Components/ProductCard";
import { getCookie } from "../../../resources/js/cookieUtils";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faArrowLeft, faArrowRight } from "@fortawesome/free-solid-svg-icons";
import Loading from "@/Components/Loading";
import "../../css/RecentlyViewed.css";

export default function RecentlyViewed({ auth }) {
    const [recentProducts, setRecentProducts] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const recentlyViewedRef = useRef(null);
    const [isHovered, setIsHovered] = useState(false);

    const fetchRecentlyViewedProducts = async () => {
        setLoading(true);
        try {
            const viewedProducts = JSON.parse(
                getCookie("viewed_products") || "[]"
            );

            if (viewedProducts.length === 0) {
                setLoading(false);
                return;
            }

            try {
                const response = await axios.get("/api/prodcts/cookie", {
                    params: { viewed_products: JSON.stringify(viewedProducts) },
                });
                if (response.data.success) {
                    setRecentProducts(JSON.parse(response.data.product)); // Parse JSON string
                    setError(null);
                } else {
                    setError("Błąd: " + response.data.message);
                }
            } catch (error) {
                console.error("Failed:", error.response.data);
            }
        } catch (error) {
            setError(
                "Błąd podczas ładowania ostatnio przeglądanych produktów."
            );
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchRecentlyViewedProducts();
    }, []);

    const scrollLeft = () => {
        const container = recentlyViewedRef.current;
        const productWidth =
            container.querySelector(".product-card").offsetWidth;
        const visibleProductsCount = Math.floor(
            container.offsetWidth / productWidth
        );
        container.scrollBy({
            left: -(visibleProductsCount * productWidth),
            behavior: "smooth",
        });
    };

    const scrollRight = () => {
        const container = recentlyViewedRef.current;
        const productWidth =
            container.querySelector(".product-card").offsetWidth;
        const visibleProductsCount = Math.floor(
            container.offsetWidth / productWidth
        );
        container.scrollBy({
            left: visibleProductsCount * productWidth,
            behavior: "smooth",
        });
    };

    if (error) {
        return <p>{error}</p>;
    }

    if (loading) {
        return (
            <div className="recently-viewed-container">
                <h1>Ostatnio przeglądane</h1>
                <Loading />
            </div>
        );
    }

    return (
        <>
            {recentProducts.length > 0 ? (
                <div
                    className="recently-viewed-container"
                    onMouseEnter={() => setIsHovered(true)}
                    onMouseLeave={() => setIsHovered(false)}
                >
                    <h1>Ostatnio przeglądane</h1>
                    <div className="recently-viewed-grid-wrapper">
                        {isHovered && recentProducts.length > 0 && (
                            <>
                                <FontAwesomeIcon
                                    icon={faArrowLeft}
                                    className="scroll-arrow left"
                                    onClick={scrollLeft}
                                />
                                <FontAwesomeIcon
                                    icon={faArrowRight}
                                    className="scroll-arrow right"
                                    onClick={scrollRight}
                                />
                            </>
                        )}
                        <div
                            className="recently-viewed-grid"
                            ref={recentlyViewedRef}
                        >
                            {recentProducts.map((product) => (
                                <ProductCard
                                    product={{
                                        product_id: product.id,
                                        name: product.name,
                                        price: product.price,
                                        image_product: [
                                            { path: product.image },
                                        ],
                                    }}
                                    key={product.id}
                                    auth={auth}
                                />
                            ))}
                        </div>
                    </div>
                </div>
            ) : (
                <></>
            )}
        </>
    );
}
