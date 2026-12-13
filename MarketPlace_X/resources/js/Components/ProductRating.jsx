import React, { useState, useEffect } from "react";
import axios from "axios";
import "../../css/ProductRating.css";

export default function ProductRating({ productId, onClick }) {
    const [averageRating, setAverageRating] = useState(0);
    const [ratingCount, setRatingCount] = useState(0); // State for rating count
    const [error, setError] = useState(null);

    useEffect(() => {
        const fetchRatings = async () => {
            try {
                const response = await axios.get(
                    `/api/rating_products/show_rating_product`,
                    { params: { product_id: productId } }
                );
                const ratings = response.data;

                if (ratings.length > 0) {
                    const totalRating = ratings.reduce(
                        (sum, rating) => sum + rating.rating,
                        0
                    );
                    const avgRating = totalRating / ratings.length;
                    setAverageRating(avgRating);
                    setRatingCount(ratings.length); // Set the count of ratings
                } else {
                    setAverageRating(0); // No ratings found
                    setRatingCount(0); // No ratings
                }
            } catch (error) {
                console.error("Error fetching product rating:", error);
                setError("Nie udało się pobrać oceny.");
            }
        };

        fetchRatings();
    }, [productId]);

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

    if (error) {
        return <p>{error}</p>;
    }

    return (
        <div
            className="product-rating"
            onClick={onClick}
            style={{ cursor: "pointer" }}
        >
            <p>{averageRating.toFixed(1)}</p>
            <p>{renderStars(averageRating)}</p>
            <p>({ratingCount} ocen)</p>
        </div>
    );
}
