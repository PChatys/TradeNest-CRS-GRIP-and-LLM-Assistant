import React, { useEffect, useState } from "react";
import axios from "axios";
import Navbar from "@/Components/Navbar";
import ProductsNav from "@/Components/ProductsNav";
import Footer from "@/Components/Footer";
import Loading from "@/Components/Loading";
import ProductCard from "@/Components/ProductCard";
import LoadFavoritesToSessionStorage from "@/Components/LoadFavoritesToSessionStorage";
import MyShopNavbar from "@/Components/MyShopNavbar";
import "../../css/UserFavorites.css";

const UserFavorites = ({ auth }) => {
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [favorites, setFavorites] = useState([]);

    const fetchFavorites = async () => {
        if (!auth.user?.id) return;
        try {
            setLoading(true);
            const response = await axios.get(
                `/api/favorites/show?user_id=${auth.user.id}`
            );

            if (response.data.success === false) {
                setFavorites([]);
                setError("Brak ulubionych");
                return;
            }

            if (Array.isArray(response.data)) {
                setFavorites(response.data);
            } else {
                setFavorites([]);
                setError("Wystąpił błąd podczas ładowania ulubionych.");
            }
        } catch (error) {
            console.error("Error fetching favorites:", error);
            setError(
                "Wystąpił błąd podczas ładowania ulubionych. Spróbuj ponownie później."
            );
            setFavorites([]);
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
        fetchFavorites();
    }, []);

    return (
        <>
            <LoadFavoritesToSessionStorage userId={auth.user.id} />
            <Navbar user={auth.user} />
            <ProductsNav onCategoryChange={handleCategoryChange} />
            <MyShopNavbar type="favorites" />
            <div className="user-favorites-container">
                <h1>Ulubione</h1>
                <div className="user-favorites">
                    {loading ? (
                        <Loading />
                    ) : error ? (
                        <p className="error">{error}</p>
                    ) : (
                        <div className="user-favorites-grid">
                            {favorites.length > 0 ? (
                                favorites.map((product) => (
                                    <ProductCard
                                        product={product.product}
                                        key={product.product.product_id}
                                        auth={auth}
                                    />
                                ))
                            ) : (
                                <p className="error">
                                    Brak produktów do wyświetlenia.
                                </p>
                            )}
                        </div>
                    )}
                </div>
            </div>
            <Footer />
        </>
    );
};

export default UserFavorites;
