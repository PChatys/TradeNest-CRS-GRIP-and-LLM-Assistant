import axios from "axios";

// Funkcja dodająca produkt do koszyka
export const addToCart = async ({
    auth,
    productId,
    quantity = 1,
    setShowSuccessPanel,
    setIsProcessing,
    triggerToast = () => {}, // Domyślna funkcja, która nic nie robi
}) => {
    try {
        if (!auth.user) {
            triggerToast(
                "warning",
                "Aby dodawać produkty do koszyka musisz być zalogowany."
            );
            return;
        }

        setIsProcessing?.(true);

        await axios.post("/api/basket/add", {
            user_id: auth.user.id,
            product_id: productId,
            quantity,
        });

        setShowSuccessPanel?.(true);
    } catch (error) {
        console.error("Error adding to cart:", error);
        triggerToast(
            "error",
            "Wystąpił błąd podczas dodawania produktu do koszyka."
        );
    } finally {
        setIsProcessing?.(false);
    }
};

// Funkcja aktualizująca ilość produktu w koszyku
export const updateCart = async (basketItemId, newQuantity, cart, setCart) => {
    try {
        await axios.put(`/api/basket/update`, {
            id: basketItemId,
            quantity: newQuantity,
        });

        // Aktualizacja lokalnego stanu koszyka
        const updatedCart = cart
            .map((sellerGroup) => {
                const updatedProducts = sellerGroup.products.map((item) => {
                    if (item.product.id === basketItemId) {
                        return {
                            ...item,
                            quantity: newQuantity,
                        };
                    }
                    return item;
                });

                return {
                    ...sellerGroup,
                    products: updatedProducts.filter(
                        (item) => item.quantity > 0
                    ),
                };
            })
            .filter((sellerGroup) => sellerGroup.products.length > 0);

        setCart(updatedCart);
    } catch (error) {
        console.error("Error updating cart:", error);
        alert("Error updating cart");
    }
};
