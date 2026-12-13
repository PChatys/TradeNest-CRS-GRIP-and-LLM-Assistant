import React, { useState, useEffect } from "react";
import axios from "axios";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faTimes } from "@fortawesome/free-solid-svg-icons";
import "../../../../../css/MyShop.css";
import ImageNameInputEditor from "../../../../Components/ImageNameInputEditor";

export default function EditProduct({
    product,
    onClose,
    onProductUpdated,
    sellerId,
}) {
    const [productData, setProductData] = useState({
        seller_id: sellerId,
        name: product.name || "",
        price: product.price || "",
        quantity: product.quantity || "",
        condition: product.condition || "",
        description: product.description || "",
        category_id: product.category_id || "",
        image_name:
            product.image_product.map((image) => image.image_proper_name) || [],
        path: product.image_product.map((image) => image.path) || [],
    });

    const [imageFiles, setImageFiles] = useState([]); // Nowe pliki obrazów
    const [imageNames, setImageNames] = useState(productData.image_name); // Nazwy obrazów
    const [imagePaths, setImagePaths] = useState(productData.path); // Ścieżki istniejących obrazów
    const [categories, setCategories] = useState([]);
    const [error, setError] = useState("");

    useEffect(() => {
        const fetchCategories = async () => {
            try {
                const response = await axios.get("/api/categories/list");
                setCategories(response.data);
            } catch (error) {
                console.error("Failed to fetch categories:", error);
                setError("Błąd podczas pobierania kategorii.");
            }
        };

        fetchCategories();
    }, []);

    const handleChange = (e) => {
        setProductData({ ...productData, [e.target.name]: e.target.value });
    };

    const handleImageChange = (files) => {
        setImageFiles(files); // Zapisz nowe pliki obrazów
        const names = Array.from(files).map((file) => file.name); // Tworzymy nową tablicę nazw plików
        setImageNames((prevImageNames) => [...prevImageNames, ...names]); // Dodajemy nowe nazwy obrazów
    };

    const handleImageOrderChange = (updatedImages, updatedPaths) => {
        setImageNames(updatedImages); // Zaktualizuj kolejność nazw obrazów
        setImagePaths(updatedPaths); // Zaktualizuj kolejność ścieżek obrazów
    };

    const handleDeleteImage = (updatedImages, updatedPaths) => {
        setImageNames(updatedImages); // Aktualizujemy listę nazw obrazów po usunięciu
        setImagePaths(updatedPaths); // Aktualizujemy listę ścieżek obrazów po usunięciu
    };

    const handleMainImageChange = (mainImageIndex) => {
        const reorderedImages = [...imageNames];
        const reorderedPaths = [...imagePaths];
        const [mainImage] = reorderedImages.splice(mainImageIndex, 1);
        const [mainPath] = reorderedPaths.splice(mainImageIndex, 1);
        reorderedImages.unshift(mainImage); // Ustaw główne zdjęcie jako pierwsze
        reorderedPaths.unshift(mainPath); // Ustaw główną ścieżkę jako pierwszą
        setImageNames(reorderedImages);
        setImagePaths(reorderedPaths);
    };

    const handleSubmit = async (e) => {
        e.preventDefault();

        const imageArray = productData.image_name.join(",").split(",");

        // Validate product data before submitting
        if (!productData.name || !productData.price || !productData.quantity) {
            setError("Wszystkie pola są wymagane!");
            return;
        }

        if (!productData.seller_id) {
            setError("ID sprzedawcy jest wymagane!");
            return;
        }

        if (imageArray.length === 0) {
            setError("Nazwa obrazu jest wymagana!");
            return;
        }

        // Post the updated product data
        try {
            const formData = new FormData();
            Object.keys(productData).forEach((key) => {
                formData.append(key, productData[key]);
            });

            // Dodanie nowych plików obrazów do formData
            Array.from(imageFiles).forEach((file) => {
                formData.append("image_file[]", file);
            });

            // Dodanie nazw i ścieżek istniejących obrazów
            imageNames.forEach((name, index) => {
                formData.append("image_name_new[]", name);
                formData.append("image_path[]", imagePaths[index]); // Dodajemy ścieżki obrazów
            });

            console.log("Wysyłane dane:", Array.from(formData.entries())); // Logowanie danych

            console.log("Ilość obrazów:", imageArray.length);

            const response = await axios.put(
                `/api/products/update/${product.product_id}`,
                {
                    name: productData.name,
                    price: productData.price,
                    quantity: productData.quantity,
                    condition: productData.condition,
                    description: productData.description,
                    category_id: productData.category_id,
                    image_name: productData.image_name,
                    seller_id: productData.seller_id,
                }
            );

            if (response.data.success) {
                // Now send the image data
                console.log(
                    "Wysyłane dane zdjęć:",
                    Array.from(formData.entries())
                );
                const response2 = await axios.post(
                    `/api/products/update_photo/${product.product_id}`,
                    formData,
                    {
                        headers: {
                            "Content-Type": "multipart/form-data",
                        },
                    }
                );

                // Handle the second response if needed
                if (response2.data.success) {
                    setError("");
                    onProductUpdated(); // Ensure this is the correct function to call on success
                    onClose();
                } else {
                    setError(
                        "Błąd przy przesyłaniu zdjęć: " + response2.data.message
                    );
                }
            } else {
                setError("Błąd: " + response.data.message);
            }
        } catch (error) {
            console.error("Failed to update product:", error.response.data);
            setError(
                "Błąd: " +
                    (error.response?.data.message ||
                        "Wystąpił nieoczekiwany błąd.")
            );
        }
    };

    const handleOverlayClick = (e) => {
        if (e.target.classList.contains("modal-overlay")) {
            onClose();
        }
    };

    return (
        <div className="modal-overlay" onClick={handleOverlayClick}>
            <div className="modal-content">
                <FontAwesomeIcon
                    icon={faTimes}
                    className="modal-close-icon"
                    onClick={onClose}
                />

                <h2>Edytuj Produkt</h2>
                {error && <div className="error-message">{error}</div>}
                <form onSubmit={handleSubmit}>
                    <div className="form-group">
                        <label>Nazwa Produktu:</label>
                        <input
                            type="text"
                            name="name"
                            value={productData.name}
                            onChange={handleChange}
                            required
                        />
                    </div>
                    <div className="form-row">
                        <div className="form-group">
                            <label>Cena:</label>
                            <input
                                type="number"
                                name="price"
                                value={productData.price}
                                onChange={handleChange}
                                required
                            />
                        </div>
                        <div className="form-group">
                            <label>Ilość:</label>
                            <input
                                type="number"
                                name="quantity"
                                value={productData.quantity}
                                onChange={handleChange}
                                required
                            />
                        </div>
                        <div className="form-group">
                            <label>Stan:</label>
                            <select
                                name="condition"
                                value={productData.condition}
                                onChange={handleChange}
                                required
                            >
                                <option value="">Wybierz stan</option>
                                <option value="nowy">Nowy</option>
                                <option value="używany">Używany</option>
                            </select>
                        </div>
                    </div>
                    <div className="form-group">
                        <label>Opis:</label>
                        <textarea
                            name="description"
                            value={productData.description}
                            onChange={handleChange}
                            required
                        />
                    </div>
                    <div className="form-group">
                        <label>Kategoria:</label>
                        <select
                            name="category_id"
                            value={productData.category_id}
                            onChange={handleChange}
                            required
                        >
                            <option value="">Wybierz kategorię</option>
                            {categories.map((category) => (
                                <option
                                    key={category.category_id}
                                    value={category.category_id}
                                >
                                    {category.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    <ImageNameInputEditor
                        imageName={imageNames}
                        imagePaths={imagePaths}
                        onImageChange={handleImageChange}
                        onImageOrderChange={handleImageOrderChange}
                        onDeleteImage={handleDeleteImage}
                    />

                    <button type="submit" className="btn btn-primary">
                        Zaktualizuj Produkt
                    </button>
                </form>
            </div>
        </div>
    );
}
