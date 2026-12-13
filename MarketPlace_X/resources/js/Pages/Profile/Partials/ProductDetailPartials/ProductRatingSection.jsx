import React, { useState, useRef } from "react";
import ProductRatingForm from "./ProductRatingForm";
import ProductRatingList from "./ProductRatingList";

export default function ProductRatingSection({ productId, user }) {
    const [currentPage, setCurrentPage] = useState(1);
    const listRef = useRef(null);

    const refreshRatings = () => {
        setCurrentPage(1);
        if (listRef.current) {
            listRef.current.fetchRatings();
        }
    };

    return (
        <div className="ratings-section">
            <h2>Opinie o produkcie</h2>
            {!user ? (
                <ProductRatingForm
                    productId={productId}
                    user={user}
                    refreshRatings={refreshRatings}
                />
            ) : (
                user.type !== 2 && (
                    <ProductRatingForm
                        productId={productId}
                        user={user}
                        refreshRatings={refreshRatings}
                    />
                )
            )}

            <ProductRatingList
                ref={listRef}
                productId={productId}
                currentPage={currentPage}
                setCurrentPage={setCurrentPage}
            />
        </div>
    );
}
