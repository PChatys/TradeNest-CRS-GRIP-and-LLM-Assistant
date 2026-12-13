import React, { useState, useEffect } from "react";
import axios from "axios";
import Footer from "@/Components/Footer";
import MyShopNavbar from "./Profile/Partials/MyShopPartials/MyShopNavbar";
import Loading from "@/Components/Loading";
import SellerRatingList from "./Profile/Partials/SellerShopPartials/SellerRatingList";
import MyShopNavigation from "./Profile/Partials/MyShopPartials/MyShopNavigation";
import "../../css/MyShop.css";

export default function MyShopOpinions({ auth }) {
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [sellerId, setSellerId] = useState(null);

    // Add pagination state
    const [currentPage, setCurrentPage] = useState(1);

    useEffect(() => {
        const fetchSellerInfo = async () => {
            setLoading(true);
            try {
                const response = await axios.get(
                    `/api/sellers/show?user_id=${auth.user.id}`
                );
                if (response.data.success && response.data.seller) {
                    setSellerId(response.data.seller.seller_id);
                } else {
                    setError("Nie znaleziono sprzedawcy.");
                }
            } catch (error) {
                console.error("Failed to fetch seller information:", error);
                setError("Błąd podczas pobierania informacji o sprzedawcy.");
            } finally {
                setLoading(false);
            }
        };

        fetchSellerInfo();
    }, [auth.user.id]);

    if (loading) {
        return (
            <>
                <MyShopNavbar user={auth.user} sellerId={sellerId} />
                <div className="myshop-container">
                    <MyShopNavigation sellerId={sellerId} />
                    <div className="myshop-right-container">
                        <div className="myshop-rating-list">
                            <Loading />
                        </div>
                    </div>
                </div>
                <Footer />
            </>
        );
    }

    if (error) {
        return <p>{error}</p>;
    }

    return (
        <>
            <MyShopNavbar user={auth.user} sellerId={sellerId} />
            <div className="myshop-container">
                <MyShopNavigation sellerId={sellerId} />
                <div className="myshop-right-container">
                    <div className="myshop-rating-list">
                        <h1>Opinie</h1>
                        <SellerRatingList
                            sellerId={sellerId} // Pass the seller ID here
                            currentPage={currentPage} // Pass the current page
                            setCurrentPage={setCurrentPage} // Pass the set page handler
                        />
                    </div>
                </div>
            </div>
            <Footer />
        </>
    );
}
