import React, { useState } from "react";
import axios from "axios";
import Toast from "@/Components/Toast";

export default function ProductRatingForm({
    productId,
    user,
    currentPage,
    refreshRatings,
}) {
    const [newRating, setNewRating] = useState({
        rating: 0,
        content: "",
    });
    const [toastType, setToastType] = useState(null);
    const [toastMessage, setToastMessage] = useState("");
    const [error, setError] = useState(null);

    const triggerToast = (type, message) => {
        setToastType(null);
        setToastMessage("");

        setTimeout(() => {
            setToastType(type);
            setToastMessage(message);
        }, 100);
    };

    const handleAddRating = async (e) => {
        e.preventDefault();
        if (!user) {
            triggerToast("warning", "Musisz być zalogowany, aby dodać opinię.");

            return;
        }

        try {
            const response = await axios.post("/api/rating_products/add", {
                product_id: productId,
                user_id: user.id,
                rating: newRating.rating,
                content: newRating.content,
            });

            if (response.data.success) {
                triggerToast("success", "Opinia dodana.");
                refreshRatings();
                setNewRating({ rating: 0, content: "" });
            } else {
                setError("Nie udało się dodać opinii.");
                triggerToast("error", "Nie udało się dodać opinii.");
            }
        } catch (error) {
            console.error("Error adding rating:", error);
            setError("Wystąpił błąd podczas dodawania opinii.");
            triggerToast("error", "Wystąpił błąd podczas dodawania opinii.");
        }
    };

    const renderStars = () => {
        const stars = [];
        for (let i = 1; i <= 5; i++) {
            let starColor = "#e0e0e0";

            if (i <= newRating.rating) {
                switch (newRating.rating) {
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
                    onClick={() => setNewRating({ ...newRating, rating: i })}
                    style={{
                        color: starColor,
                        fontSize: "30px",
                        cursor: "pointer",
                    }}
                >
                    ★
                </span>
            );
        }
        return <div className="star-rating">{stars}</div>;
    };

    return (
        <>
            <form onSubmit={handleAddRating} className="rating-form">
                {/* {error && <p className="error">{error}</p>} */}
                <div className="rating-form-group">
                    <label className="rating-form-label">Ocena:</label>
                    {renderStars()}
                </div>
                <div className="rating-form-group">
                    <label className="rating-form-label">Treść opinii:</label>
                    <textarea
                        id="content"
                        value={newRating.content}
                        onChange={(e) =>
                            setNewRating({
                                ...newRating,
                                content: e.target.value,
                            })
                        }
                        className="rating-form-textarea"
                    />
                </div>
                <button type="submit" className="submit-rating-button">
                    Dodaj opinię
                </button>
            </form>
            <Toast type={toastType} message={toastMessage} />
        </>
    );
}
