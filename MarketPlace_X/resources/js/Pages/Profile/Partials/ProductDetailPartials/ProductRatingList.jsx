import React, {
    useEffect,
    useState,
    forwardRef,
    useImperativeHandle,
} from "react";
import axios from "axios";
import Loading from "@/Components/Loading";
import PaginationComponent from "@/Components/PaginationComponent";

const renderStars = (rating) => {
    const stars = [];
    for (let i = 1; i <= 5; i++) {
        let starColor = "#e0e0e0";

        if (i <= rating) {
            switch (rating) {
                case 1:
                    starColor = "#ff0000";
                    break;
                case 2:
                    starColor = "#ff7f00";
                    break;
                case 3:
                    starColor = "#ffbb00";
                    break;
                case 4:
                    starColor = "#ffff00";
                    break;
                case 5:
                    starColor = "#ffff00";
                    break;
                default:
                    break;
            }
        }

        stars.push(
            <span
                key={i}
                className="star"
                style={{ color: starColor, fontSize: "20px" }}
            >
                ★
            </span>
        );
    }
    return <div className="star-rating">{stars}</div>;
};

const ProductRatingList = forwardRef(
    ({ productId, currentPage, setCurrentPage }, ref) => {
        const [ratings, setRatings] = useState([]);
        const [loading, setLoading] = useState(true);
        const [pagination, setPagination] = useState({
            current_page: 1,
            last_page: 1,
            total: 0,
        });
        const [error, setError] = useState(null);

        const fetchRatings = async (page = 1) => {
            setLoading(true);
            try {
                const response = await axios.get(
                    `/api/rating_products/show_product/${productId}?page=${page}`
                );

                const ratingsData = Array.isArray(response.data.data)
                    ? response.data.data
                    : [];

                setRatings(ratingsData);
                setPagination({
                    current_page: response.data.current_page,
                    last_page: response.data.last_page,
                    total: response.data.total,
                });
            } catch (error) {
                console.error("Error fetching ratings:", error);
                setError("Wystąpił błąd podczas pobierania opinii.");
            } finally {
                setLoading(false);
            }
        };

        useImperativeHandle(ref, () => ({
            fetchRatings: () => {
                fetchRatings(currentPage);
            },
        }));

        useEffect(() => {
            fetchRatings(currentPage);
        }, [productId, currentPage]);

        const handlePageChange = (event, value) => {
            setCurrentPage(value);
        };

        function obfuscateEmail(email) {
            const [localPart, domain] = email.split("@");
            if (localPart.length <= 5) {
                const firstChar = localPart.charAt(0);
                const lastChar = localPart.charAt(localPart.length - 1);
                return `${firstChar}...${lastChar}`;
            }
            const firstTwo = localPart.slice(0, 2);
            const lastTwo = localPart.slice(-2);

            return `${firstTwo}...${lastTwo}`;
        }

        if (loading) {
            return <Loading />;
        }

        return (
            <div className="ratings-list">
                {Array.isArray(ratings) && ratings.length > 0 ? (
                    ratings.map((rating) => (
                        <div key={rating.rating_id} className="rating-item">
                            <div className="rating-header">
                                <p className="rating-meta">
                                    <strong>Dodane przez:</strong>{" "}
                                    {rating.user?.email
                                        ? obfuscateEmail(rating.user.email)
                                        : "Anonimowy"}{" "}
                                    |{" "}
                                    {new Date(
                                        rating.created_at
                                    ).toLocaleDateString()}{" "}
                                </p>
                                <div className="star-rating-display">
                                    {renderStars(rating.rating)}
                                </div>
                            </div>
                            <p className="rating-content">{rating.content}</p>
                        </div>
                    ))
                ) : (
                    <p className="no-ratings-message">
                        Brak opinii o produkcie.
                    </p>
                )}

                {pagination.total > 0 && (
                    <PaginationComponent
                        currentPage={pagination.current_page}
                        totalPages={pagination.last_page}
                        handlePageChange={handlePageChange}
                    />
                )}
                {error && <p className="error">{error}</p>}
            </div>
        );
    }
);

export default ProductRatingList;
