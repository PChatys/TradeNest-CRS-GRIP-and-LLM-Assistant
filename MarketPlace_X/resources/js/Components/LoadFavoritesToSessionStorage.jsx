import { useEffect } from "react";

const LoadFavoritesToSessionStorage = ({ userId }) => {
    useEffect(() => {
        const fetchFavorites = async () => {
            try {
                const response = await fetch(
                    `/api/favorites/show?user_id=${userId}`,
                    {
                        headers: {
                            "Content-Type": "application/json",
                            Accept: "application/json",
                        },
                        credentials: "include",
                    }
                );

                if (!response.ok) {
                    throw new Error("Failed to fetch favorites");
                }

                const data = await response.json();

                if (data.success === false) {
                    sessionStorage.setItem(
                        "favoriteProducts",
                        JSON.stringify([])
                    );
                    return;
                }

                const favoriteProducts = Array.isArray(data)
                    ? data.map((favorite) => ({
                          favorite_id: favorite.favorite_id,
                          product_id: favorite.product_id,
                      }))
                    : Array.isArray(data.favorites)
                    ? data.favorites.map((favorite) => ({
                          favorite_id: favorite.favorite_id,
                          product_id: favorite.product_id,
                      }))
                    : [];

                sessionStorage.setItem(
                    "favoriteProducts",
                    JSON.stringify(favoriteProducts)
                );
            } catch (error) {
                console.error("Error fetching favorites:", error);
            }
        };

        if (userId) {
            fetchFavorites();
        }
    }, [userId]);

    return null;
};

export default LoadFavoritesToSessionStorage;
