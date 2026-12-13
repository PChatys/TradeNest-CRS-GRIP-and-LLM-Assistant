import axios from "axios";

describe("Basket API - Integration Test", () => {
    const BASE_URL = "http://127.0.0.1:8000";
    const axiosConfig = {
        headers: {
            Authorization: `Bearer 33`,
        },
    };

    it("should fetch the cart content for user with ID 33", async () => {
        const userId = 33;

        try {
            const response = await axios.get(
                `${BASE_URL}/api/basket/show_by_user_id/${userId}`,
                axiosConfig
            );

            expect(response.status).toBe(200);
            expect(Array.isArray(response.data)).toBe(true);

            if (response.data.length > 0) {
                expect(response.data).toEqual(
                    expect.arrayContaining([
                        expect.objectContaining({
                            user_id: userId,
                            product_id: expect.any(Number),
                            quantity: expect.any(Number),
                        }),
                    ])
                );
            } else {
                expect(response.data).toEqual([]);
            }
        } catch (error) {
            console.error("Error while fetching cart content:", {
                message: error.message,
                status: error.response?.status,
                data: error.response?.data,
            });
            throw error;
        }
    }, 10000);

    it("should return an empty array if the user has no cart items", async () => {
        const userId = 33; // Użytkownik, który na pewno nie ma koszyka

        try {
            // Wysyłanie żądania do API
            const response = await axios.get(
                `${BASE_URL}/api/basket/show_by_user_id/${userId}`,
                axiosConfig
            );

            // Sprawdzanie, czy odpowiedź jest poprawna
            expect(response.status).toBe(200);
            expect(response.data).toEqual([]);
        } catch (error) {
            console.error(
                "Error while fetching cart content for user with no items:",
                error.message
            );
            throw error; // Przepuść błąd, aby test nie przechodził w przypadku problemu
        }
    });

    it("should handle an error when fetching cart content for invalid user", async () => {
        const invalidUserId = "invalid-id";

        try {
            await axios.get(
                `${BASE_URL}/api/basket/show_by_user_id/${invalidUserId}`,
                axiosConfig
            );
        } catch (error) {
            // Logowanie szczegółów błędu
            console.error(
                "Error while fetching cart content for invalid user:",
                {
                    message: error.message,
                    status: error.response?.status,
                    data: error.response?.data,
                }
            );

            // Sprawdzanie, czy błąd został odpowiednio zwrócony
            expect(error.response.status).toBe(403); // Lub inny status, który zwraca Twoje API
            expect(error.response.data).toEqual(
                expect.objectContaining({
                    status: "error",
                    message: expect.any(String),
                })
            );
        }
    });
});
