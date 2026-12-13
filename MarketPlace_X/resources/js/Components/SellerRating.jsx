import React, { useEffect, useState } from "react";
import { Link } from "@inertiajs/react";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faStar } from "@fortawesome/free-solid-svg-icons";
import Loading from "@/Components/Loading";
import axios from "axios";

export default function SellerRating({ sellerId, sellerName }) {
    const [recommendPercentage, setRecommendPercentage] = useState(0);
    const [loading, setLoading] = useState(true);
    const [ratingCounts, setRatingCounts] = useState({
        5: 0,
        4: 0,
        3: 0,
        2: 0,
        1: 0,
    });

    // Fetch seller ratings
    const fetchSellerRating = async () => {
        setLoading(true);
        try {
            const response = await axios.get(
                `/api/rating_sellers/show_rating_seller?seller_id=${sellerId}`
            );

            const ratings = Array.isArray(response.data) ? response.data : []; // Ensure data is an array
            const totalRatings = ratings.length;
            const ratingCounts = { 5: 0, 4: 0, 3: 0, 2: 0, 1: 0 };

            ratings.forEach((rating) => {
                if (ratingCounts.hasOwnProperty(rating.rating)) {
                    ratingCounts[rating.rating]++;
                }
            });

            const recommendCount = ratingCounts[4] + ratingCounts[5];
            const recommendPercentage =
                totalRatings > 0
                    ? Math.round((recommendCount / totalRatings) * 100)
                    : 0;

            setRecommendPercentage(recommendPercentage);
            setRatingCounts(ratingCounts);
        } catch (error) {
            console.error("Error fetching seller rating:", error);
        } finally {
            setLoading(false);
        }
    };

    // Fetch initial rating for seller when the component mounts
    useEffect(() => {
        fetchSellerRating();
    }, [sellerId]);

    // Helper function to render star icons for a given rating count
    const renderStarRow = (starCount, count) => {
        const stars = [];
        for (let i = 1; i <= 5; i++) {
            stars.push(
                <FontAwesomeIcon
                    key={i}
                    icon={faStar}
                    className={`star ${i <= starCount ? "filled" : ""}`}
                />
            );
        }
        return (
            <div className="star-row">
                <div className="stars">{stars}</div>
                <span className="star-count">( {count} )</span>
            </div>
        );
    };

    if (loading) {
        return (
            <div className="seller-rating">
                <Loading />
            </div>
        );
    }

    return (
        <div className="seller-rating">
            <p>{recommendPercentage}% Ocena Sprzedawcy</p>
            <div className="rating-distribution">
                {renderStarRow(5, ratingCounts[5])}
                {renderStarRow(4, ratingCounts[4])}
                {renderStarRow(3, ratingCounts[3])}
                {renderStarRow(2, ratingCounts[2])}
                {renderStarRow(1, ratingCounts[1])}
            </div>

            <Link
                className="opinions-button"
                href={route("seller.opinions", {
                    sellerId: sellerId || sessionStorage.getItem("sellerId"),
                    sellerName: sellerName,
                })}
            >
                Opinie sprzedawcy
            </Link>
        </div>
    );
}
