const fetchProducts = async (
    setProducts,
    setPagination,
    setLoading,
    setError,
    page = 1,
    id = null, // Zmieniamy domyślnie na null, aby móc sprawdzić czy przekazano parametr
    phrase = null,
    sort = "default"
) => {
    setLoading(true);
    setError(""); // Reset błędów

    try {
        // Budowanie URL w zależności od przekazanych parametrów
        let url = `/api/products/filter?page=${page}&filter_type=${sort}`;

        if (id) url += `&main_category_id=${id}`;
        if (phrase) url += `&search_phrase=${phrase}`;

        // Pobieranie danych
        const response = await fetch(url);

        if (!response.ok) {
            throw new Error("Failed to fetch products");
        }

        const data = await response.json();

        // Aktualizacja stanu produktów i paginacji
        setProducts(data.data || []);
        setPagination({
            current_page: data.current_page,
            last_page: data.last_page,
            total: data.total,
        });

        setLoading(false);
    } catch (error) {
        // Obsługa błędów
        setError("Błąd podczas pobierania produktów.");
        setProducts([]);
        setLoading(false);
    }
};

export default fetchProducts;
